<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'
import SellerStoreProfile from '../../../components/catalog/SellerStoreProfile.vue'
import CouponOfferCard from '../../../components/catalog/CouponOfferCard.vue'
import EmptyState from '../../../components/shared/EmptyState.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' }, pageDescription: { type: String, default: '' },
    type: { type: String, required: true }, shop: { type: Object, required: true },
    products: { type: Array, default: () => [] }, coupons: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] }, brands: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) }, pagination: { type: Object, default: () => ({ lastPage: 1, links: [] }) },
    labels: { type: Object, default: () => ({}) },
})

const isCouponPage = computed(() => props.type === 'cupons')
const routes = computed(() => page.props.routes || {})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const selectedCategories = ref([...(props.filters.selectedCategories || [])])
const minPrice = ref(props.filters.minPrice ?? props.filters.priceRange?.min ?? '')
const maxPrice = ref(props.filters.maxPrice ?? props.filters.priceRange?.max ?? '')
const selectedBrand = ref(props.filters.brand || '')
const selectedRating = ref(props.filters.rating ? Number(props.filters.rating) : null)
const sortBy = ref(props.filters.sortBy || '')
const quickViewProductId = ref(null)
const notice = ref('')
const filtersOpen = ref(false)

function applyFilters() {
    router.get(props.shop.productsHref, {
        selected_categories: selectedCategories.value,
        min_price: minPrice.value,
        max_price: maxPrice.value,
        brand: selectedBrand.value,
        rating: selectedRating.value,
        sort_by: sortBy.value,
    }, { preserveScroll: true, preserveState: true, replace: true })
}

function clearFilters() {
    selectedCategories.value = []
    minPrice.value = props.filters.priceRange?.min ?? ''
    maxPrice.value = props.filters.priceRange?.max ?? ''
    selectedBrand.value = ''
    selectedRating.value = null
    sortBy.value = ''
    applyFilters()
}

function updateCartCount(count) {
    window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))
}
</script>

