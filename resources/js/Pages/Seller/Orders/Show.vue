<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    order: { type: Object, required: true },
    deliveryBoys: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const deliveryError = ref('')

function advanceDelivery() {
    if (!props.routes.updateDeliveryStatus || !props.order.nextDeliveryStatus) return
    router.post(props.routes.updateDeliveryStatus, {
        order_id: props.order.id,
        status: props.order.nextDeliveryStatus,
    }, { preserveScroll: true })
}

async function markDelivered() {
    deliveryError.value = ''
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const response = await fetch(props.routes.updateDeliveryStatus, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
        body: new URLSearchParams({ order_id: String(props.order.id), status: 'delivered', _token: token }),
    })
    if (!response.ok) {
        const data = await response.json().catch(() => ({}))
        deliveryError.value = data.message || 'This delivery status change is not allowed.'
        return
    }
    window.location.reload()
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-order-show" aria-labelledby="bh-seller-order-title">
        <header class="bh-seller-order-show__heading bh-card">
            <div><p class="bh-kicker">SELLER WORKSPACE / SALES</p><h1 id="bh-seller-order-title">{{ pageTitle }}</h1><small>{{ order.createdAt }}</small></div>
            <div class="bh-actions"><Link class="bh-btn bh-btn--secondary" :href="routes.orders">{{ labels.backToOrders }}</Link><a class="bh-btn bh-btn--warning" :href="routes.invoiceDownload">⬇</a></div>
        </header>

        <div class="bh-grid bh-grid--3">
            <article class="bh-card"><h2>{{ labels.customer }}</h2><p>{{ order.customer }}</p><p v-if="order.email">{{ labels.email }}: {{ order.email }}</p><p v-if="order.phone">{{ labels.phone }}: {{ order.phone }}</p></article>
            <article class="bh-card"><h2>{{ labels.shippingAddress }}</h2><p>{{ order.shippingAddress }}</p><h2>{{ labels.billingAddress }}</h2><p>{{ order.billingAddress }}</p></article>
            <article class="bh-card"><h2>{{ labels.paymentStatus }}</h2><p><span class="bh-badge" :class="order.paymentStatus === 'paid' ? 'bh-badge--success' : 'bh-badge--danger'">{{ order.paymentStatus === 'paid' ? labels.paid : labels.unpaid }}</span></p><h2>{{ labels.deliveryStatus }}</h2><p><span class="bh-badge bh-badge--warning">{{ labels[order.deliveryStatus] || order.deliveryStatus }}</span></p><p v-if="order.nextDeliveryStatus"><button type="button" class="bh-btn bh-btn--primary" @click="advanceDelivery">{{ labels.advanceDelivery }}: {{ labels[order.nextDeliveryStatus] || order.nextDeliveryStatus }}</button></p><p v-if="order.deliveryStatus === 'confirmed' || order.deliveryStatus === 'pending'"><button type="button" class="bh-btn bh-btn--primary" @click="markDelivered">{{ labels.markDelivered || 'Mark delivered' }}</button></p><p v-if="deliveryError" role="alert">{{ deliveryError }}</p><p>{{ order.paymentMethod }}</p></article>
        </div>

        <div class="bh-grid bh-grid--2">
            <section class="bh-card" :aria-label="labels.orderSummary"><h2>{{ labels.orderSummary }}</h2>
                <dl class="bh-summary"><div><dt>{{ labels.subtotal }}</dt><dd>{{ order.subtotal }}</dd></div><div><dt>{{ labels.tax }}</dt><dd>{{ order.tax }}</dd></div><div><dt>{{ labels.shipping }}</dt><dd>{{ order.shippingCost }}</dd></div><div><dt>{{ labels.discount }}</dt><dd>- {{ order.discount }}</dd></div><div><dt><strong>{{ labels.grandTotal }}</strong></dt><dd><strong>{{ order.grandTotal }}</strong></dd></div></dl>
            </section>
            <section class="bh-card" :aria-label="labels.orderItems"><h2>{{ labels.orderItems }}</h2>
                <table>
                    <thead><tr><th scope="col">{{ labels.product }}</th><th scope="col">{{ labels.quantity }}</th><th scope="col">{{ labels.price }}</th><th scope="col">{{ labels.total }}</th><th scope="col">{{ labels.itemDeliveryStatus }}</th><th scope="col">{{ labels.itemPaymentStatus }}</th></tr></thead>
                    <tbody>
                        <tr v-for="item in order.items" :key="item.id">
                            <td><div class="bh-product-cell"><img v-if="item.productImage" :src="item.productImage" :alt="item.productName" class="bh-thumb"><div><p>{{ item.productName }}</p><small v-if="item.variation">{{ labels.variation }}: {{ item.variation }}</small></div></div></td>
                            <td>{{ item.quantity }}</td><td>{{ item.price }}</td><td>{{ item.total }}</td>
                            <td><span class="bh-badge bh-badge--warning">{{ labels[item.deliveryStatus] || item.deliveryStatus }}</span></td>
                            <td><span class="bh-badge" :class="item.paymentStatus === 'paid' ? 'bh-badge--success' : 'bh-badge--danger'">{{ item.paymentStatus === 'paid' ? labels.paid : labels.unpaid }}</span></td>
                        </tr>
                        <tr v-if="!order.items?.length"><td colspan="6">{{ labels.emptyItems }}</td></tr>
                    </tbody>
                </table>
            </section>
        </div>
    </section>
</template>
