<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import DeliveryLayout from '../../Layouts/DeliveryLayout.vue'

defineOptions({ layout: DeliveryLayout })

const props = defineProps({
    pageTitle: { type: String, default: 'Delivery Dashboard' },
    user: { type: Object, required: true },
    stats: {
        type: Object,
        default: () => ({
            completedDeliveries: 0,
            pendingDeliveries: 0,
            onTheWayDeliveries: 0,
            pickedUpDeliveries: 0,
            cancelledDeliveries: 0,
            totalEarnings: 0,
            totalEarningsFormatted: '$0.00',
            totalCollections: 0,
            totalCollectionsFormatted: '$0.00',
        }),
    },
    assignedDeliveries: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: {
        type: Object,
        default: () => ({
            welcome: 'Welcome, Delivery Partner',
            subtitle: 'Overview of your assigned parcels, earnings, and delivery trips.',
            completed: 'Completed Trips',
            pending: 'Pending Deliveries',
            onTheWay: 'On The Way',
            totalEarnings: 'Total Earnings',
            totalCollections: 'Total Collections',
            activeAssignments: 'Active Delivery Assignments',
            noDeliveries: 'No active deliveries assigned at the moment.',
            orderCode: 'Order Code',
            customer: 'Customer & Contact',
            address: 'Delivery Address',
            payment: 'Payment',
            amount: 'Amount',
            status: 'Status',
            action: 'Action',
            markPickedUp: 'Mark Picked Up',
            markOnTheWay: 'Mark On The Way',
            markDelivered: 'Confirm Delivery',
            viewDetails: 'View Details',
        }),
    },
})

