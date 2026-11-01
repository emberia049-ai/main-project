<script setup>
import { Head, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    items: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

function removeItem(item) {
    router.post(props.routes.wishlistRemove, { id: item.id }, { preserveScroll: true })
}
function addToCart(item) {
    router.post(props.routes.addToCart, { product_id: item.productId, quantity: 1 }, { preserveScroll: true })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-wishlist bh-bg-white">
        <div class="bh-container">
            <h1 class="bh-heading bh-my">{{ pageTitle }}</h1>
            <p v-if="!items.length" class="bh-muted">{{ labels.empty }}</p>
            <div v-else class="bh-wishlist-grid">
                <article v-for="item in items" :key="item.id" class="bh-wishlist-card">
                    <a :href="item.href"><img :src="item.imageUrl" :alt="item.name" class="bh-wishlist-card__img" loading="lazy" /></a>
                    <h2 class="bh-wishlist-card__title"><a :href="item.href">{{ item.name }}</a></h2>
                    <p class="bh-price">
                        <span v-html="item.price"></span>
                        <s v-if="item.basePrice" class="bh-muted" v-html="item.basePrice"></s>
                    </p>
                    <div class="bh-wishlist-card__actions">
                        <button class="bh-btn bh-btn--primary bh-btn--sm" type="button" @click="addToCart(item)">{{ labels.addToCart }}</button>
                        <button class="bh-btn bh-btn--ghost bh-btn--sm" type="button" @click="removeItem(item)">{{ labels.remove }}</button>
                    </div>
                </article>
            </div>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'" v-html="link.label"></a>
            </nav>
        </div>
    </section>
</template>
