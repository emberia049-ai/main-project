<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import EmptyState from '../../../components/shared/EmptyState.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: 'All Products' },
    metaTitle: { type: String, default: '' },
    pageDescription: { type: String, default: '' },
    heroTitle: { type: String, default: 'All Products' },
    heroImageUrl: { type: String, default: null },
    homeLabel: { type: String, default: 'Home' },
    shopLabel: { type: String, default: 'Shop' },
    allCategoriesLabel: { type: String, default: 'All Categories' },
    filterLabels: { type: Object, default: () => ({}) },
    categoryId: { type: [Number, String], default: null },
    categoryTrail: { type: Array, default: () => [] },
    categoryChildren: { type: Array, default: () => [] },
    rootCategories: { type: Array, default: () => [] },
    brandName: { type: String, default: null },
    brands: { type: Array, default: () => [] },
    selectedBrandIds: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    products: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    preservedQuery: { type: Array, default: () => [] },
})

const labels = computed(() => props.filterLabels || {})
const currentPath = computed(() => page.url.split('?')[0])
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const gridMode = ref(props.filters.view !== 'list')
const expandedBrands = ref(false)
const notice = ref(null)
const quickViewProductId = ref(null)
const sortNames = computed(() => ({
    newest: labels.value.newest,
    oldest: labels.value.oldest,
    'price-asc': labels.value.priceAsc,
    'price-desc': labels.value.priceDesc,
}))

const activeFilters = computed(() => {
    const chips = []
    for (const id of props.selectedBrandIds) {
        const brand = props.brands.find((item) => String(item.id) === String(id))
        if (brand) chips.push({ key: 'brands[]', value: String(id), label: brand.name })
    }
    if (props.filters.minPrice || props.filters.maxPrice) {
        chips.push({
            key: 'price',
            value: null,
            label: `${labels.value.priceRange}: ${props.filters.minPrice || '—'} - ${props.filters.maxPrice || '—'}`,
        })
    }
    if (props.filters.sortBy && sortNames.value[props.filters.sortBy]) {
        chips.push({ key: 'sort_by', value: props.filters.sortBy, label: `${labels.value.sortBy}: ${sortNames.value[props.filters.sortBy]}` })
    }
    return chips
})

function removeFilter(chip) {
    const params = new URLSearchParams(window.location.search)
    if (chip.key === 'price') {
        params.delete('min_price')
        params.delete('max_price')
    } else if (chip.key === 'brands[]') {
        const remaining = params.getAll('brands[]').filter((value) => value !== chip.value)
        params.delete('brands[]')
        remaining.forEach((value) => params.append('brands[]', value))
    } else {
        params.delete(chip.key)
    }
    params.delete('page')
    const query = params.toString()
    window.location.assign(`${currentPath.value}${query ? `?${query}` : ''}`)
}

function clearFilters() {
    window.location.assign(currentPath.value)
}

function changeView(view) {
    gridMode.value = view === 'grid'
    const params = new URLSearchParams(window.location.search)
    params.set('view', view)
    window.history.replaceState({}, '', `${currentPath.value}?${params.toString()}`)
}

function pageUrl(pageNumber) {
    const params = new URLSearchParams(window.location.search)
    params.set('page', String(pageNumber))
    return `${currentPath.value}?${params.toString()}`
}

function updateCartCount(count) {
    window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))
}

const visibleBrands = computed(() => expandedBrands.value ? props.brands : props.brands.slice(0, 10))
const pageNumbers = computed(() => {
    const current = Number(props.pagination.currentPage || 1)
    const last = Number(props.pagination.lastPage || 1)
    const start = Math.max(1, current - 1)
    const end = Math.min(last, current + 1)
    return Array.from({ length: end - start + 1 }, (_, i) => start + i)
})
</script>