function updateStatus(orderId, status) {
    if (!props.routes.updateStatus) return
    router.post(props.routes.updateStatus, {
        order_id: orderId,
        status: status,
    }, {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head :title="pageTitle" />

    <div class="bh-delivery-dashboard">
        <!-- Top Banner -->
        <header class="bh-delivery-header">
            <div>
                <h1 class="bh-delivery-header__title">{{ labels.welcome }}, {{ user.name }}</h1>
                <p class="bh-delivery-header__subtitle">{{ labels.subtitle }}</p>
            </div>
            <div class="bh-delivery-header__actions">
                <Link :href="routes.assignedDeliveries" class="bh-btn bh-btn--outline">
                    {{ labels.pending }} ({{ stats.pendingDeliveries }})
                </Link>
                <Link :href="routes.profile" class="bh-btn bh-btn--primary">
                    Delivery Profile
                </Link>
            </div>
        </header>

        <!-- Metrics Grid -->
        <div class="bh-delivery-grid">
            <div class="bh-stat-card bh-stat-card--blue">
                <span class="bh-stat-card__icon">📦</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.pending }}</span>
                    <strong class="bh-stat-card__value">{{ stats.pendingDeliveries }}</strong>
                </div>
            </div>

            <div class="bh-stat-card bh-stat-card--amber">
                <span class="bh-stat-card__icon">🛵</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.onTheWay }}</span>
                    <strong class="bh-stat-card__value">{{ stats.onTheWayDeliveries }}</strong>
                </div>
            </div>

            <div class="bh-stat-card bh-stat-card--green">
                <span class="bh-stat-card__icon">✅</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.completed }}</span>
                    <strong class="bh-stat-card__value">{{ stats.completedDeliveries }}</strong>
                </div>
            </div>

            <div class="bh-stat-card bh-stat-card--emerald">
                <span class="bh-stat-card__icon">💰</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.totalEarnings }}</span>
                    <strong class="bh-stat-card__value">{{ stats.totalEarningsFormatted }}</strong>
                </div>
            </div>

            <div class="bh-stat-card bh-stat-card--indigo">
                <span class="bh-stat-card__icon">💳</span>
                <div>
                    <span class="bh-stat-card__label">{{ labels.totalCollections }}</span>
                    <strong class="bh-stat-card__value">{{ stats.totalCollectionsFormatted }}</strong>
                </div>
            </div>
        </div>

        <!-- Assignments Section -->
        <section class="bh-delivery-section" aria-labelledby="assignments-heading">
            <div class="bh-delivery-section__header">
                <h2 id="assignments-heading" class="bh-delivery-section__title">
                    {{ labels.activeAssignments }}
                </h2>
                <Link :href="routes.assignedDeliveries" class="bh-delivery-section__link">
                    View All Assigned &rarr;
                </Link>
            </div>

            <div v-if="assignedDeliveries.length === 0" class="bh-empty-state">
                <span class="bh-empty-state__icon">📭</span>
                <p class="bh-empty-state__text">{{ labels.noDeliveries }}</p>
            </div>

            <div v-else class="bh-deliveries-list">
                <article
                    v-for="delivery in assignedDeliveries"
                    :key="delivery.id"
                    class="bh-delivery-card"
                >
                    <div class="bh-delivery-card__top">
                        <div class="bh-delivery-card__code">
                            <strong>{{ delivery.code }}</strong>
                            <span class="bh-delivery-card__date">{{ delivery.date }}</span>
                        </div>
                        <span
                            class="bh-status-pill"
                            :class="`bh-status-pill--${delivery.delivery_status}`"
                        >
                            {{ delivery.delivery_status?.replace('_', ' ') }}
                        </span>
                    </div>

                    <div class="bh-delivery-card__grid">
                        <div class="bh-delivery-info-group">
                            <span class="bh-delivery-info-group__label">{{ labels.customer }}</span>
                            <strong class="bh-delivery-info-group__val">{{ delivery.customer_name }}</strong>
                            <span class="bh-delivery-info-group__sub">{{ delivery.customer_phone }}</span>
                        </div>

                        <div class="bh-delivery-info-group">
                            <span class="bh-delivery-info-group__label">{{ labels.address }}</span>
                            <span class="bh-delivery-info-group__val">{{ delivery.shipping_address }}</span>
                        </div>

                        <div class="bh-delivery-info-group">
                            <span class="bh-delivery-info-group__label">{{ labels.payment }}</span>
                            <span class="bh-delivery-info-group__val">{{ delivery.payment_type }}</span>
                            <span
                                class="bh-payment-pill"
                                :class="delivery.payment_status === 'paid' ? 'is-paid' : 'is-unpaid'"
                            >
                                {{ delivery.payment_status }}
                            </span>
                        </div>

                        <div class="bh-delivery-info-group">
                            <span class="bh-delivery-info-group__label">{{ labels.amount }}</span>
                            <strong class="bh-delivery-info-group__price">{{ delivery.grand_total }}</strong>
                        </div>
                    </div>

                    <div class="bh-delivery-card__actions">
                        <Link
                            v-if="delivery.view_url"
                            :href="delivery.view_url"
                            class="bh-btn bh-btn--sm bh-btn--outline"
                        >
                            {{ labels.viewDetails }}
                        </Link>

                        <button
                            v-if="delivery.delivery_status === 'pending' || delivery.delivery_status === 'confirmed'"
                            type="button"
                            class="bh-btn bh-btn--sm bh-btn--primary"
                            @click="updateStatus(delivery.id, 'picked_up')"
                        >
                            {{ labels.markPickedUp }}
                        </button>

                        <button
                            v-else-if="delivery.delivery_status === 'picked_up'"
                            type="button"
                            class="bh-btn bh-btn--sm bh-btn--primary"
                            @click="updateStatus(delivery.id, 'on_the_way')"
                        >
                            {{ labels.markOnTheWay }}
                        </button>

                        <button
                            v-else-if="delivery.delivery_status === 'on_the_way'"
                            type="button"
                            class="bh-btn bh-btn--sm bh-btn--success"
                            @click="updateStatus(delivery.id, 'delivered')"
                        >
                            {{ labels.markDelivered }}
                        </button>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>

