<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: 'Bighouz marketplace' },
    pageDescription: { type: String, default: '' },
    inverterUrl: { type: String, default: '/search?keyword=inverter' },
    discoveryCategories: { type: Array, default: () => [] },
    precisionImages: { type: Object, default: () => ({}) },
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
const quickViewProductId = ref(null)
const notice = ref(null)
const selectedCategory = ref('')
const searchModel = ref('')

const cardRoutes = computed(() => page.props.routes || {})
const user = computed(() => page.props.auth?.user || null)

const growattSrc = computed(() => props.precisionImages?.inverter || '/assets/img/precision/growatt_6kw.webp')
const huaweiSrc = computed(() => props.precisionImages?.battery || '/assets/img/precision/huawei_battery.webp')

const topDiscoveryCategories = computed(() => {
    if (props.discoveryCategories?.length) {
        return props.discoveryCategories.slice(0, 8)
    }
    return props.featuredCategories?.slice(0, 8) || []
})
</script>

<template>
    <Head :title="pageTitle"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-page bh-home" id="main-content">
        <!-- Precision Industrial Solar & Equipment Discovery Hero -->
        <div class="bh-discovery">
            <section class="bh-equipment-hero" aria-labelledby="bh-home-title">
                <div class="bh-equipment-hero__copy">
                    <p class="bh-eyebrow">Solar · Energy · Electrical</p>
                    <h1 id="bh-home-title">The right equipment<br>for <span>every project.</span></h1>
                    <p class="bh-equipment-hero__lead">Explore solar panels, inverters, batteries and electrical equipment. Browse available brands, product details and seller offers in one place.</p>
                    <div class="bh-equipment-hero__actions">
                        <a :href="inverterUrl" class="bh-action">Explore inverters <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        <a :href="cardRoutes.categories" class="bh-action bh-action--secondary">All categories</a>
                    </div>
                </div>
                <div class="bh-equipment-hero__visual" role="img" aria-label="Solar installation with inverter and battery equipment">
                    <img class="bh-equipment-hero__inverter" :src="growattSrc" alt="Growatt inverter" width="284" height="322">
                    <img class="bh-equipment-hero__battery" :src="huaweiSrc" alt="Huawei battery" width="300" height="360">
                </div>
                <aside class="bh-equipment-guide" aria-label="Buying guidance">
                    <a :href="cardRoutes.brands"><i class="fa-solid fa-globe" aria-hidden="true"></i><span><strong>Browse available brands</strong><small>See manufacturers listed in the marketplace</small></span></a>
                    <a :href="cardRoutes.search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span><strong>Search by model</strong><small>Find listed equipment by name or model</small></span></a>
                    <a :href="cardRoutes.support"><i class="fa-regular fa-circle-question" aria-hidden="true"></i><span><strong>Buyer support</strong><small>Read help and purchase policies</small></span></a>
                    <a :href="cardRoutes.trackOrder"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><span><strong>Track your order</strong><small>Follow your delivery status</small></span></a>
                </aside>
            </section>

            <div class="bh-buying-strip">
                <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i><span><strong>Equipment choice</strong><small>Solar, storage & electrical</small></span></span>
                <span><i class="fa-regular fa-file-lines" aria-hidden="true"></i><span><strong>Product details</strong><small>Review listed specifications</small></span></span>
                <span><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><span><strong>Delivery details</strong><small>Confirm options with the seller</small></span></span>
                <span><i class="fa-solid fa-headset" aria-hidden="true"></i><span><strong>Buyer support</strong><small>Find help for your purchase</small></span></span>
            </div>

            <form class="bh-catalog-finder" :action="cardRoutes.search || '/shop'" method="GET" role="search" aria-label="Find equipment">
                <div class="bh-catalog-finder__intro"><i class="fa-solid fa-sliders" aria-hidden="true"></i><span><strong>Find the right equipment</strong><small>Search by category, model or specification</small></span></div>
                <label>Product category<select name="category_id" v-model="selectedCategory"><option value="">All equipment</option><option v-for="cat in (discoveryCategories.length ? discoveryCategories : featuredCategories)" :key="cat.id" :value="cat.id">{{ cat.name }}</option></select></label>
                <label class="bh-catalog-finder__query">Model or specification<input name="keyword" type="search" placeholder="e.g. 6kW hybrid inverter" v-model="searchModel"></label>
                <button type="submit" class="bh-action">Find products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>

            <section v-if="topDiscoveryCategories.length" class="bh-family-section" aria-labelledby="marketplace-categories-title">
                <div class="bh-discovery-heading"><h2 id="marketplace-categories-title">Explore product categories</h2><a :href="cardRoutes.categories">View all categories <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
                <div class="bh-family-grid">
                    <a v-for="category in topDiscoveryCategories" :key="category.id" class="bh-family-tile" :href="category.href">
                        <img v-if="category.iconUrl || category.imageUrl" :src="category.iconUrl || category.imageUrl" width="56" height="56" alt="" loading="lazy" decoding="async">
                        <span v-else class="bh-family-tile__fallback" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span>
                        <span>{{ category.name }}</span>
                    </a>
                </div>
            </section>

            <section class="bh-application-section" aria-labelledby="bh-applications-title">
                <div class="bh-discovery-heading"><h2 id="bh-applications-title">Find equipment for your application</h2><a :href="cardRoutes.search">Explore equipment <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
                <div class="bh-application-grid">
                    <a class="bh-application bh-application--home" :href="`${cardRoutes.search || '/shop'}?keyword=hybrid+inverter`"><i class="fa-solid fa-house" aria-hidden="true"></i><span><strong>Home solar & backup</strong><small>Explore inverters and storage<br>for your home.</small><b>Browse equipment →</b></span></a>
                    <a class="bh-application bh-application--commercial" :href="`${cardRoutes.search || '/shop'}?keyword=solar`"><i class="fa-regular fa-building" aria-hidden="true"></i><span><strong>Commercial energy</strong><small>Solar equipment for shops,<br>offices and facilities.</small><b>Browse equipment →</b></span></a>
                    <a class="bh-application bh-application--industrial" :href="`${cardRoutes.search || '/shop'}?keyword=electrical`"><i class="fa-solid fa-industry" aria-hidden="true"></i><span><strong>Industrial & electrical</strong><small>Explore components for<br>your next installation.</small><b>Browse equipment →</b></span></a>
                </div>
            </section>
        </div>

        <!-- Featured Products -->
        <section v-if="featuredProducts.length" class="bh-section bh-section--white" aria-labelledby="featured-products-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <p class="bh-kicker">{{ labels.curatedNow }}</p>
                        <h2 class="bh-title" id="featured-products-title">{{ labels.featuredProducts }}</h2>
                        <p class="bh-copy">{{ labels.featuredDescription }}</p>
                    </div>
                    <a class="bh-section-head__link" :href="cardRoutes.search">{{ labels.exploreProducts }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="bh-home__product-grid">
                    <ProductCard v-for="product in featuredProducts" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
                </div>
            </div>
        </section>

        <!-- Flash Deal Section -->
        <section v-if="flashDeal?.products?.length" class="bh-section" aria-labelledby="flash-sale-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <p class="bh-kicker">{{ labels.limitedTime }}</p>
                        <h2 class="bh-title" id="flash-sale-title">{{ labels.flashSale }}</h2>
                        <p class="bh-copy">{{ labels.flashDescription }}</p>
                    </div>
                    <a class="bh-section-head__link" :href="flashDeal.href">{{ labels.seeFullSale }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="bh-home__product-grid">
                    <ProductCard v-for="product in flashDeal.products" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
                </div>
            </div>
        </section>

        <!-- Today's Deals Section -->
        <section v-if="todayProducts.length" class="bh-section" aria-labelledby="today-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <p class="bh-kicker">{{ labels.worthLook }}</p>
                        <h2 class="bh-title" id="today-title">{{ labels.todaysDeals }}</h2>
                    </div>
                </div>
                <div class="bh-home__product-grid">
                    <ProductCard v-for="product in todayProducts" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
                </div>
            </div>
        </section>

        <!-- Best Selling Section -->
        <section v-if="bestSellingProducts.length" class="bh-section bh-section--white" aria-labelledby="best-selling-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <p class="bh-kicker">{{ labels.popularBuyers }}</p>
                        <h2 class="bh-title" id="best-selling-title">{{ labels.bestSelling }}</h2>
                    </div>
                </div>
                <div class="bh-home__product-grid">
                    <ProductCard v-for="product in bestSellingProducts" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
                </div>
            </div>
        </section>

        <!-- Category Collections Section -->
        <section v-if="categoryCollections.length" class="bh-section" aria-labelledby="category-collections-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <p class="bh-kicker">{{ labels.goDeeper }}</p>
                        <h2 class="bh-title" id="category-collections-title">{{ labels.categoryCollections }}</h2>
                    </div>
                </div>
                <article v-for="category in categoryCollections" :key="category.id" class="bh-home__collection">
                    <a class="bh-home__collection-intro" :href="category.href">
                        <img :src="category.imageUrl" :alt="''" loading="lazy">
                        <span><strong>{{ category.name }}</strong><small>{{ labels.viewAllCategories }} →</small></span>
                    </a>
                    <div class="bh-home__collection-products">
                        <ProductCard v-for="product in category.products" :key="product.id" :product="product" :routes="cardRoutes" :labels="labels" :user="user" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
                    </div>
                </article>
                <a v-if="page.props.routes?.auctionProducts" class="bh-home__auction-link" :href="page.props.routes.auctionProducts">{{ labels.auctionProducts }} →</a>
            </div>
        </section>

        <!-- Marketplace Help Callout -->
        <section class="bh-section bh-section--white" aria-labelledby="marketplace-help-title">
            <div class="bh-container">
                <div class="bh-market-callout">
                    <div>
                        <p class="bh-kicker">{{ labels.notSure }}</p>
                        <h2 id="marketplace-help-title">{{ labels.marketplaceHelp }}</h2>
                        <p>{{ labels.journeyHelp }}</p>
                    </div>
                    <div class="bh-market-callout__actions">
                        <a class="bh-btn bh-btn--primary" :href="cardRoutes.search">{{ labels.searchMarketplace }}</a>
                        <a class="bh-btn bh-btn--secondary" :href="cardRoutes.sellers">{{ labels.browseSellers }}</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Recognisable Brands -->
        <section v-if="brands.length" class="bh-section" aria-labelledby="brands-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <p class="bh-kicker">{{ labels.recognisable }}</p>
                        <h2 class="bh-title" id="brands-title">{{ labels.brandsOnBighouz }}</h2>
                    </div>
                    <a class="bh-section-head__link" :href="cardRoutes.brands">{{ labels.viewAllBrands }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="bh-category-grid">
                    <a v-for="brand in brands" :key="brand.id" class="bh-card bh-category" :href="brand.href">
                        <span class="bh-category__image"><img :src="brand.imageUrl" :alt="''" width="240" height="240" loading="lazy" decoding="async"></span>
                        <span class="bh-category__name">{{ brand.name }}</span>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <QuickViewDialog :product-id="quickViewProductId" :routes="cardRoutes" :labels="labels" @close="quickViewProductId = null" @cart-added="count => window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))" />
    <p v-if="notice" class="bh-home__notice" :class="`bh-home__notice--${notice.type}`" role="status" aria-live="polite">{{ notice.message }}</p>
</template>
