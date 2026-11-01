<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'
import SellerStoreProfile from '../../../components/catalog/SellerStoreProfile.vue'
import CouponOfferCard from '../../../components/catalog/CouponOfferCard.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' }, pageDescription: { type: String, default: '' },
    shop: { type: Object, required: true }, sliderBanners: { type: Array, default: () => [] },
    fullBannersBefore: { type: Array, default: () => [] }, fullBannersAfter: { type: Array, default: () => [] },
    halfBanners: { type: Array, default: () => [] }, featuredProducts: { type: Array, default: () => [] },
    coupons: { type: Array, default: () => [] }, products: { type: Array, default: () => [] },
    categoryTree: { type: Array, default: () => [] }, brands: { type: Array, default: () => [] },
    priceRange: { type: Object, default: () => ({ min: 0, max: 0 }) },
    labels: { type: Object, default: () => ({}) },
})

const labels = computed(() => props.labels)
const routes = computed(() => page.props.routes || {})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const quickViewProductId = ref(null)
const notice = ref('')
const selectedCategories = ref([])
const selectedBrand = ref('')
const selectedRating = ref(null)
const sortBy = ref('')
const minPrice = ref(props.priceRange.min || 0)
const maxPrice = ref(props.priceRange.max || 0)
const keyword = ref('')

const visibleProducts = computed(() => props.products.filter((product) => {
    const matchesCategory = selectedCategories.value.length === 0 || selectedCategories.value.includes(product.categoryId)
    const matchesBrand = !selectedBrand.value || String(product.brandId) === selectedBrand.value
    const matchesRating = selectedRating.value === null || Number(product.rating || 0) >= selectedRating.value
    const price = Number(product.unitPrice || 0)
    const matchesPrice = price >= Number(minPrice.value || 0) && price <= Number(maxPrice.value || 0)
    const matchesText = !keyword.value.trim() || product.name.toLocaleLowerCase().includes(keyword.value.trim().toLocaleLowerCase())
    return matchesCategory && matchesBrand && matchesRating && matchesPrice && matchesText
}).slice().sort((left, right) => {
    if (sortBy.value === 'newest') return String(right.createdAt || '').localeCompare(String(left.createdAt || ''))
    if (sortBy.value === 'oldest') return String(left.createdAt || '').localeCompare(String(right.createdAt || ''))
    if (sortBy.value === 'price-asc') return Number(left.unitPrice || 0) - Number(right.unitPrice || 0)
    if (sortBy.value === 'price-desc') return Number(right.unitPrice || 0) - Number(left.unitPrice || 0)
    return 0
}))

function toggleCategory(id, event) {
    const selected = new Set(selectedCategories.value)
    if (event.target.checked) selected.add(id)
    else selected.delete(id)
    selectedCategories.value = [...selected]
}

function clearFilters() {
    selectedCategories.value = []
    selectedBrand.value = ''
    selectedRating.value = null
    sortBy.value = ''
    minPrice.value = props.priceRange.min || 0
    maxPrice.value = props.priceRange.max || 0
    keyword.value = ''
}

function updateCartCount(count) {
    window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))
}
</script>

