<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    orders: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-fulfillment" data-testid="admin-order-fulfillment">
        <h1>{{ pageTitle }}</h1>
        <form :action="routes.index" method="GET">
            <label>Search<input name="search" type="search" :value="filters.search"></label>
            <label>Payment status
                <select name="payment_status">
                    <option value="">Any</option>
                    <option value="unpaid" :selected="filters.paymentStatus === 'unpaid'">Unpaid</option>
                    <option value="paid" :selected="filters.paymentStatus === 'paid'">Paid</option>
                </select>
            </label>
            <label>Delivery status
                <select name="delivery_status">
                    <option value="">Any</option>
                    <option value="pending" :selected="filters.deliveryStatus === 'pending'">Pending</option>
                    <option value="confirmed" :selected="filters.deliveryStatus === 'confirmed'">Confirmed</option>
                    <option value="on_the_way" :selected="filters.deliveryStatus === 'on_the_way'">On the way</option>
                    <option value="delivered" :selected="filters.deliveryStatus === 'delivered'">Delivered</option>
                    <option value="cancelled" :selected="filters.deliveryStatus === 'cancelled'">Cancelled</option>
                </select>
            </label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter orders</button>
        </form>
        <p v-if="!orders.data?.length">No orders found.</p>
        <table v-else>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Payment</th>
                    <th>Delivery</th>
                    <th>Courier</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="order in orders.data" :key="order.id">
                    <td><a :href="order.showUrl">{{ order.code }}</a></td>
                    <td>{{ order.customer }}</td>
                    <td>{{ order.paymentStatus }}</td>
                    <td>{{ order.deliveryStatus }}</td>
                    <td>{{ order.courier }}</td>
                </tr>
            </tbody>
        </table>
    </main>
</template>

<style scoped>
.bh-admin-fulfillment {
    padding: 1.25rem 1.5rem;
    display: grid;
    gap: 1rem;
}
.bh-admin-fulfillment form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    align-items: end;
}
.bh-admin-fulfillment table {
    width: 100%;
    border-collapse: collapse;
}
.bh-admin-fulfillment th,
.bh-admin-fulfillment td {
    text-align: left;
    padding: 0.5rem 0.65rem;
    border-bottom: 1px solid #e2e8f0;
}
</style>
