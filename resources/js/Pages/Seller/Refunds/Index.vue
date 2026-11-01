<script setup>
import { Head, Link } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true },
    refunds: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
const statusClass = { approved: 'bh-badge--success', rejected: 'bh-badge--danger', pending: 'bh-badge--warning' }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-refunds" aria-labelledby="bh-refunds-title">
        <header class="bh-seller-refunds__heading"><div><p class="bh-kicker">SELLER WORKSPACE / SUPPORT</p><h1 id="bh-refunds-title">{{ pageTitle }}</h1></div></header>
        <div class="bh-card bh-seller-refunds__table-wrap">
            <table>
                <thead><tr><th scope="col">{{ labels.order }}</th><th scope="col">{{ labels.product }}</th><th scope="col">{{ labels.customer }}</th><th scope="col">{{ labels.amount }}</th><th scope="col">{{ labels.status }}</th><th scope="col">{{ labels.reason }}</th><th scope="col">{{ labels.date }}</th></tr></thead>
                <tbody>
                    <tr v-for="refund in refunds" :key="refund.id"><td><Link :href="refund.showUrl">{{ refund.orderCode }}</Link></td><td>{{ refund.product }}</td><td>{{ refund.customer }}</td><td>{{ refund.amount }}</td><td><span class="bh-badge" :class="statusClass[refund.status] || 'bh-badge--warning'">{{ refund.statusLabel }}</span></td><td>{{ refund.reason }}</td><td>{{ refund.createdAt }}</td></tr>
                    <tr v-if="!refunds.length"><td colspan="7">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
