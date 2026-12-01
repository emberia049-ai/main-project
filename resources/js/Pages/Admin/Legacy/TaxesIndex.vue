<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    taxes: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-legacy-taxes" data-testid="admin-legacy-taxes">
        <header class="bh-admin-legacy-taxes__header">
            <h1>{{ pageTitle }}</h1>
            <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Setup hub</Link>
        </header>
        <p class="bh-admin-legacy-taxes__hint">Read-only tax list. Create, edit, status toggles, and delete remain on the legacy manager.</p>
        <a class="bh-btn bh-btn--secondary" :href="routes.legacy">Open legacy VAT &amp; tax manager</a>
        <table v-if="taxes.length">
            <thead>
                <tr><th>Tax</th><th>Active</th><th>Edit</th></tr>
            </thead>
            <tbody>
                <tr v-for="row in taxes" :key="row.id">
                    <td>{{ row.name }}</td>
                    <td>{{ row.active ? 'Yes' : 'No' }}</td>
                    <td><a :href="row.editUrl">Legacy edit</a></td>
                </tr>
            </tbody>
        </table>
        <p v-else>No tax rules configured.</p>
    </main>
</template>

<style scoped>
.bh-admin-legacy-taxes { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-taxes__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-legacy-taxes table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; overflow: hidden; }
.bh-admin-legacy-taxes th, .bh-admin-legacy-taxes td { padding: .65rem .85rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
.bh-admin-legacy-taxes__hint { margin: 0; color: #64748b; }
</style>