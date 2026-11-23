<script setup>
import { computed, ref, onMounted } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'
import HomeHero from '../../../components/home/HomeHero.vue'
import HomeHowItWorks from '../../../components/home/HomeHowItWorks.vue'
import HomeBenefitsCard from '../../../components/home/HomeBenefitsCard.vue'
import HomeCategoryGrid from '../../../components/home/HomeCategoryGrid.vue'
import HomeCompareHint from '../../../components/home/HomeCompareHint.vue'
import HomePartnerPaths from '../../../components/home/HomePartnerPaths.vue'
import HomeTechnology from '../../../components/home/HomeTechnology.vue'
import HomeFeaturedOffers from '../../../components/home/HomeFeaturedOffers.vue'
import HomeProductRail from '../../../components/home/HomeProductRail.vue'
import HomeTrustStrip from '../../../components/home/HomeTrustStrip.vue'
import HomeBrandRail from '../../../components/home/HomeBrandRail.vue'
import HomeFinalCta from '../../../components/home/HomeFinalCta.vue'
import { trackHomeView } from '../../../lib/homeAnalytics.js'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: 'Bighouz marketplace' },
    pageDescription: { type: String, default: '' },
    discoveryCategories: { type: Array, default: () => [] },
    homeLabels: { type: Object, default: () => ({}) },
    featuredProducts: { type: Array, default: () => [] },
    todayProducts: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    home: { type: Object, default: () => ({}) },
})

const labels = computed(() => props.homeLabels || {})
const quickViewProductId = ref(null)
const notice = ref(null)
const csrfToken = typeof document !== 'undefined'
    ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    : ''
const cardRoutes = computed(() => page.props.routes || {})
const user = computed(() => page.props.auth?.user || null)

const homeBundle = computed(() => props.home || {})

const heroContent = computed(() => homeBundle.value.hero || {})
const howItWorks = computed(() => homeBundle.value.howItWorks || {})
const trustStrip = computed(() => homeBundle.value.trustStrip || {})
const compareHint = computed(() => homeBundle.value.compareHint || {})
const benefitsContent = computed(() => (homeBundle.value.benefits?.length ? homeBundle.value.benefits : []))
const partnerRoles = computed(() => homeBundle.value.partnerRoles || [])
const skinContent = computed(() => homeBundle.value.skin || {})
const brandList = computed(() => (homeBundle.value.brands?.length ? homeBundle.value.brands : props.brands))

const sortedDiscoveryCategories = computed(() => {
    const list = [...(homeBundle.value.categories?.length ? homeBundle.value.categories : props.discoveryCategories || [])]
    return list.sort((a, b) => (b.orderLevel ?? 0) - (a.orderLevel ?? 0))
})

const featuredForHome = computed(() => {
    const fromDto = homeBundle.value.featuredOffers
    if (fromDto?.length) return fromDto.slice(0, 8)
    return (props.featuredProducts || []).slice(0, 8)
})

const compareHref = computed(() => cardRoutes.value.compare || '/compare')
const sectionCopy = computed(() => homeBundle.value.sections || {})
const popularProducts = computed(() => (props.todayProducts || []).slice(0, 4))

const ecosystemCtaPillars = [
    { icon: 'fa-solid fa-users', title: 'More customers', sub: 'Reach buyers across Pakistan' },
    { icon: 'fa-solid fa-share-nodes', title: 'More channels', sub: 'Mapped sellers, stores, and brands' },
    { icon: 'fa-solid fa-arrow-trend-up', title: 'More growth', sub: 'Structured catalog and clear commercial paths' },
]

const marketplaceArtwork = {
    platform: '',
}

onMounted(() => {
    trackHomeView()
})
</script>

<template>
    <Head :title="pageTitle">
        <meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription">
    </Head>
    <main class="bh-page bh-home" id="main-content">
        <HomeHero
            :hero="heroContent"
            :routes="cardRoutes"
            :platform-src="marketplaceArtwork.platform"
        />

        <HomeHowItWorks :content="howItWorks" />

        <HomeBenefitsCard v-if="benefitsContent.length" :benefits="benefitsContent" />

        <HomeCategoryGrid
            v-if="sortedDiscoveryCategories.length"
            :categories="sortedDiscoveryCategories"
            :section="sectionCopy.categories || {}"
            :routes="cardRoutes"
        />

        <HomeCompareHint :content="compareHint" :compare-href="compareHref" />

        <HomeFeaturedOffers
            :products="featuredForHome"
            :section="sectionCopy.featured || {}"
            :routes="cardRoutes"
            :labels="labels"
            :user="user"
            :csrf-token="csrfToken"
            @quick-view="quickViewProductId = $event"
            @notice="notice = $event"
        />

        <HomeProductRail
            v-if="popularProducts.length"
            :products="popularProducts"
            :section="sectionCopy.popular || {}"
            variant="soft"
            :routes="cardRoutes"
            :labels="labels"
            :user="user"
            :csrf-token="csrfToken"
            @quick-view="quickViewProductId = $event"
            @notice="notice = $event"
        />

        <HomePartnerPaths
            class="bh-grow-partner"
            :roles="partnerRoles"
        />

        <HomeTechnology
            class="bh-platform-story bh-skin-spotlight"
            :skin="skinContent"
            skin-src=""
            :learn-href="cardRoutes.skinExplain || '/how-skin-works'"
        />

        <HomeTrustStrip :content="trustStrip" />

        <HomeBrandRail v-if="brandList.length" :brands="brandList" :routes="cardRoutes" />

        <HomeFinalCta
            class="bh-ecosystem-cta"
            :routes="cardRoutes"
            :pillars="ecosystemCtaPillars"
        />
    </main>

    <QuickViewDialog
        :product-id="quickViewProductId"
        :routes="cardRoutes"
        :labels="labels"
        @close="quickViewProductId = null"
        @cart-added="count => window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))"
    />
    <p v-if="notice" class="bh-home__notice" :class="`bh-home__notice--${notice.type}`" role="status" aria-live="polite">
        {{ notice.message }}
    </p>
</template>