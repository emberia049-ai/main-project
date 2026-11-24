<script setup>
import { Head } from '@inertiajs/vue3'

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    orders: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main>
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
            <button type="submit">Filter orders</button>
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