<template>
    <Head :title="pageTitle || shop.name"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-seller-store bh-store-home" id="main-content">
        <nav class="bh-seller-store__breadcrumb" :aria-label="labels.breadcrumb">
            <a :href="routes.home || '/'">{{ labels.home }}</a><span aria-hidden="true">/</span>
            <a :href="shop.href">{{ shop.name }}</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ isCouponPage ? labels.coupons : labels.allProducts }}</span>
        </nav>
        <div v-if="shop.bannerUrl" class="bh-seller-store__banner"><a v-if="shop.topBannerHref" :href="shop.topBannerHref"><img :src="shop.bannerUrl" :alt="shop.name" fetchpriority="high"></a><img v-else :src="shop.bannerUrl" :alt="shop.name" fetchpriority="high"></div>
        <SellerStoreProfile :shop="shop" :labels="labels" />
        <nav class="bh-seller-store__tabs" :aria-label="labels.storeNavigation">
            <a :href="shop.href">{{ labels.storeHome }}</a><a :href="shop.topSellingHref">{{ labels.topSelling }}</a>
            <a :href="shop.couponsHref" :aria-current="isCouponPage ? 'page' : undefined">{{ labels.coupons }}</a>
            <a :href="shop.productsHref" :aria-current="!isCouponPage ? 'page' : undefined">{{ labels.allProducts }}</a>
        </nav>

        <section v-if="isCouponPage" class="bh-seller-store__products" aria-labelledby="bh-store-coupon-list-title">
            <header class="bh-seller-store__section-head"><div><p class="bh-kicker">{{ labels.coupons }}</p><h2 id="bh-store-coupon-list-title">{{ labels.coupons }}</h2></div></header>
            <div v-if="coupons.length" class="bh-store-home__coupon-grid">
                <CouponOfferCard v-for="coupon in coupons" :key="coupon.id" :coupon="coupon" :labels="labels" @notice="notice = $event" />
            </div>
            <EmptyState v-else :title="labels.coupons" :message="labels.noCoupons" />
            <nav v-if="pagination.lastPage > 1" class="bh-seller-store__pagination" :aria-label="labels.pagination">
                <template v-for="(link, index) in pagination.links" :key="link.label + '-' + index"><Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link><span v-else aria-disabled="true">{{ link.label }}</span></template>
            </nav>
        </section>

        <section v-else class="bh-seller-store__products" aria-labelledby="bh-store-list-title">
            <header class="bh-seller-store__section-head bh-store-home__listing-head"><div><p class="bh-kicker">{{ labels.browseProducts }}</p><h2 id="bh-store-list-title">{{ labels.allProducts }}</h2></div><button type="button" class="bh-btn bh-btn--secondary bh-store-home__filter-trigger" aria-controls="bh-store-product-filters" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">{{ labels.showFilters }}</button></header>
            <form class="bh-store-home__catalog bh-store-home__catalog--listing" @submit.prevent="applyFilters">
                <button v-if="filtersOpen" type="button" class="bh-store-home__filter-backdrop" :aria-label="labels.closeFilters" @click="filtersOpen = false"></button>
                <aside id="bh-store-product-filters" class="bh-store-home__filters" :class="{ 'is-open': filtersOpen }" :aria-label="labels.filters">
                    <div class="bh-store-home__filter-heading"><h3>{{ labels.filters }}</h3><div><button type="button" @click="clearFilters">{{ labels.clearFilters }}</button><button type="button" class="bh-store-home__filter-close" :aria-label="labels.closeFilters" @click="filtersOpen = false">×</button></div></div>
                    <details v-if="categories.length" open class="bh-store-home__filter-group"><summary>{{ labels.categories }}</summary><ul><li v-for="category in categories" :key="category.id"><label><input v-model="selectedCategories" type="checkbox" :value="category.id" @change="filtersOpen = false; applyFilters()"><span>{{ category.name }}</span></label></li></ul></details>
                    <fieldset v-if="filters.priceRange?.max > filters.priceRange?.min"><legend>{{ labels.price }}</legend><label>{{ labels.minimumPrice }}<input v-model="minPrice" type="number" :min="filters.priceRange.min" :max="maxPrice || filters.priceRange.max" inputmode="decimal" @change="applyFilters"></label><label>{{ labels.maximumPrice }}<input v-model="maxPrice" type="number" :min="minPrice || filters.priceRange.min" :max="filters.priceRange.max" inputmode="decimal" @change="applyFilters"></label></fieldset>
                    <details open class="bh-store-home__filter-group"><summary>{{ labels.ratings }}</summary><label v-for="rating in [5, 4, 3, 2, 1]" :key="rating"><input v-model="selectedRating" type="radio" name="seller-listing-rating" :value="rating" @change="filtersOpen = false; applyFilters()"><span>★ {{ rating }}{{ rating < 5 ? ` ${labels.andUp}` : '' }}</span></label></details>
                    <details v-if="brands.length" open class="bh-store-home__filter-group"><summary>{{ labels.brands }}</summary><label><input v-model="selectedBrand" type="radio" name="seller-listing-brand" value="" @change="filtersOpen = false; applyFilters()"><span>{{ labels.allBrands }}</span></label><label v-for="brand in brands" :key="brand.id" class="bh-store-home__brand-option"><input v-model="selectedBrand" type="radio" name="seller-listing-brand" :value="brand.slug" @change="filtersOpen = false; applyFilters()"><img v-if="brand.logoUrl" :src="brand.logoUrl" alt="" loading="lazy"><span>{{ brand.name }}</span></label></details>
                    <button type="submit" class="bh-btn bh-btn--primary" @click="filtersOpen = false">{{ labels.applyFilters }}</button>
                </aside>
                <div class="bh-store-home__results">
                    <div class="bh-store-home__result-toolbar"><p class="bh-store-home__result-count">{{ pagination.total }} {{ labels.allProducts }}</p><label>{{ labels.sortBy }}<select v-model="sortBy" @change="applyFilters"><option value="">{{ labels.sortBy }}</option><option value="newest">{{ labels.newest }}</option><option value="oldest">{{ labels.oldest }}</option><option value="price-asc">{{ labels.priceLowHigh }}</option><option value="price-desc">{{ labels.priceHighLow }}</option></select></label></div>
                    <div v-if="products.length" class="bh-seller-store__product-grid"><ProductCard v-for="product in products" :key="product.id" :product="product" :routes="routes" :labels="labels" :user="page.props.auth?.user || null" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event.message" /></div>
                    <EmptyState v-else :title="labels.emptyTitle" :message="labels.emptyMessage" />
                    <nav v-if="pagination.lastPage > 1" class="bh-seller-store__pagination" :aria-label="labels.pagination">
                        <template v-for="(link, index) in pagination.links" :key="link.label + '-' + index"><Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link><span v-else aria-disabled="true">{{ link.label }}</span></template>
                    </nav>
                </div>
            </form>
        </section>
    </main>
    <QuickViewDialog v-if="!isCouponPage" :product-id="quickViewProductId" :routes="routes" :labels="labels" @close="quickViewProductId = null" @cart-added="updateCartCount" />
    <p v-if="notice" class="bh-seller-store__notice" role="status" aria-live="polite">{{ notice }}</p>
</template>
