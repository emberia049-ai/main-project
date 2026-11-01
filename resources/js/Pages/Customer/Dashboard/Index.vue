<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    user: { type: Object, required: true },
    welcomeCoupon: { type: Object, default: null },
    stats: { type: Object, required: true },
    recentOrders: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

function copyCoupon(code) {
    if (!code) return
    if (navigator?.clipboard?.writeText) {
        navigator.clipboard.writeText(code)
    }
}
</script>

<template>
    <Head :title="pageTitle" />

    <section class="bh-customer-dashboard" aria-labelledby="bh-dashboard-title">
        <!-- Welcome Header -->
        <header class="bh-card bh-dashboard-header">
            <div>
                <p class="bh-eyebrow">{{ labels.customerWorkspace }}</p>
                <h1 id="bh-dashboard-title" class="bh-heading">
                    {{ labels.welcomeBack }}, {{ user.name }}
                </h1>
                <p class="bh-subtext">{{ labels.dashboardOverview }}</p>
            </div>
            <div class="bh-header-actions">
                <Link :href="routes.profile" class="bh-btn bh-btn--outline">
                    {{ labels.editProfile }}
                </Link>
                <Link :href="routes.orders" class="bh-btn bh-btn--primary">
                    {{ labels.viewOrders }}
                </Link>
            </div>
        </header>

        <!-- Welcome Coupon Banner -->
        <div v-if="welcomeCoupon" class="bh-card bh-coupon-banner">
            <div class="bh-coupon-content">
                <span class="bh-coupon-badge">{{ labels.welcomeCoupon }}</span>
                <p class="bh-coupon-text">
                    {{ welcomeCoupon.discount }} {{ labels.discountNotice }} {{ welcomeCoupon.validationDays }} {{ labels.daysOfRegistration }}.
                </p>
            </div>
            <button
                type="button"
                class="bh-btn bh-btn--sm bh-btn--primary"
                @click="copyCoupon(welcomeCoupon.code)"
            >
                {{ labels.copyCode }} ({{ welcomeCoupon.code }})
            </button>
        </div>

        <!-- Metric Stat Cards -->
        <div class="bh-stats-grid">
            <!-- Wallet Card -->
            <div class="bh-card bh-stat-card bh-stat-card--wallet">
                <div class="bh-stat-top">
                    <span class="bh-stat-label">{{ labels.walletBalance }}</span>
                    <Link :href="routes.wallet" class="bh-stat-link">&rarr;</Link>
                </div>
                <div class="bh-stat-main">
                    <span class="bh-stat-value">{{ stats.balance }}</span>
                </div>
                <div class="bh-stat-sub">
                    <span>{{ labels.walletSpending }}: {{ stats.formattedWalletSpending }}</span>
                </div>
            </div>

            <!-- Orders Card -->
            <div class="bh-card bh-stat-card">
                <div class="bh-stat-top">
                    <span class="bh-stat-label">{{ labels.totalOrders }}</span>
                    <Link :href="routes.orders" class="bh-stat-link">&rarr;</Link>
                </div>
                <div class="bh-stat-main">
                    <span class="bh-stat-value">{{ stats.totalOrders }}</span>
                </div>
                <div class="bh-stat-sub">
                    <span class="bh-text-warning">{{ stats.pendingOrders }} {{ labels.pending }}</span> &bull;
                    <span class="bh-text-success">{{ stats.deliveredOrders }} {{ labels.delivered }}</span>
                </div>
            </div>

            <!-- Deposits Card -->
            <div class="bh-card bh-stat-card">
                <div class="bh-stat-top">
                    <span class="bh-stat-label">{{ labels.totalDeposits }}</span>
                    <Link :href="routes.wallet" class="bh-stat-link">&rarr;</Link>
                </div>
                <div class="bh-stat-main">
                    <span class="bh-stat-value">{{ stats.formattedTotalDeposit }}</span>
                </div>
                <div class="bh-stat-sub">
                    <span class="bh-muted">{{ labels.depositHelp }}</span>
                </div>
            </div>

            <!-- Cart & Wishlist Card -->
            <div class="bh-card bh-stat-card">
                <div class="bh-stat-top">
                    <span class="bh-stat-label">{{ labels.savedItems }}</span>
                    <Link :href="routes.wishlist" class="bh-stat-link">&rarr;</Link>
                </div>
                <div class="bh-stat-main">
                    <span class="bh-stat-value">{{ stats.wishlistCount }}</span>
                    <span class="bh-stat-unit">{{ labels.inWishlist }}</span>
                </div>
                <div class="bh-stat-sub">
                    <span>{{ stats.cartCount }} {{ labels.inCart }}</span>
                </div>
            </div>
        </div>

        <!-- Quick Access Navigation -->
        <div class="bh-quick-links">
            <Link :href="routes.orders" class="bh-card bh-quick-tile">
                <span class="bh-tile-icon">&#128230;</span>
                <span class="bh-tile-label">{{ labels.orderHistory }}</span>
            </Link>
            <Link :href="routes.wallet" class="bh-card bh-quick-tile">
                <span class="bh-tile-icon">&#128179;</span>
                <span class="bh-tile-label">{{ labels.myWallet }}</span>
            </Link>
            <Link :href="routes.wishlist" class="bh-card bh-quick-tile">
                <span class="bh-tile-icon">&#9829;</span>
                <span class="bh-tile-label">{{ labels.myWishlist }}</span>
            </Link>
            <Link :href="routes.support" class="bh-card bh-quick-tile">
                <span class="bh-tile-icon">&#128172;</span>
                <span class="bh-tile-label">{{ labels.supportTickets }}</span>
            </Link>
            <Link :href="routes.addresses" class="bh-card bh-quick-tile">
                <span class="bh-tile-icon">&#128205;</span>
                <span class="bh-tile-label">{{ labels.manageAddresses }}</span>
            </Link>
            <Link :href="routes.profile" class="bh-card bh-quick-tile">
                <span class="bh-tile-icon">&#9881;</span>
                <span class="bh-tile-label">{{ labels.accountSettings }}</span>
            </Link>
        </div>

        <!-- Recent Orders Table -->
        <div class="bh-card bh-table-wrap">
            <div class="bh-table-header">
                <h2 class="bh-subheading">{{ labels.recentOrders }}</h2>
                <Link :href="routes.orders" class="bh-stat-link-inline">{{ labels.viewAllOrders }} &rarr;</Link>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>{{ labels.orderCode }}</th>
                        <th>{{ labels.date }}</th>
                        <th>{{ labels.amount }}</th>
                        <th>{{ labels.deliveryStatus }}</th>
                        <th>{{ labels.paymentStatus }}</th>
                        <th class="bh-text-right">{{ labels.options }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="order in recentOrders" :key="order.id">
                        <td><Link :href="order.showUrl" class="bh-strong">{{ order.code }}</Link></td>
                        <td class="bh-muted">{{ order.date }}</td>
                        <td class="bh-strong">{{ order.grandTotal }}</td>
                        <td>
                            <span class="bh-badge bh-badge--warning">{{ order.deliveryStatus }}</span>
                        </td>
                        <td>
                            <span class="bh-badge" :class="order.paymentStatus === 'paid' ? 'bh-badge--success' : 'bh-badge--danger'">
                                {{ order.paymentStatus }}
                            </span>
                        </td>
                        <td class="bh-text-right">
                            <Link :href="order.showUrl" class="bh-btn bh-btn--sm bh-btn--outline">
                                {{ labels.details }}
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="recentOrders.length === 0">
                        <td colspan="6" class="bh-empty-cell">{{ labels.noRecentOrders }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>

<style scoped>
.bh-customer-dashboard {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.bh-dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding: 1.5rem;
}
.bh-eyebrow {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-brand-berry, #a91560);
    margin-bottom: 0.25rem;
    text-transform: uppercase;
}
.bh-subtext {
    font-size: 0.875rem;
    color: var(--color-slate, #627592);
    margin: 0.25rem 0 0;
}
.bh-header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}
.bh-coupon-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 4px;
}
.bh-coupon-content {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.bh-coupon-badge {
    background: #2563eb;
    color: #ffffff;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    text-transform: uppercase;
}
.bh-coupon-text {
    font-size: 0.875rem;
    color: #1e3a8a;
    margin: 0;
}
.bh-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1.25rem;
}
.bh-stat-card {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.75rem;
}
.bh-stat-card--wallet {
    background: linear-gradient(135deg, var(--color-brand-navy, #13263c) 0%, #1e3b5e 100%);
    color: #ffffff;
}
.bh-stat-card--wallet .bh-stat-label {
    color: rgba(255, 255, 255, 0.75);
}
.bh-stat-card--wallet .bh-stat-value {
    color: #ffffff;
}
.bh-stat-card--wallet .bh-stat-link {
    color: #ffffff;
}
.bh-stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.bh-stat-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate, #627592);
    letter-spacing: 0.04em;
}
.bh-stat-link {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    text-decoration: none;
}
.bh-stat-main {
    display: flex;
    align-items: baseline;
    gap: 0.5rem;
}
.bh-stat-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--color-brand-navy, #13263c);
    line-height: 1.2;
}
.bh-stat-unit {
    font-size: 0.8125rem;
    color: var(--color-slate, #627592);
}
.bh-stat-sub {
    font-size: 0.8125rem;
    color: var(--color-slate, #627592);
}
.bh-quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 1rem;
}
.bh-quick-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1.25rem 1rem;
    text-align: center;
    gap: 0.5rem;
    text-decoration: none;
    transition: all 0.15s ease-in-out;
}
.bh-quick-tile:hover {
    border-color: var(--color-brand-berry, #a91560);
    background: var(--color-canvas, #f5f7f9);
}
.bh-tile-icon {
    font-size: 1.5rem;
}
.bh-tile-label {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--color-brand-navy, #13263c);
}
.bh-table-wrap {
    padding: 1.5rem;
    overflow-x: auto;
}
.bh-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}
.bh-subheading {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 0;
}
.bh-stat-link-inline {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--color-brand-berry, #a91560);
    text-decoration: none;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}
th {
    text-align: left;
    padding: 0.75rem 1rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate, #627592);
    border-bottom: 2px solid var(--color-canvas, #f5f7f9);
}
td {
    padding: 1rem;
    border-bottom: 1px solid var(--color-canvas, #f5f7f9);
}
.bh-strong { font-weight: 700; }
.bh-muted { color: var(--color-slate, #627592); }
.bh-text-warning { color: #d97706; }
.bh-text-success { color: #059669; }
.bh-text-right { text-align: right; }
.bh-empty-cell {
    text-align: center;
    padding: 2.5rem;
    color: var(--color-slate, #627592);
}
.bh-badge {
    display: inline-block;
    padding: 0.25rem 0.625rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 9999px;
    text-transform: capitalize;
}
.bh-badge--success { background: #d1fae5; color: #065f46; }
.bh-badge--warning { background: #fef3c7; color: #92400e; }
.bh-badge--danger { background: #fee2e2; color: #991b1b; }
.bh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    border: 1px solid transparent;
    transition: background 0.15s ease-in-out;
}
.bh-btn--primary {
    background: var(--color-brand-berry, #a91560);
    color: #ffffff;
}
.bh-btn--primary:hover {
    background: #8e1251;
}
.bh-btn--outline {
    background: transparent;
    border-color: var(--color-slate-light, #d1d8e0);
    color: var(--color-brand-navy, #13263c);
}
.bh-btn--outline:hover {
    background: var(--color-canvas, #f5f7f9);
}
.bh-btn--sm {
    padding: 0.25rem 0.625rem;
    font-size: 0.75rem;
}
</style>
