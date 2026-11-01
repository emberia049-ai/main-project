<script setup>
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import DeliveryLayout from '../../../Layouts/DeliveryLayout.vue'

defineOptions({ layout: DeliveryLayout })

const props = defineProps({
    pageTitle: { type: String, default: 'Assigned Deliveries' },
    orders: {
        type: [Array, Object],
        default: () => [],
    },
    currentStatus: { type: String, default: 'all' },
    stats: {
        type: Object,
        default: () => ({
            all: 0,
            assigned: 0,
            picked_up: 0,
            on_the_way: 0,
            completed: 0,
            cancelled: 0,
        }),
    },
    routes: { type: Object, required: true },
    labels: {
        type: Object,
        default: () => ({
            title: 'Assigned Deliveries',
            subtitle: 'Track and update delivery assignments, route progress, and parcel status.',
            noOrders: 'No orders found matching the selected filter.',
            statusAll: 'All Orders',
            statusAssigned: 'Assigned',
            statusPickedUp: 'Picked Up',
            statusOnTheWay: 'On The Way',
            statusCompleted: 'Delivered',
            statusCancelled: 'Cancelled',
            markPickedUp: 'Pick Up',
            markOnTheWay: 'Start Trip',
            markDelivered: 'Delivered',
            viewOrder: 'View Order',
        }),
    },
})

const orderList = computed(() => {
    if (Array.isArray(props.orders)) return props.orders
    return props.orders?.data || []
})

const statusTabs = computed(() => [
    { key: 'all', label: props.labels.statusAll, count: props.stats.all, href: props.routes.allDeliveries || props.routes.assignedDeliveries },
    { key: 'assigned', label: props.labels.statusAssigned, count: props.stats.assigned, href: props.routes.assignedDeliveries },
    { key: 'picked_up', label: props.labels.statusPickedUp, count: props.stats.picked_up, href: props.routes.pickupDeliveries },
    { key: 'on_the_way', label: props.labels.statusOnTheWay, count: props.stats.on_the_way, href: props.routes.onTheWayDeliveries },
    { key: 'completed', label: props.labels.statusCompleted, count: props.stats.completed, href: props.routes.completedDeliveries },
    { key: 'cancelled', label: props.labels.statusCancelled, count: props.stats.cancelled, href: props.routes.cancelledDeliveries },
].filter(tab => Boolean(tab.href)))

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

    <div class="bh-delivery-orders">
        <header class="bh-orders-header">
            <div>
                <h1 class="bh-orders-header__title">{{ pageTitle }}</h1>
                <p class="bh-orders-header__subtitle">{{ labels.subtitle }}</p>
            </div>
            <Link :href="routes.dashboard" class="bh-btn bh-btn--outline">
                &larr; Return to Dashboard
            </Link>
        </header>

        <!-- Status Filter Tabs -->
        <nav class="bh-orders-tabs" aria-label="Order filters">
            <Link
                v-for="tab in statusTabs"
                :key="tab.key"
                :href="tab.href"
                class="bh-orders-tab"
                :class="{ 'is-active': currentStatus === tab.key }"
            >
                <span>{{ tab.label }}</span>
                <span v-if="tab.count !== undefined" class="bh-orders-tab__badge">{{ tab.count }}</span>
            </Link>
        </nav>

        <!-- Orders Listing -->
        <div v-if="orderList.length === 0" class="bh-empty-orders">
            <span class="bh-empty-orders__icon">📦</span>
            <p class="bh-empty-orders__text">{{ labels.noOrders }}</p>
        </div>

        <div v-else class="bh-orders-cards">
            <article
                v-for="order in orderList"
                :key="order.id"
                class="bh-order-card"
            >
                <div class="bh-order-card__header">
                    <div>
                        <strong class="bh-order-card__code">{{ order.code }}</strong>
                        <span class="bh-order-card__date">{{ order.date }}</span>
                    </div>
                    <span
                        class="bh-status-pill"
                        :class="`bh-status-pill--${order.delivery_status}`"
                    >
                        {{ order.delivery_status?.replace('_', ' ') }}
                    </span>
                </div>

                <div class="bh-order-card__body">
                    <div class="bh-order-info">
                        <span class="bh-order-info__label">Customer</span>
                        <strong class="bh-order-info__name">{{ order.customer_name }}</strong>
                        <span class="bh-order-info__sub">{{ order.customer_phone }}</span>
                    </div>

                    <div class="bh-order-info">
                        <span class="bh-order-info__label">Shipping Destination</span>
                        <p class="bh-order-info__address">{{ order.shipping_address }}</p>
                    </div>

                    <div class="bh-order-info">
                        <span class="bh-order-info__label">Payment & Value</span>
                        <div class="bh-order-info__payment">
                            <span class="bh-payment-badge">{{ order.payment_type }}</span>
                            <span
                                class="bh-payment-status"
                                :class="order.payment_status === 'paid' ? 'is-paid' : 'is-unpaid'"
                            >
                                {{ order.payment_status }}
                            </span>
                        </div>
                        <strong class="bh-order-info__price">{{ order.grand_total }}</strong>
                    </div>
                </div>

                <div class="bh-order-card__actions">
                    <Link
                        v-if="order.view_url"
                        :href="order.view_url"
                        class="bh-btn bh-btn--sm bh-btn--outline"
                    >
                        {{ labels.viewOrder }}
                    </Link>

                    <button
                        v-if="order.delivery_status === 'pending' || order.delivery_status === 'confirmed'"
                        type="button"
                        class="bh-btn bh-btn--sm bh-btn--primary"
                        @click="updateStatus(order.id, 'picked_up')"
                    >
                        {{ labels.markPickedUp }}
                    </button>

                    <button
                        v-else-if="order.delivery_status === 'picked_up'"
                        type="button"
                        class="bh-btn bh-btn--sm bh-btn--primary"
                        @click="updateStatus(order.id, 'on_the_way')"
                    >
                        {{ labels.markOnTheWay }}
                    </button>

                    <button
                        v-else-if="order.delivery_status === 'on_the_way'"
                        type="button"
                        class="bh-btn bh-btn--sm bh-btn--success"
                        @click="updateStatus(order.id, 'delivered')"
                    >
                        {{ labels.markDelivered }}
                    </button>
                </div>
            </article>
        </div>
    </div>
