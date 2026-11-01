<script setup>
import { Head, Link } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true },
    product: { type: Object, required: true },
    reviews: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-review-detail" aria-labelledby="bh-review-detail-title">
        <header class="bh-seller-review-detail__heading bh-card"><div><Link :href="routes.index">← {{ labels.back }}</Link><h1 id="bh-review-detail-title">{{ product.name }}</h1></div></header>
        <article v-for="review in reviews" :key="review.id" class="bh-card bh-review"><strong>{{ review.user }}</strong> <span>★ {{ review.rating }}</span><p>{{ review.comment }}</p><small>{{ review.createdAt }}</small></article>
        <p v-if="!reviews.length" class="bh-card">{{ labels.empty }}</p>
        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
        </nav>
    </section>
</template>
