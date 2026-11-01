<script setup>
import { Head, Link } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true },
    queries: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-queries" aria-labelledby="bh-queries-title">
        <header class="bh-seller-queries__heading"><div><p class="bh-kicker">SELLER WORKSPACE / SUPPORT</p><h1 id="bh-queries-title">{{ pageTitle }}</h1></div></header>
        <div class="bh-card bh-seller-queries__table-wrap">
            <table>
                <thead><tr><th scope="col">{{ labels.product }}</th><th scope="col">{{ labels.customer }}</th><th scope="col">{{ labels.question }}</th><th scope="col">{{ labels.status }}</th><th scope="col">{{ labels.date }}</th></tr></thead>
                <tbody>
                    <tr v-for="query in queries" :key="query.id"><td><Link :href="query.showUrl">{{ query.product }}</Link></td><td>{{ query.customer }}</td><td>{{ query.question }}</td><td><span class="bh-badge" :class="query.replied ? 'bh-badge--success' : 'bh-badge--warning'">{{ query.replied ? labels.replied : labels.pending }}</span></td><td>{{ query.createdAt }}</td></tr>
                    <tr v-if="!queries.length"><td colspan="5">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
