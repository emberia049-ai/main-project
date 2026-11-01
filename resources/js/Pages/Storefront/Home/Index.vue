<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: 'Bighouz marketplace' },
    pageDescription: { type: String, default: '' },
    homeLabels: { type: Object, default: () => ({}) },
    heroSlides: { type: Array, default: () => [] },
    featuredCategories: { type: Array, default: () => [] },
    flashDeal: { type: Object, default: null },
    featuredProducts: { type: Array, default: () => [] },
    todayProducts: { type: Array, default: () => [] },
    bestSellingProducts: { type: Array, default: () => [] },
    categoryCollections: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
})

const labels = computed(() => props.homeLabels || {})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const slideIndex = ref(0)
const prefersReducedMotion = typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches
const slidePaused = ref(prefersReducedMotion)
const quickViewProductId = ref(null)
const notice = ref(null)
let slideTimer = null

function moveSlide(offset) {
    if (!props.heroSlides.length) return
    slideIndex.value = (slideIndex.value + offset + props.heroSlides.length) % props.heroSlides.length
}

function startSlideRotation() {
    clearInterval(slideTimer)
    if (props.heroSlides.length < 2 || slidePaused.value || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    slideTimer = window.setInterval(() => moveSlide(1), 6000)
}

function toggleSlideRotation() {
    slidePaused.value = !slidePaused.value
    startSlideRotation()
}

onMounted(startSlideRotation)
onBeforeUnmount(() => clearInterval(slideTimer))

const cardRoutes = computed(() => page.props.routes || {})
const user = computed(() => page.props.auth?.user || null)
</script>

<template>
    <Head :title="pageTitle"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-page bh-home" id="main-content">
        <section class="bh-hero" aria-labelledby="home-hero-title">
            <div class="bh-container bh-hero__grid">
                <div class="bh-home__hero-copy">
                    <span class="bh-hero__eyebrow"><span aria-hidden="true">◆</span>{{ labels.heroEyebrow }}</span>
                    <h1 id="home-hero-title">{{ labels.heroTitle }}</h1>
                    <p class="bh-hero__lead">{{ labels.heroDescription }}</p>
                    <form class="bh-hero__search" :action="cardRoutes.search || '/shop'" method="GET" role="search">
                        <label class="bh-visually-hidden" for="home-market-search">{{ labels.search }}</label>
                        <input id="home-market-search" name="keyword" type="search" autocomplete="off" :placeholder="labels.searchPlaceholder">
                        <button type="submit" :aria-label="labels.searchButton"><span aria-hidden="true">⌕</span></button>
                    </form>
                    <div class="bh-hero__actions">
                        <a class="bh-btn bh-btn--primary" :href="cardRoutes.categories">{{ labels.exploreCategories }} <span aria-hidden="true">→</span></a>
                        <a class="bh-btn bh-btn--secondary" :href="cardRoutes.sellers">{{ labels.meetSellers }}</a>
                    </div>
                </div>
                <div class="bh-hero__media" :aria-label="labels.marketplaceHighlights">
                    <template v-if="heroSlides.length">
                        <img v-for="(slide, index) in heroSlides" v-show="index === slideIndex" :key="`${slide.imageUrl}-${index}`" :src="slide.imageUrl" :alt="slide.alt" width="760" height="620" :fetchpriority="index === 0 ? 'high' : 'auto'" :loading="index === 0 ? 'eager' : 'lazy'">
                        <div v-if="heroSlides.length > 1" class="bh-home__slide-controls" :aria-label="labels.marketplaceHighlights">
                            <button type="button" :aria-label="labels.previousSlide" @click="moveSlide(-1); startSlideRotation()">‹</button>
                            <span>{{ slideIndex + 1 }} / {{ heroSlides.length }}</span>
                            <button type="button" :aria-label="labels.nextSlide" @click="moveSlide(1); startSlideRotation()">›</button>
                            <button v-if="!prefersReducedMotion" type="button" class="bh-home__slide-pause" @click="toggleSlideRotation">{{ slidePaused ? labels.playSlides : labels.pauseSlides }}</button>
                        </div>
                    </template>
                    <div v-else class="bh-hero__fallback"><div><span aria-hidden="true">▦</span><h2>{{ labels.fallbackTitle }}</h2></div></div>
                </div>
            </div>
        </section>

        <section class="bh-trust" :aria-label="labels.benefits">
            <div class="bh-trust__item"><span class="bh-trust__icon" aria-hidden="true">▤</span><div><strong>{{ labels.multiSellerChoice }}</strong><span>{{ labels.compareOffers }}</span></div></div>
            <div class="bh-trust__item"><span class="bh-trust__icon" aria-hidden="true">⌕</span><div><strong>{{ labels.fasterDiscovery }}</strong><span>{{ labels.categoriesGuide }}</span></div></div>
            <div class="bh-trust__item"><span class="bh-trust__icon" aria-hidden="true">↗</span><div><strong>{{ labels.enquiryReady }}</strong><span>{{ labels.askBeforeCommit }}</span></div></div>
            <div class="bh-trust__item"><span class="bh-trust__icon" aria-hidden="true">＋</span><div><strong>{{ labels.supportNeeded }}</strong><span>{{ labels.clearHelp }}</span></div></div>
        </section>

        <section v-if="featuredCategories.length" class="bh-section bh-section--white" aria-labelledby="featured-categories-title">
            <div class="bh-container">
                <div class="bh-section-head"><div><p class="bh-kicker">{{ labels.startBroad }}</p><h2 class="bh-title" id="featured-categories-title">{{ labels.featuredCategories }}</h2><p class="bh-copy">{{ labels.categoryDescription }}</p></div><a class="bh-section-head__link" :href="cardRoutes.categories">{{ labels.viewAllCategories }} <span aria-hidden="true">→</span></a></div>
                <div class="bh-category-grid"><a v-for="category in featuredCategories" :key="category.id" class="bh-card bh-category" :href="category.href"><span class="bh-category__image"><img :src="category.imageUrl" :alt="''" width="240" height="240" loading="lazy" decoding="async"></span><span class="bh-category__name">{{ category.name }}</span></a></div>
            </div>
        </section>

        <section v-if="flashDeal?.products?.length" class="bh-section" aria-labelledby="flash-sale-title">
            <div class="bh-container">
                <div class="bh-section-head"><div><p class="bh-kicker">{{ labels.limitedTime }}</p><h2 class="bh-title" id="flash-sale-title">{{ labels.flashSale }}</h2><p class="bh-copy">{{ labels.flashDescription }}</p></div><a class="bh-section-head__link" :href="flashDeal.href">{{ labels.seeFullSale }} <span aria-hidden="true">→</span></a></div>
                <div class="bh-home__product-grid"><ProductCard v-for="product in flashDeal.products" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" /></div>
            </div>
        </section>

        <section v-if="featuredProducts.length" class="bh-section bh-section--white" aria-labelledby="featured-products-title">
            <div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ labels.curatedNow }}</p><h2 class="bh-title" id="featured-products-title">{{ labels.featuredProducts }}</h2><p class="bh-copy">{{ labels.featuredDescription }}</p></div><a class="bh-section-head__link" :href="cardRoutes.search">{{ labels.exploreProducts }} <span aria-hidden="true">→</span></a></div>
                <div class="bh-home__product-grid"><ProductCard v-for="product in featuredProducts" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" /></div>
            </div>
        </section>

        <section v-if="todayProducts.length" class="bh-section" aria-labelledby="today-title">
            <div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ labels.worthLook }}</p><h2 class="bh-title" id="today-title">{{ labels.todaysDeals }}</h2></div></div>
                <div class="bh-home__product-grid"><ProductCard v-for="product in todayProducts" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" /></div>
            </div>
        </section>

        <section v-if="bestSellingProducts.length" class="bh-section bh-section--white" aria-labelledby="best-selling-title">
            <div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ labels.popularBuyers }}</p><h2 class="bh-title" id="best-selling-title">{{ labels.bestSelling }}</h2></div></div>
                <div class="bh-home__product-grid"><ProductCard v-for="product in bestSellingProducts" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" /></div>
            </div>
        </section>

        <section v-if="categoryCollections.length" class="bh-section" aria-labelledby="category-collections-title">
            <div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ labels.goDeeper }}</p><h2 class="bh-title" id="category-collections-title">{{ labels.categoryCollections }}</h2></div></div>
                <article v-for="category in categoryCollections" :key="category.id" class="bh-home__collection">
                    <a class="bh-home__collection-intro" :href="category.href"><img :src="category.imageUrl" :alt="''" loading="lazy"><span><strong>{{ category.name }}</strong><small>{{ labels.viewAllCategories }} →</small></span></a>
                    <div class="bh-home__collection-products"><ProductCard v-for="product in category.products" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" /></div>
                </article>
                <a v-if="page.props.routes?.auctionProducts" class="bh-home__auction-link" :href="page.props.routes.auctionProducts">{{ labels.auctionProducts }} →</a>
            </div>
        </section>

        <section class="bh-section bh-section--white" aria-labelledby="marketplace-help-title"><div class="bh-container"><div class="bh-market-callout">
            <div><p class="bh-kicker">{{ labels.notSure }}</p><h2 id="marketplace-help-title">{{ labels.marketplaceHelp }}</h2><p>{{ labels.journeyHelp }}</p></div>
            <div class="bh-market-callout__actions"><a class="bh-btn bh-btn--primary" :href="cardRoutes.search">{{ labels.searchMarketplace }}</a><a class="bh-btn bh-btn--secondary" :href="cardRoutes.sellers">{{ labels.browseSellers }}</a></div>
        </div></div></section>

        <section v-if="brands.length" class="bh-section" aria-labelledby="brands-title"><div class="bh-container">
            <div class="bh-section-head"><div><p class="bh-kicker">{{ labels.recognisable }}</p><h2 class="bh-title" id="brands-title">{{ labels.brandsOnBighouz }}</h2></div><a class="bh-section-head__link" :href="cardRoutes.brands">{{ labels.viewAllBrands }} <span aria-hidden="true">→</span></a></div>
            <div class="bh-category-grid"><a v-for="brand in brands" :key="brand.id" class="bh-card bh-category" :href="brand.href"><span class="bh-category__image"><img :src="brand.imageUrl" :alt="''" width="240" height="240" loading="lazy" decoding="async"></span><span class="bh-category__name">{{ brand.name }}</span></a></div>
        </div></section>
    </main>

    <QuickViewDialog :product-id="quickViewProductId" :routes="cardRoutes" :labels="labels" @close="quickViewProductId = null" @cart-added="count => window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))" />
    <p v-if="notice" class="bh-home__notice" :class="`bh-home__notice--${notice.type}`" role="status" aria-live="polite">{{ notice.message }}</p>
</template>
