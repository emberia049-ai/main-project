<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    emptyLabel: { type: String, required: true },
    routes: { type: Object, required: true },
})
const page = usePage()
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-refunds" data-testid="admin-refund-requests">
        <header><h1>{{ pageTitle }}</h1><p>Review customer refund requests, then approve, reject, or mark them processed.</p></header>
        <p v-if="errorText" class="bh-admin-refunds__note" role="alert">{{ errorText }}</p>
        <form :action="routes.index" method="GET">
            <label>Search<input name="q" :value="filters.q"></label>
            <label>Status
                <select name="status">
                    <option value="" :selected="filters.status === ''">Any</option>
                    <option value="pending" :selected="filters.status === 'pending'">Pending</option>
                    <option value="approved" :selected="filters.status === 'approved'">Approved</option>
                    <option value="rejected" :selected="filters.status === 'rejected'">Rejected</option>
                    <option value="processed" :selected="filters.status === 'processed'">Processed</option>
                </select>
            </label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter refunds</button>
        </form>
        <p v-if="!rows.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in rows" :key="row.id"><a :href="row.showUrl">{{ row.label }}</a></li>
        </ul>
    </main>
</template>

<style scoped>
.bh-admin-refunds { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-admin-refunds h1 { margin: 0 0 .25rem; color: #0f172a; }
.bh-admin-refunds form, .bh-admin-refunds ul, .bh-admin-refunds > p { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-admin-refunds form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-refunds label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-admin-refunds input, .bh-admin-refunds select { min-height: 42px; min-width: 180px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-admin-refunds ul { margin: 0; list-style: none; display: grid; gap: .5rem; }
.bh-admin-refunds a { color: #0f172a; font-weight: 700; }
.bh-admin-refunds__note { background: #fef2f2; color: #991b1b; }
</style>