<template>
    <Head :title="pageTitle || shop.name"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-seller-store bh-store-home" id="main-content">
        <nav class="bh-seller-store__breadcrumb" :aria-label="labels.breadcrumb">
            <a :href="routes.home || '/'">{{ labels.home }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ shop.name }}</span>
        </nav>

        <div v-if="shop.bannerUrl" class="bh-seller-store__banner">
            <a v-if="shop.topBannerHref" :href="shop.topBannerHref"><img :src="shop.bannerUrl" :alt="shop.name" fetchpriority="high"></a>
            <img v-else :src="shop.bannerUrl" :alt="shop.name" fetchpriority="high">
        </div>

        <SellerStoreProfile :shop="shop" :labels="labels" />

        <nav class="bh-seller-store__tabs" :aria-label="labels.storeNavigation">
            <a :href="shop.href" aria-current="page">{{ labels.storeHome }}</a>
            <a :href="shop.topSellingHref">{{ labels.topSelling }}</a>
            <a :href="shop.couponsHref">{{ labels.coupons }}</a>
            <a :href="shop.productsHref">{{ labels.allProducts }}</a>
        </nav>

        <section v-if="sliderBanners.length" class="bh-store-home__promotions" :aria-label="labels.promotions">
            <a v-for="(banner, index) in sliderBanners" :key="`${banner.imageUrl}-${index}`" class="bh-store-home__promotion" :href="banner.href || undefined" :aria-label="banner.href ? banner.alt : undefined">
                <img :src="banner.imageUrl" :alt="banner.href ? banner.alt : ''" :loading="index === 0 ? 'eager' : 'lazy'">
            </a>
        </section>

        <section v-if="featuredProducts.length" class="bh-seller-store__products" aria-labelledby="bh-store-featured-title">
            <header class="bh-seller-store__section-head"><div><p class="bh-kicker">{{ labels.featuredOffers }}</p><h2 id="bh-store-featured-title">{{ labels.featuredProducts }}</h2></div></header>
            <div class="bh-seller-store__product-grid">
                <ProductCard v-for="product in featuredProducts" :key="`featured-${product.id}`" :product="product" :routes="routes" :labels="labels" :user="page.props.auth?.user || null" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event.message" />
            </div>
        </section>

        <section v-if="coupons.length" class="bh-store-home__coupons" aria-labelledby="bh-store-coupons-title">
            <header class="bh-seller-store__section-head"><div><p class="bh-kicker">{{ labels.coupons }}</p><h2 id="bh-store-coupons-title">{{ labels.featuredOffers }}</h2></div><a :href="shop.couponsHref">{{ labels.viewAllCoupons }} <span aria-hidden="true">→</span></a></header>
            <div class="bh-store-home__coupon-grid">
                <CouponOfferCard v-for="coupon in coupons" :key="coupon.id" :coupon="coupon" :labels="labels" @notice="notice = $event" />
            </div>
        </section>

        <div v-if="fullBannersBefore.length" class="bh-store-home__banner-stack" :aria-label="labels.promotions">
            <a v-for="(banner, index) in fullBannersBefore" :key="`before-${index}`" :href="banner.href || undefined"><img :src="banner.imageUrl" :alt="banner.href ? banner.alt : ''" loading="lazy"></a>
        </div>
        <div v-if="halfBanners.length" class="bh-store-home__half-banners" :aria-label="labels.promotions">
            <a v-for="(banner, index) in halfBanners" :key="`half-${index}`" :href="banner.href || undefined"><img :src="banner.imageUrl" :alt="banner.href ? banner.alt : ''" loading="lazy"></a>
        </div>

        <section class="bh-seller-store__products" aria-labelledby="bh-store-products-title">
            <header class="bh-seller-store__section-head"><div><p class="bh-kicker">{{ labels.browseProducts }}</p><h2 id="bh-store-products-title">{{ labels.allProducts }}</h2></div></header>
            <div class="bh-store-home__catalog">
                <aside class="bh-store-home__filters" :aria-label="labels.filters">
                    <div class="bh-store-home__filter-heading"><h3>{{ labels.filters }}</h3><button type="button" @click="clearFilters">{{ labels.clearFilters }}</button></div>
                    <label class="bh-store-home__search"><span>{{ labels.search }}</span><input v-model="keyword" type="search" :placeholder="labels.search"></label>
                    <fieldset v-if="categoryTree.length"><legend>{{ labels.categories }}</legend><ul><li v-for="category in categoryTree" :key="category.id"><label :style="{ marginInlineStart: `${category.depth * 14}px` }"><input type="checkbox" :checked="selectedCategories.includes(category.id)" @change="toggleCategory(category.id, $event)"><span>{{ category.name }}</span></label></li></ul></fieldset>
                    <fieldset><legend>{{ labels.ratings }}</legend><label v-for="rating in [5, 4, 3, 2, 1]" :key="rating"><input v-model="selectedRating" type="radio" name="seller-store-rating" :value="rating"><span>★ {{ rating }}{{ rating < 5 ? ` ${labels.andUp}` : '' }}</span></label></fieldset>
                    <fieldset v-if="priceRange.max > priceRange.min"><legend>{{ labels.price }}</legend><label>{{ labels.minimumPrice }}<input v-model.number="minPrice" type="number" :min="priceRange.min" :max="maxPrice" inputmode="decimal"></label><label>{{ labels.maximumPrice }}<input v-model.number="maxPrice" type="number" :min="minPrice" :max="priceRange.max" inputmode="decimal"></label></fieldset>
                    <fieldset v-if="brands.length"><legend>{{ labels.brand }}</legend><label><input v-model="selectedBrand" type="radio" name="seller-store-brand" value=""><span>{{ labels.allBrands }}</span></label><label v-for="brand in brands" :key="brand.id" class="bh-store-home__brand-option"><input v-model="selectedBrand" type="radio" name="seller-store-brand" :value="String(brand.id)"><img v-if="brand.logoUrl" :src="brand.logoUrl" alt="" loading="lazy"><span>{{ brand.name }}</span></label></fieldset>
                </aside>
                <div class="bh-store-home__results" aria-live="polite" aria-atomic="true">
                    <div class="bh-store-home__result-toolbar"><p class="bh-store-home__result-count">{{ visibleProducts.length }} {{ labels.allProducts }}</p><label>{{ labels.sortBy }}<select v-model="sortBy"><option value="">{{ labels.sortBy }}</option><option value="newest">{{ labels.newest }}</option><option value="oldest">{{ labels.oldest }}</option><option value="price-asc">{{ labels.priceLowHigh }}</option><option value="price-desc">{{ labels.priceHighLow }}</option></select></label></div>
                    <div v-if="visibleProducts.length" class="bh-seller-store__product-grid">
                        <ProductCard v-for="product in visibleProducts" :key="product.id" :product="product" :routes="routes" :labels="labels" :user="page.props.auth?.user || null" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event.message" />
                    </div>
                    <div v-else class="bh-store-home__empty"><h3>{{ labels.noProducts }}</h3><p>{{ labels.noProductsDescription }}</p><button type="button" class="bh-btn bh-btn--secondary" @click="clearFilters">{{ labels.clearFilters }}</button></div>
                </div>
            </div>
        </section>

        <div v-if="fullBannersAfter.length" class="bh-store-home__banner-stack" :aria-label="labels.promotions">
            <a v-for="(banner, index) in fullBannersAfter" :key="`after-${index}`" :href="banner.href || undefined"><img :src="banner.imageUrl" :alt="banner.href ? banner.alt : ''" loading="lazy"></a>
        </div>
    </main>
    <QuickViewDialog :product-id="quickViewProductId" :routes="routes" :labels="labels" @close="quickViewProductId = null" @cart-added="updateCartCount" />
    <p v-if="notice" class="bh-seller-store__notice" role="status" aria-live="polite">{{ notice }}</p>
</template>
