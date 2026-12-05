<script setup>
import { Head, Link } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true },
    metrics: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-dashboard" aria-labelledby="bh-seller-dashboard-title">
        <header class="bh-seller-dashboard__heading"><div><p class="bh-kicker">SELLER WORKSPACE / OVERVIEW</p><h1 id="bh-seller-dashboard-title">{{ pageTitle }}</h1></div></header>

        <h2 class="bh-section-title">{{ labels.earnings }}</h2>
        <div class="bh-grid bh-grid--3">
            <article class="bh-card bh-metric-card bh-metric-card--warning">
                <p class="bh-metric-card__label">{{ labels.availableBalance }}</p>
                <h3>{{ metrics.available_balance_formatted }}</h3>
                <Link v-if="metrics.available_balance != 0" class="bh-btn bh-btn--dark" :href="routes.withdrawRequests">{{ labels.withdraw }}</Link>
            </article>
            <article class="bh-card bh-metric-card bh-metric-card--secondary">
                <p class="bh-metric-card__label">{{ labels.pendingBalance }}</p>
                <h3>{{ metrics.pending_balance_formatted }}</h3>
                <Link v-if="metrics.available_balance != 0" class="bh-btn bh-btn--dark" :href="routes.withdrawRequests">{{ labels.withdraw }}</Link>
            </article>
            <article v-if="metrics.seller_type === 'store_partner'" class="bh-card bh-metric-card">
                <p class="bh-metric-card__label">{{ labels.upcomingProfit }}</p>
                <h3>{{ metrics.upcoming_profit_formatted }}</h3>
            </article>
            <article v-else class="bh-card bh-metric-card">
                <p class="bh-metric-card__label">{{ labels.upcomingSale }}</p>
                <h3>{{ metrics.upcoming_sale_formatted }}</h3>
            </article>
        </div>

        <template v-if="metrics.seller_type !== 'brand_partner'">
            <h2 class="bh-section-title">{{ labels.marketplaceStats }}</h2>
            <div class="bh-grid bh-grid--4">
                <article class="bh-card bh-stat-card bh-stat-card--success">
                    <h3>{{ labels.availableBalance }}</h3><p>{{ labels.amountForWithdraw }}</p>
                    <strong>{{ metrics.wallet_amount_formatted }}</strong>
                    <Link v-if="metrics.wallet_amount" class="bh-btn bh-btn--primary" :href="routes.withdrawRequests">{{ labels.withdraw }}</Link>
                </article>
                <article class="bh-card bh-stat-card bh-stat-card--warning"><h3>{{ labels.upcomingProfits }}</h3><p>{{ labels.marketplaceCommission }}</p><strong>0</strong></article>
                <article class="bh-card bh-stat-card bh-stat-card--info"><h3>{{ labels.commissionEarned }}</h3><p>{{ labels.commissionFromMarketplace }}</p><strong>0</strong></article>
                <article class="bh-card bh-stat-card"><h3>{{ labels.totalWithdrawn }}</h3><p>{{ labels.withdrawnAmount }}</p><strong>0</strong></article>
            </div>
            <div class="bh-grid bh-grid--2">
                <article class="bh-card bh-stat-card"><h3>{{ labels.marketplaceImports }}</h3><strong>{{ metrics.marketplace_imports }}</strong></article>
                <article class="bh-card bh-stat-card"><h3>{{ labels.pendingMarketOrders }}</h3><strong>{{ metrics.pending_market_orders }}</strong></article>
            </div>
        </template>

        <h2 class="bh-section-title">{{ labels.topProducts }}</h2>
        <div class="bh-card bh-seller-dashboard__table-wrap">
            <table>
                <caption class="bh-visually-hidden">{{ labels.topProducts }}</caption>
                <thead><tr><th scope="col">{{ labels.product }}</th><th scope="col">{{ labels.price }}</th><th scope="col">{{ labels.sales }}</th><th scope="col">{{ labels.rating }}</th></tr></thead>
                <tbody>
                    <tr v-for="product in metrics.products" :key="product.id">
                        <td><Link :href="product.editUrl"><img :src="product.thumbnail" :alt="product.name" class="bh-thumb"> {{ product.name }}</Link></td>
                        <td>{{ product.price }}</td><td>{{ product.sales }}</td><td>{{ product.rating }}</td>
                    </tr>
                    <tr v-if="!metrics.products?.length"><td colspan="4">{{ labels.emptyProducts }}</td></tr>
                </tbody>
            </table>
        </div>

        <h2 class="bh-section-title">{{ labels.salesLast7Days }}</h2>
        <div class="bh-card bh-seller-dashboard__sales">
            <div v-for="sale in metrics.last_7_days_sales" :key="sale.date" class="bh-sale-row">
                <span>{{ sale.date }}</span><strong>{{ sale.totalFormatted }}</strong>
                <div class="bh-sale-bar"><span :style="{ width: Math.min(100, Math.max(2, (sale.total / Math.max(...metrics.last_7_days_sales.map(s => s.total), 1)) * 100)) + '%' }"></span></div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-seller-dashboard .bh-grid > .bh-card {
    min-width: 0;
}

.bh-seller-dashboard .bh-metric-card .bh-btn {
    box-sizing: border-box;
    max-width: 100%;
    white-space: normal;
    overflow-wrap: anywhere;
}

@media (max-width: 480px) {
    .bh-seller-dashboard .bh-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
