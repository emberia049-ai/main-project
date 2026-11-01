<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'
import EmptyState from '../../../components/shared/EmptyState.vue'
import SellerStoreProfile from '../../../components/catalog/SellerStoreProfile.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' },
    pageDescription: { type: String, default: '' },
    shop: { type: Object, required: true },
    products: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ lastPage: 1, links: [] }) },
    labels: { type: Object, default: () => ({}) },
})

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const quickViewProductId = ref(null)
const notice = ref(null)
const routes = computed(() => page.props.routes || {})

function updateCartCount(count) {
    window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))
}
</script>

<template>
    <Head :title="pageTitle || shop.name"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-seller-store" id="main-content">
        <nav class="bh-seller-store__breadcrumb" aria-label="Breadcrumb">
            <a :href="routes.home || '/'">{{ labels.home }}</a><span aria-hidden="true">/</span>
            <a :href="shop.href">{{ shop.name }}</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ labels.topSelling }}</span>
        </nav>

        <div v-if="shop.bannerUrl" class="bh-seller-store__banner">
            <a v-if="shop.topBannerHref" :href="shop.topBannerHref"><img :src="shop.bannerUrl" :alt="shop.name" fetchpriority="high"></a>
            <img v-else :src="shop.bannerUrl" :alt="shop.name" fetchpriority="high">
        </div>

        <SellerStoreProfile :shop="shop" :labels="labels" />

        <nav class="bh-seller-store__tabs" :aria-label="labels.storeNavigation">
            <a :href="shop.href">{{ labels.storeHome }}</a>
            <a :href="shop.topSellingHref" aria-current="page">{{ labels.topSelling }}</a>
            <a :href="shop.couponsHref">{{ labels.coupons }}</a>
            <a :href="shop.productsHref">{{ labels.allProducts }}</a>
        </nav>

        <section class="bh-seller-store__products" aria-labelledby="bh-seller-top-selling-title">
            <header class="bh-seller-store__section-head"><div><p class="bh-kicker">{{ labels.topSelling }}</p><h2 id="bh-seller-top-selling-title">{{ labels.products }}</h2></div></header>
            <div v-if="products.length" class="bh-seller-store__product-grid">
                <ProductCard v-for="product in products" :key="product.id" :product="product" :routes="routes" :labels="labels" :user="page.props.auth?.user || null" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
            </div>
            <EmptyState v-else :title="labels.emptyTitle" :message="labels.emptyMessage" />
            <nav v-if="pagination.lastPage > 1" class="bh-seller-store__pagination" :aria-label="labels.pagination">
                <template v-for="(link, index) in pagination.links" :key="link.label + '-' + index">
                    <a v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</a>
                    <span v-else aria-disabled="true">{{ link.label }}</span>
                </template>
            </nav>
        </section>
    </main>

    <QuickViewDialog :product-id="quickViewProductId" :routes="routes" :labels="labels" @close="quickViewProductId = null" @cart-added="updateCartCount" />
    <p v-if="notice" class="bh-seller-store__notice" :class="'bh-seller-store__notice--' + notice.type" role="status" aria-live="polite">{{ notice.message }}</p>
</template>
