<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    currencies: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-legacy-currencies" data-testid="admin-legacy-currencies">
        <header class="bh-admin-legacy-currencies__header">
            <h1>{{ pageTitle }}</h1>
            <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Setup hub</Link>
        </header>
        <p class="bh-admin-legacy-currencies__hint">Read-only currency browser. Create, edit, and status toggles remain on the legacy screen.</p>
        <form :action="routes.index" method="GET">
            <label>Search<input name="search" type="search" :value="filters.search" placeholder="Name or code"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter</button>
            <a class="bh-btn bh-btn--secondary" :href="routes.legacy">Legacy currency manager</a>
            <a class="bh-btn" :href="routes.create">Add currency (legacy)</a>
        </form>
        <table v-if="currencies.data?.length">
            <thead>
                <tr><th>Currency</th><th>Code</th><th>Rate</th><th>Active</th><th>Default</th></tr>
            </thead>
            <tbody>
                <tr v-for="row in currencies.data" :key="row.id">
                    <td>{{ row.symbol }} {{ row.name }}</td>
                    <td>{{ row.code }}</td>
                    <td>{{ row.exchangeRate }}</td>
                    <td>{{ row.status ? 'Yes' : 'No' }}</td>
                    <td>{{ row.isSystemDefault ? 'Yes' : 'No' }}</td>
                </tr>
            </tbody>
        </table>
        <p v-else>No currencies found.</p>
        <p v-if="currencies.last_page > 1">Page {{ currencies.current_page }} of {{ currencies.last_page }} ({{ currencies.total }} total)</p>
    </main>
</template>

<style scoped>
.bh-admin-legacy-currencies { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-currencies__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-legacy-currencies form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-legacy-currencies table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; overflow: hidden; }
.bh-admin-legacy-currencies th, .bh-admin-legacy-currencies td { padding: .65rem .85rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
.bh-admin-legacy-currencies__hint { margin: 0; color: #64748b; }
</style>