<template>
    <Head :title="metaTitle || pageTitle" />
    <section class="bh-shop-listing" aria-labelledby="bh-shop-title">
        <header class="bh-shop-listing__hero" :class="{ 'bh-shop-listing__hero--image': heroImageUrl }" :style="heroImageUrl ? { '--bh-shop-hero-image': `url('${heroImageUrl}')` } : undefined">
            <div class="bh-shop-listing__hero-content">
                <nav class="bh-shop-listing__breadcrumb" aria-label="Breadcrumb">
                    <a :href="page.props.routes?.home || '/'">{{ homeLabel }}</a>
                    <span aria-hidden="true">/</span>
                    <a :href="page.props.routes?.search || '/shop'">{{ shopLabel }}</a>
                    <template v-for="(item, index) in categoryTrail" :key="`${item.href}-${index}`">
                        <span aria-hidden="true">/</span>
                        <a v-if="index < categoryTrail.length - 1" :href="item.href">{{ item.name }}</a>
                        <span v-else aria-current="page">{{ item.name }}</span>
                    </template>
                </nav>
                    <p class="bh-shop-listing__eyebrow">{{ brandName ? labels.brands : labels.catalog }}</p>
                <h1 id="bh-shop-title">{{ heroTitle }}</h1>
                <p v-if="pageDescription">{{ pageDescription }}</p>
            </div>
        </header>

        <nav v-if="categoryChildren.length || rootCategories.length" class="bh-shop-listing__category-nav" aria-label="Category navigation">
            <a v-if="categoryId" :href="page.props.routes?.search || '/shop'">{{ allCategoriesLabel }}</a>
            <a v-for="item in (categoryId ? categoryChildren : rootCategories)" :key="item.id" :href="item.href">
                <img v-if="item.iconUrl" :src="item.iconUrl" alt="" loading="lazy" decoding="async">
                <span>{{ item.name }}</span>
                <small>({{ item.count }})</small>
            </a>
        </nav>

        <form class="bh-shop-listing__form" :action="currentPath" method="GET">
            <aside class="bh-shop-listing__filters" aria-label="Product filters">
                <section class="bh-shop-listing__filter-section">
                    <h2>{{ labels.categories }}</h2>
                    <ul v-if="!categoryId">
                        <li v-for="category in rootCategories" :key="category.id">
                            <a :href="category.href">{{ category.name }}</a><span>({{ category.count }})</span>
                        </li>
                    </ul>
                    <ul v-else>
                        <li><a :href="page.props.routes?.search || '/shop'">{{ allCategoriesLabel }}</a></li>
                        <li v-for="(item, index) in categoryTrail" :key="`${item.href}-${index}`">
                            <a :href="item.href">{{ item.name }}</a>
                        </li>
                        <li v-for="child in categoryChildren" :key="child.id">
                            <a :href="child.href">{{ child.name }}</a><span>({{ child.count }})</span>
                        </li>
                    </ul>
                </section>

                <section class="bh-shop-listing__filter-section">
                    <h2>{{ labels.priceRange }}</h2>
                    <div class="bh-shop-listing__price-inputs">
                        <label><span class="bh-visually-hidden">{{ labels.minPrice }}</span><input type="number" name="min_price" min="1" step="1" :value="filters.minPrice || ''" :placeholder="labels.minPrice"></label>
                        <span aria-hidden="true">–</span>
                        <label><span class="bh-visually-hidden">{{ labels.maxPrice }}</span><input type="number" name="max_price" min="1" step="1" :value="filters.maxPrice || ''" :placeholder="labels.maxPrice"></label>
                    </div>
                    <button class="bh-shop-listing__apply" type="submit">{{ labels.apply }}</button>
                </section>

                <section class="bh-shop-listing__filter-section">
                    <h2>{{ labels.brands }}</h2>
                    <ul class="bh-shop-listing__brand-filters">
                        <li v-for="brand in visibleBrands" :key="brand.id">
                            <label :for="`brand-${brand.id}`"><input :id="`brand-${brand.id}`" type="checkbox" name="brands[]" :value="brand.id" :checked="selectedBrandIds.map(String).includes(String(brand.id))"><span>{{ brand.name }}</span></label>
                            <small>({{ brand.count }})</small>
                        </li>
                    </ul>
                    <button v-if="brands.length > 10" class="bh-shop-listing__text-button" type="button" :aria-expanded="expandedBrands" @click="expandedBrands = !expandedBrands">{{ expandedBrands ? labels.showLess : labels.showMore }}</button>
                    <button class="bh-shop-listing__apply" type="submit">{{ labels.applyFilters }}</button>
                </section>
            </aside>

            <main class="bh-shop-listing__results" aria-labelledby="bh-shop-results-title">
                <input v-if="filters.keyword" type="hidden" name="keyword" :value="filters.keyword">
                <input type="hidden" name="view" :value="gridMode ? 'grid' : 'list'">
                <input v-for="(item, index) in preservedQuery" :key="`preserve-${item.name}-${index}`" type="hidden" :name="item.name" :value="item.value">

                <div class="bh-shop-listing__toolbar">
                    <div>
                        <h2 id="bh-shop-results-title">{{ pageTitle }}</h2>
                        <p v-if="pagination.total">{{ pagination.from }}–{{ pagination.to }} / {{ pagination.total }} {{ labels.results }}</p>
                    </div>
                    <div class="bh-shop-listing__sort">
                        <label for="bh-sort">{{ labels.sortBy }}</label>
                        <select id="bh-sort" name="sort_by" :value="filters.sortBy || ''" @change="$event.target.form.requestSubmit()">
                            <option value="">{{ labels.sortBy }}</option>
                            <option value="newest">{{ labels.newest }}</option>
                            <option value="oldest">{{ labels.oldest }}</option>
                            <option value="price-asc">{{ labels.priceAsc }}</option>
                            <option value="price-desc">{{ labels.priceDesc }}</option>
                        </select>
                        <div class="bh-shop-listing__view-toggle" role="group" :aria-label="labels.viewToggle">
                            <button type="button" :aria-label="labels.grid" :aria-pressed="gridMode" @click="changeView('grid')">▦</button>
                            <button type="button" :aria-label="labels.list" :aria-pressed="!gridMode" @click="changeView('list')">☷</button>
                        </div>
                    </div>
                </div>

                <div v-if="activeFilters.length" class="bh-shop-listing__active-filters" aria-label="Applied filters">
                    <strong>{{ labels.appliedFilters }}</strong>
                    <span v-for="(chip, index) in activeFilters" :key="`${chip.key}-${chip.value}-${index}`" class="bh-shop-listing__chip">
                        {{ chip.label }}
                        <button type="button" :aria-label="`${labels.removeFilter}: ${chip.label}`" @click="removeFilter(chip)">×</button>
                    </span>
                    <button type="button" class="bh-shop-listing__clear" @click="clearFilters">{{ labels.clearAll }}</button>
                </div>

                <div v-if="products.length" class="bh-shop-listing__grid" :class="{ 'bh-shop-listing__grid--list': !gridMode }">
                    <ProductCard v-for="product in products" :key="product.id" :product="product" :routes="page.props.routes || {}" :labels="labels" :user="page.props.auth?.user || null" :csrf-token="csrfToken" :list-mode="!gridMode" @notice="notice = $event" @quick-view="quickViewProductId = $event" />
                </div>
                <EmptyState v-else :title="labels.noResults" :message="labels.noResultsDescription" />

                <nav v-if="pagination.lastPage > 1" class="bh-shop-listing__pagination" aria-label="Pagination">
                    <a v-if="pagination.currentPage > 1" :href="pageUrl(pagination.currentPage - 1)">{{ labels.previous }}</a>
                    <a v-for="number in pageNumbers" :key="number" :href="pageUrl(number)" :aria-current="number === pagination.currentPage ? 'page' : undefined">{{ number }}</a>
                    <a v-if="pagination.currentPage < pagination.lastPage" :href="pageUrl(pagination.currentPage + 1)">{{ labels.next }}</a>
                </nav>
            </main>
        </form>

        <QuickViewDialog :product-id="quickViewProductId" :routes="page.props.routes || {}" :labels="labels" @close="quickViewProductId = null" @cart-added="updateCartCount" />

        <p v-if="notice" class="bh-shop-listing__notice" :class="`bh-shop-listing__notice--${notice.type}`" role="status" aria-live="polite">{{ notice.message }}</p>
    </section>
</template>
