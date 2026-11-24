<script setup>
import { Head, Link } from '@inertiajs/vue3'
import DeliveryLayout from '../../../Layouts/DeliveryLayout.vue'

defineOptions({ layout: DeliveryLayout })

const props = defineProps({
    pageTitle: { type: String, default: 'Earnings & Collections' },
    stats: {
        type: Object,
        default: () => ({
            totalEarningsFormatted: '$0.00',
            totalCollectionsFormatted: '$0.00',
            deliveredOrdersCount: 0,
        }),
    },
    earningsHistory: { type: Array, default: () => [] },
    collectionsHistory: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: {
        type: Object,
        default: () => ({
            title: 'Earnings & Cash Collections',
            subtitle: 'Immutable record of credited delivery commissions and cash collected from customers.',
            totalEarnings: 'Total Delivery Earnings',
            totalCollections: 'Cash Collections Balance',
            deliveredTrips: 'Delivered Packages',
            earningsTab: 'Delivery Earnings History',
            collectionsTab: 'Cash Collections History',
            noRecords: 'No history records found.',
            orderCode: 'Order Code',
            amount: 'Amount',
            type: 'Credit Type',
            state: 'State',
            remitted: 'Remitted',
            open: 'Open',
            date: 'Timestamp',
        }),
    },
})
</script>

<template>
    <Head :title="pageTitle" />

    <div class="bh-earnings-view">
        <header class="bh-earnings-header">
            <div>
                <h1 class="bh-earnings-header__title">{{ labels.title }}</h1>
                <p class="bh-earnings-header__subtitle">{{ labels.subtitle }}</p>
            </div>
            <Link :href="routes.dashboard" class="bh-btn bh-btn--outline">
                &larr; Return to Dashboard
            </Link>
        </header>

        <!-- Metric Summary Cards -->
        <div class="bh-earnings-grid">
            <div class="bh-stat-card bh-stat-card--emerald">
                <span class="bh-stat-card__icon">💰</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.totalEarnings }}</span>
                    <strong class="bh-stat-card__val">{{ stats.totalEarningsFormatted }}</strong>
                </div>
            </div>

            <div class="bh-stat-card bh-stat-card--indigo">
                <span class="bh-stat-card__icon">💵</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.totalCollections }}</span>
                    <strong class="bh-stat-card__val">{{ stats.totalCollectionsFormatted }}</strong>
                </div>
            </div>

            <div class="bh-stat-card bh-stat-card--blue">
                <span class="bh-stat-card__icon">📦</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.deliveredTrips }}</span>
                    <strong class="bh-stat-card__val">{{ stats.deliveredOrdersCount }}</strong>
                </div>
            </div>
        </div>

        <!-- Earnings Ledger Table -->
        <section class="bh-ledger-card" aria-labelledby="earnings-heading">
            <h2 id="earnings-heading" class="bh-ledger-card__title">{{ labels.earningsTab }}</h2>
            <div v-if="earningsHistory.length === 0" class="bh-empty-ledger">
                <p>{{ labels.noRecords }}</p>
            </div>
            <div v-else class="bh-table-wrapper">
                <table class="bh-table">
                    <thead>
                        <tr>
                            <th>{{ labels.orderCode }}</th>
                            <th>{{ labels.amount }}</th>
                            <th>{{ labels.type }}</th>
                            <th>{{ labels.date }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in earningsHistory" :key="item.id">
                            <td><strong>{{ item.order_code }}</strong></td>
                            <td class="bh-amount bh-amount--credit">+{{ item.amount }}</td>
                            <td><span class="bh-badge bh-badge--info">{{ item.type }}</span></td>
                            <td class="bh-date">{{ item.date }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Collections History Table -->
        <section class="bh-ledger-card" aria-labelledby="collections-heading">
            <h2 id="collections-heading" class="bh-ledger-card__title">{{ labels.collectionsTab }}</h2>
            <div v-if="collectionsHistory.length === 0" class="bh-empty-ledger">
                <p>{{ labels.noRecords }}</p>
            </div>
            <div v-else class="bh-table-wrapper">
                <table class="bh-table">
                    <thead>
                        <tr>
                            <th>{{ labels.orderCode }}</th>
                            <th>{{ labels.amount }}</th>
                            <th>{{ labels.state }}</th>
                            <th>{{ labels.date }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in collectionsHistory" :key="item.id">
                            <td><strong>{{ item.order_code }}</strong></td>
                            <td class="bh-amount">{{ item.amount }}</td>
                            <td>{{ item.remitted ? labels.remitted : labels.open }}</td>
                            <td class="bh-date">{{ item.date }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

<style scoped>
.bh-earnings-view {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.bh-earnings-header {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.bh-earnings-header__title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 0.25rem 0;
}

.bh-earnings-header__subtitle {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
}

.bh-earnings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
}

.bh-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.bh-stat-card__icon {
    font-size: 2rem;
}

.bh-stat-card__label {
    display: block;
    font-size: 0.8125rem;
    color: #64748b;
    margin-bottom: 0.125rem;
}

.bh-stat-card__val {
    display: block;
    font-size: 1.375rem;
    font-weight: 700;
    color: #0f172a;
}

.bh-ledger-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
}

.bh-ledger-card__title {
    font-size: 1.125rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 1rem 0;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #f1f5f9;
}

.bh-empty-ledger {
    padding: 2rem 1rem;
    text-align: center;
    color: #64748b;
    font-size: 0.875rem;
}

.bh-table-wrapper {
    overflow-x: auto;
}

.bh-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.bh-table th {
    text-align: left;
    padding: 0.75rem;
    background: #f8fafc;
    color: #64748b;
    font-weight: 600;
    border-bottom: 1px solid #e2e8f0;
}

.bh-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
}

.bh-amount {
    font-weight: 600;
}

.bh-amount--credit {
    color: #16a34a;
}

.bh-badge--info {
    background: #e0f2fe;
    color: #0369a1;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.125rem 0.375rem;
    border-radius: 0.25rem;
}

.bh-date {
    font-size: 0.8125rem;
    color: #64748b;
}

.bh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    font-weight: 600;
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
}

.bh-btn--outline {
    border-color: #cbd5e1;
    color: #334155;
    background: #ffffff;
}

.bh-btn--outline:hover {
    background: #f8fafc;
    border-color: #94a3b8;
}
</style>

