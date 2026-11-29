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
    <main class="bh-admin-legacy-products" data-testid="admin-legacy-products">
        <h1>{{ pageTitle }}</h1>
        <p class="bh-admin-legacy-products__hint">Read-only catalog browser; create/edit remain legacy Blade.</p>
        <form :action="routes.index" method="GET">
            <label>Search<input name="search" type="search" :value="filters.search"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter</button>
            <a class="bh-btn" :href="routes.create">Add product (legacy)</a>
        </form>
        <table v-if="products.data?.length">
            <thead><tr><th>Product</th><th>Published</th><th>Approved</th></tr></thead>
            <tbody>
                <tr v-for="row in products.data" :key="row.id">
                    <td><a :href="row.editUrl">{{ row.name }}</a></td>
                    <td>{{ row.published ? 'Yes' : 'No' }}</td>
                    <td>{{ row.approved ? 'Yes' : 'No' }}</td>
                </tr>
            </tbody>
        </table>
        <p v-else>No products found.</p>
        <p v-if="products.last_page > 1">Page {{ products.current_page }} of {{ products.last_page }} ({{ products.total }} total)</p>
    </main>
</template>

<style scoped>
.bh-admin-legacy-products { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-products form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-legacy-products table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; overflow: hidden; }
.bh-admin-legacy-products th, .bh-admin-legacy-products td { padding: .65rem .85rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
.bh-admin-legacy-products__hint { margin: 0; color: #64748b; }
</style>