<style scoped>
.bh-delivery-dashboard {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.bh-delivery-header {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.bh-delivery-header__title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 0.25rem 0;
}

.bh-delivery-header__subtitle {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
}

.bh-delivery-header__actions {
    display: flex;
    gap: 0.75rem;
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

.bh-btn--sm {
    padding: 0.375rem 0.75rem;
    font-size: 0.8125rem;
}

.bh-btn--primary {
    background: #2563eb;
    color: #ffffff;
}

.bh-btn--primary:hover {
    background: #1d4ed8;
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

.bh-btn--success {
    background: #16a34a;
    color: #ffffff;
}

.bh-btn--success:hover {
    background: #15803d;
}

.bh-delivery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
}

.bh-stat-card__icon {
    font-size: 1.875rem;
}

.bh-stat-card__label {
    display: block;
    font-size: 0.8125rem;
    color: #64748b;
    margin-bottom: 0.125rem;
}

.bh-stat-card__value {
    display: block;
    font-size: 1.375rem;
    font-weight: 700;
    color: #0f172a;
}

.bh-delivery-section {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
}

.bh-delivery-section__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.25rem;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 0.75rem;
}

.bh-delivery-section__title {
    font-size: 1.125rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

.bh-delivery-section__link {
    font-size: 0.875rem;
    font-weight: 600;
    color: #2563eb;
    text-decoration: none;
}

.bh-delivery-section__link:hover {
    text-decoration: underline;
}

.bh-empty-state {
    text-align: center;
    padding: 3rem 1rem;
    color: #64748b;
}

.bh-empty-state__icon {
    font-size: 2.5rem;
    display: block;
    margin-bottom: 0.5rem;
}

.bh-empty-state__text {
    font-size: 0.9375rem;
    margin: 0;
}

.bh-deliveries-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.bh-delivery-card {
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    padding: 1.25rem;
    background: #ffffff;
    transition: border-color 0.15s ease;
}

.bh-delivery-card:hover {
    border-color: #cbd5e1;
}

.bh-delivery-card__top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #f8fafc;
}

.bh-delivery-card__code {
    display: flex;
    gap: 0.75rem;
    align-items: baseline;
}

.bh-delivery-card__date {
    font-size: 0.75rem;
    color: #94a3b8;
}

.bh-status-pill {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
    padding: 0.25rem 0.625rem;
    border-radius: 9999px;
    background: #f1f5f9;
    color: #475569;
}

.bh-status-pill--pending,
.bh-status-pill--confirmed {
    background: #fef3c7;
    color: #92400e;
}

.bh-status-pill--picked_up {
    background: #e0e7ff;
    color: #3730a3;
}

.bh-status-pill--on_the_way {
    background: #fed7aa;
    color: #9a3412;
}

.bh-status-pill--delivered {
    background: #dcfce7;
    color: #166534;
}

.bh-status-pill--cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.bh-delivery-card__grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.bh-delivery-info-group {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}

.bh-delivery-info-group__label {
    font-size: 0.75rem;
    color: #64748b;
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.025em;
}

.bh-delivery-info-group__val {
    font-size: 0.875rem;
    color: #1e293b;
}

.bh-delivery-info-group__sub {
    font-size: 0.8125rem;
    color: #64748b;
}

.bh-delivery-info-group__price {
    font-size: 1rem;
    color: #0f172a;
}

.bh-payment-pill {
    display: inline-block;
    font-size: 0.6875rem;
    padding: 0.125rem 0.375rem;
    border-radius: 0.25rem;
    font-weight: 600;
    text-transform: uppercase;
    margin-top: 0.25rem;
    width: fit-content;
}

.bh-payment-pill.is-paid {
    background: #dcfce7;
    color: #15803d;
}

.bh-payment-pill.is-unpaid {
    background: #fee2e2;
    color: #b91c1c;
}

.bh-delivery-card__actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
    padding-top: 0.75rem;
    border-top: 1px solid #f1f5f9;
}
</style>