</template>

<style scoped>
.bh-delivery-orders {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.bh-orders-header {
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

.bh-orders-header__title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 0.25rem 0;
}

.bh-orders-header__subtitle {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
}

.bh-orders-tabs {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    padding: 0.5rem;
    display: flex;
    gap: 0.375rem;
    overflow-x: auto;
}

.bh-orders-tab {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.875rem;
    border-radius: 0.375rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #64748b;
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.bh-orders-tab:hover {
    background: #f8fafc;
    color: #0f172a;
}

.bh-orders-tab.is-active {
    background: #2563eb;
    color: #ffffff;
    font-weight: 600;
}

.bh-orders-tab__badge {
    background: rgba(0, 0, 0, 0.08);
    font-size: 0.75rem;
    padding: 0.125rem 0.375rem;
    border-radius: 9999px;
}

.bh-orders-tab.is-active .bh-orders-tab__badge {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

.bh-empty-orders {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 3.5rem 1rem;
    text-align: center;
    color: #64748b;
}

.bh-empty-orders__icon {
    font-size: 2.5rem;
    display: block;
    margin-bottom: 0.5rem;
}

.bh-empty-orders__text {
    font-size: 0.9375rem;
    margin: 0;
}

.bh-orders-cards {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.bh-order-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.25rem;
}

.bh-order-card__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #f8fafc;
}

.bh-order-card__code {
    font-size: 1rem;
    color: #0f172a;
    margin-right: 0.75rem;
}

.bh-order-card__date {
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

.bh-order-card__body {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.bh-order-info {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.bh-order-info__label {
    font-size: 0.75rem;
    color: #64748b;
    text-transform: uppercase;
    font-weight: 600;
}

.bh-order-info__name {
    font-size: 0.875rem;
    color: #1e293b;
}

.bh-order-info__sub {
    font-size: 0.8125rem;
    color: #64748b;
}

.bh-order-info__address {
    font-size: 0.8125rem;
    color: #334155;
    margin: 0;
    line-height: 1.4;
}

.bh-order-info__payment {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.bh-payment-badge {
    background: #f1f5f9;
    padding: 0.125rem 0.375rem;
    border-radius: 0.25rem;
    font-size: 0.75rem;
    font-weight: 500;
}

.bh-payment-status {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.bh-payment-status.is-paid {
    color: #16a34a;
}

.bh-payment-status.is-unpaid {
    color: #dc2626;
}

.bh-order-info__price {
    font-size: 1.125rem;
    color: #0f172a;
    margin-top: 0.25rem;
}

.bh-order-card__actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
    padding-top: 0.75rem;
    border-top: 1px solid #f1f5f9;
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
</style>

