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
    <main class="bh-admin-legacy-orders" data-testid="admin-legacy-orders">
        <h1>{{ pageTitle }}</h1>
        <p class="bh-admin-legacy-orders__hint">Combined order browser. Fulfillment MVP: <a :href="routes.fulfillment">Order fulfillment</a>.</p>
        <form :action="routes.index" method="GET">
            <label>Order code<input name="search" type="search" :value="filters.search"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter</button>
        </form>
        <table v-if="orders.data?.length">
            <thead><tr><th>Order</th><th>Total</th></tr></thead>
            <tbody>
                <tr v-for="row in orders.data" :key="row.id">
                    <td>
                        <a v-if="row.showUrl" :href="row.showUrl">{{ row.code }}</a>
                        <span v-else>{{ row.code }}</span>
                    </td>
                    <td>{{ row.grandTotal }}</td>
                </tr>
            </tbody>
        </table>
        <p v-else>No orders found.</p>
        <p v-if="orders.last_page > 1">Page {{ orders.current_page }} of {{ orders.last_page }}</p>
    </main>
</template>

<style scoped>
.bh-admin-legacy-orders { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-orders form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-legacy-orders table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; overflow: hidden; }
.bh-admin-legacy-orders th, .bh-admin-legacy-orders td { padding: .65rem .85rem; border-bottom: 1px solid #e2e8f0; }
.bh-admin-legacy-orders__hint { margin: 0; color: #64748b; }
</style>
