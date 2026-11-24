<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import DeliveryLayout from '../../../Layouts/DeliveryLayout.vue'

defineOptions({ layout: DeliveryLayout })

const props = defineProps({
    pageTitle: { type: String, default: 'Order Details' },
    order: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: {
        type: Object,
        default: () => ({
            title: 'Order Delivery Details',
            subtitle: 'Review shipping destination, customer contact, items, and delivery progression.',
            customerInfo: 'Customer & Contact',
            deliveryAddress: 'Delivery Address',
            orderDetails: 'Order Summary',
            orderCode: 'Order Code',
            placedOn: 'Assigned Date',
            paymentMethod: 'Payment Method',
            paymentStatus: 'Payment Status',
            collectionState: 'Cash collection',
            totalAmount: 'Total Amount',
            itemsInOrder: 'Items in Parcel',
            quantity: 'Qty',
            unitPrice: 'Price',
            markConfirmed: 'Confirm order',
            markPickedUp: 'Mark as Picked Up',
            markOnTheWay: 'Mark as On The Way',
            markDelivered: 'Confirm Delivery',
            backToOrders: 'Back to Deliveries',
        }),
    },
})

function updateStatus(status) {
    if (!props.routes.updateStatus) return
    router.post(props.routes.updateStatus, {
        order_id: props.order.id,
        status: status,
    }, {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head :title="pageTitle" />

    <div class="bh-order-show">
        <header class="bh-order-show__header">
            <div>
                <h1 class="bh-order-show__title">{{ order.code }}</h1>
                <p class="bh-order-show__subtitle">{{ labels.subtitle }}</p>
            </div>
            <div class="bh-order-show__header-actions">
                <Link :href="routes.ordersList || routes.dashboard" class="bh-btn bh-btn--outline">
                    &larr; {{ labels.backToOrders }}
                </Link>

                <button
                    v-if="order.delivery_status === 'pending'"
                    type="button"
                    class="bh-btn bh-btn--primary"
                    @click="updateStatus('confirmed')"
                >
                    {{ labels.markConfirmed }}
                </button>

                <button
                    v-else-if="order.delivery_status === 'confirmed'"
                    type="button"
                    class="bh-btn bh-btn--primary"
                    @click="updateStatus('picked_up')"
                >
                    {{ labels.markPickedUp }}
                </button>

                <button
                    v-else-if="order.delivery_status === 'picked_up'"
                    type="button"
                    class="bh-btn bh-btn--primary"
                    @click="updateStatus('on_the_way')"
                >
                    {{ labels.markOnTheWay }}
                </button>

                <button
                    v-else-if="order.delivery_status === 'on_the_way'"
                    type="button"
                    class="bh-btn bh-btn--success"
                    @click="updateStatus('delivered')"
                >
                    {{ labels.markDelivered }}
                </button>
            </div>
        </header>

        <!-- Current Delivery Stage Indicator -->
        <section class="bh-stage-tracker" aria-label="Delivery progression">
            <div
                class="bh-stage-step"
                :class="{ 'is-complete': true }"
            >
                <div class="bh-stage-step__dot">1</div>
                <span class="bh-stage-step__label">Assigned</span>
            </div>
            <div
                class="bh-stage-step"
                :class="{ 'is-complete': ['picked_up', 'on_the_way', 'delivered'].includes(order.delivery_status) }"
            >
                <div class="bh-stage-step__dot">2</div>
                <span class="bh-stage-step__label">Picked Up</span>
            </div>
            <div
                class="bh-stage-step"
                :class="{ 'is-complete': ['on_the_way', 'delivered'].includes(order.delivery_status) }"
            >
                <div class="bh-stage-step__dot">3</div>
                <span class="bh-stage-step__label">On The Way</span>
            </div>
            <div
                class="bh-stage-step"
                :class="{ 'is-complete': order.delivery_status === 'delivered' }"
            >
                <div class="bh-stage-step__dot">4</div>
                <span class="bh-stage-step__label">Delivered</span>
            </div>
        </section>

        <!-- Two-column Grid -->
        <div class="bh-order-show__grid">
            <div class="bh-card">
                <h2 class="bh-card__title">{{ labels.customerInfo }}</h2>
                <div class="bh-kv-list">
                    <div class="bh-kv-row">
                        <span class="bh-kv-row__k">Customer Name</span>
                        <strong class="bh-kv-row__v">{{ order.customer_name }}</strong>
                    </div>
                    <div class="bh-kv-row">
                        <span class="bh-kv-row__k">Phone Number</span>
                        <a :href="`tel:${order.customer_phone}`" class="bh-kv-row__v bh-link">{{ order.customer_phone }}</a>
                    </div>
                    <div v-if="order.customer_email" class="bh-kv-row">
                        <span class="bh-kv-row__k">Email</span>
                        <span class="bh-kv-row__v">{{ order.customer_email }}</span>
                    </div>
                </div>

                <h2 class="bh-card__title bh-card__title--spaced">{{ labels.deliveryAddress }}</h2>
                <div class="bh-address-box">
                    <p>{{ order.shipping_address }}</p>
                </div>
            </div>

            <div class="bh-card">
                <h2 class="bh-card__title">{{ labels.orderDetails }}</h2>
                <div class="bh-kv-list">
                    <div class="bh-kv-row">
                        <span class="bh-kv-row__k">{{ labels.orderCode }}</span>
                        <strong class="bh-kv-row__v">{{ order.code }}</strong>
                    </div>
                    <div class="bh-kv-row">
                        <span class="bh-kv-row__k">{{ labels.placedOn }}</span>
                        <span class="bh-kv-row__v">{{ order.date }}</span>
                    </div>
                    <div class="bh-kv-row">
                        <span class="bh-kv-row__k">{{ labels.paymentMethod }}</span>
                        <span class="bh-kv-row__v">{{ order.payment_type }}</span>
                    </div>
                    <div class="bh-kv-row">
                        <span class="bh-kv-row__k">{{ labels.paymentStatus }}</span>
                        <span
                            class="bh-badge"
                            :class="order.payment_status === 'paid' ? 'bh-badge--success' : 'bh-badge--warning'"
                        >
                            {{ order.payment_status }}
                        </span>
                    </div>
                    <div v-if="order.collection_state" class="bh-kv-row">
                        <span class="bh-kv-row__k">{{ labels.collectionState }}</span>
                        <span class="bh-kv-row__v">{{ order.collection_state }}</span>
                    </div>
                    <div class="bh-kv-row bh-kv-row--total">
                        <span class="bh-kv-row__k">{{ labels.totalAmount }}</span>
                        <strong class="bh-kv-row__v bh-price">{{ order.grand_total }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Parcel Items -->
        <section class="bh-card" aria-labelledby="items-heading">
            <h2 id="items-heading" class="bh-card__title">{{ labels.itemsInOrder }}</h2>
            <div v-if="!order.items || order.items.length === 0" class="bh-empty-subtext">
                No individual item details specified.
            </div>
            <div v-else class="bh-items-table-wrapper">
                <table class="bh-items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>{{ labels.quantity }}</th>
                            <th>{{ labels.unitPrice }}</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in order.items" :key="item.id">
                            <td>
                                <strong>{{ item.product_name }}</strong>
                                <span v-if="item.variation" class="bh-variation-text">({{ item.variation }})</span>
                            </td>
                            <td>{{ item.quantity }}</td>
                            <td>{{ item.price }}</td>
                            <td>{{ item.subtotal }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

<style scoped>
.bh-order-show {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.bh-order-show__header {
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

.bh-order-show__title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 0.25rem 0;
}

.bh-order-show__subtitle {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
}

.bh-order-show__header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}

.bh-stage-tracker {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.25rem 2rem;
    display: flex;
    justify-content: space-between;
    position: relative;
}

.bh-stage-tracker::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 2.5rem;
    right: 2.5rem;
    height: 2px;
    background: #e2e8f0;
    transform: translateY(-50%);
    z-index: 1;
}

.bh-stage-step {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.375rem;
}

.bh-stage-step__dot {
    width: 2rem;
    height: 2rem;
    border-radius: 9999px;
    background: #e2e8f0;
    color: #64748b;
    font-size: 0.8125rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.bh-stage-step__label {
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
}

.bh-stage-step.is-complete .bh-stage-step__dot {
    background: #16a34a;
    color: #ffffff;
}

.bh-stage-step.is-complete .bh-stage-step__label {
    color: #16a34a;
}

.bh-order-show__grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1.5rem;
}

.bh-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
}

.bh-card__title {
    font-size: 1.125rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 1rem 0;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #f1f5f9;
}

.bh-card__title--spaced {
    margin-top: 1.5rem;
}

.bh-kv-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.bh-kv-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.875rem;
}

.bh-kv-row__k {
    color: #64748b;
}

.bh-kv-row__v {
    color: #0f172a;
}

.bh-kv-row--total {
    padding-top: 0.75rem;
    border-top: 1px solid #f1f5f9;
    font-size: 1rem;
}

.bh-price {
    font-size: 1.25rem;
    color: #059669;
}

.bh-link {
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
}

.bh-address-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    padding: 1rem;
    font-size: 0.875rem;
    color: #334155;
    line-height: 1.5;
}

.bh-badge {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 0.125rem 0.5rem;
    border-radius: 0.25rem;
}

.bh-badge--success {
    background: #dcfce7;
    color: #166534;
}

.bh-badge--warning {
    background: #fef3c7;
    color: #92400e;
}

.bh-items-table-wrapper {
    overflow-x: auto;
}

.bh-items-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.bh-items-table th {
    text-align: left;
    padding: 0.75rem;
    background: #f8fafc;
    color: #64748b;
    font-weight: 600;
    border-bottom: 1px solid #e2e8f0;
}

.bh-items-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
}

.bh-variation-text {
    font-size: 0.75rem;
    color: #94a3b8;
    margin-left: 0.375rem;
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

