<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    notice: { type: String, default: '' },
    order: { type: Object, required: true },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-fulfillment">
        <h1>{{ pageTitle }}</h1>
        <p v-if="notice" role="status">{{ notice }}</p>
        <p v-if="errorText" role="alert">{{ errorText }}</p>
        <p><a :href="routes.index">Order fulfillment</a></p>
        <h2>Customer</h2>
        <p>{{ order.customer }}</p>
        <p v-if="order.email">{{ order.email }}</p>
        <h2>Payment status</h2>
        <p>{{ order.paymentStatus }}</p>
        <h2>Payment intent</h2>
        <p>{{ order.paymentIntent }}</p>
        <p v-if="order.paymentMethod">{{ order.paymentMethod }}</p>
        <h2>Payment history</h2>
        <ul>
            <li v-for="entry in order.paymentHistory" :key="entry.label">{{ entry.label }}</li>
        </ul>
        <h2>Delivery status</h2>
        <p>{{ order.deliveryStatus }}</p>
        <h2>Courier assignment</h2>
        <p>{{ order.courier }}</p>
        <h2>Items</h2>
        <ul>
            <li v-for="item in order.items" :key="`${item.name}-${item.quantity}`">{{ item.name }} · quantity {{ item.quantity }} · {{ item.price }}</li>
        </ul>
        <form v-if="order.canConfirmPayment" :action="routes.paid" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Mark paid</button>
        </form>
        <form :action="routes.failed" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Mark payment failed</button>
        </form>
        <form :action="routes.paymentCancelled" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Mark payment cancelled</button>
        </form>
        <form :action="routes.delivered" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Mark delivered</button>
        </form>
        <form :action="routes.cancel" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Cancel order</button>
        </form>
    </main>
</template>

<style scoped>
.bh-admin-fulfillment {
    padding: 1.25rem 1.5rem;
    display: grid;
    gap: 0.75rem;
}
</style>
