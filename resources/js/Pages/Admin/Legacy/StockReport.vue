<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    products: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-legacy-reports" data-testid="admin-legacy-stock-report">
        <p><a :href="routes.hub">Reports</a></p>
        <h1>{{ pageTitle }}</h1>
        <form :action="routes.index" method="GET">
            <label>Category ID<input name="category_id" type="number" min="0" :value="filters.categoryId"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter</button>
        </form>
        <table v-if="products.data?.length">
            <thead><tr><th>Product</th><th>Stock qty</th></tr></thead>
            <tbody>
                <tr v-for="row in products.data" :key="row.id">
                    <td>{{ row.name }}</td>
                    <td>{{ row.stock }}</td>
                </tr>
            </tbody>
        </table>
        <p v-else>No products in this slice.</p>
    </main>
</template>

<style scoped>
.bh-admin-legacy-reports { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-reports table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; overflow: hidden; }
.bh-admin-legacy-reports th, .bh-admin-legacy-reports td { padding: .65rem .85rem; border-bottom: 1px solid #e2e8f0; }
</style>