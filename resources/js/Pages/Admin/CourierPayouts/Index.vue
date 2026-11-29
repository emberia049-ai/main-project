<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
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
    <main class="bh-payout-admin bh-admin-payouts" data-testid="admin-courier-payouts">
        <header class="bh-payout-admin__header">
            <div>
                <h1>{{ pageTitle }}</h1>
                <p>Review courier payout requests, then approve, reject, or mark them paid.</p>
            </div>
        </header>
        <p v-if="errorText" class="bh-payout-admin__note bh-payout-admin__note--bad" role="alert">{{ errorText }}</p>
        <form class="bh-payout-admin__filters" :action="routes.index" method="GET">
            <label>Search<input name="q" :value="filters.q"></label>
            <label>Status
                <select name="status">
                    <option value="" :selected="filters.status === ''">Any</option>
                    <option value="pending" :selected="filters.status === 'pending'">Pending</option>
                    <option value="approved" :selected="filters.status === 'approved'">Approved</option>
                    <option value="rejected" :selected="filters.status === 'rejected'">Rejected</option>
                    <option value="paid" :selected="filters.status === 'paid'">Paid</option>
                </select>
            </label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter payouts</button>
        </form>
        <p v-if="!rows.length" class="bh-payout-admin__empty">{{ emptyLabel }}</p>
        <ul v-else class="bh-payout-admin__list">
            <li v-for="row in rows" :key="row.id">
                <a :href="`${routes.index}/${row.id}`">{{ row.label }}</a>
            </li>
        </ul>
    </main>
</template>

<style scoped>
.bh-admin-payouts {
    padding: 1.25rem 1.5rem;
}
.bh-payout-admin {
    box-sizing: border-box;
    color: #0f172a;
    font-family: Inter, "Plus Jakarta Sans", system-ui, sans-serif;
    display: flex; flex-direction: column; gap: 1rem;
}
.bh-payout-admin__header, .bh-payout-admin__filters, .bh-payout-admin__empty, .bh-payout-admin__list {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.25rem 1.5rem;
}
.bh-payout-admin h1 { margin: 0 0 0.25rem; font-size: 1.75rem; letter-spacing: -0.02em; }
.bh-payout-admin p { margin: 0; color: #64748b; }
.bh-payout-admin__filters { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: end; }
.bh-payout-admin label { display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.8125rem; font-weight: 700; color: #334155; }
.bh-payout-admin input, .bh-payout-admin select {
    min-width: 14rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; padding: 0.55rem 0.7rem;
    font: inherit; color: #0f172a; background: #fff;
}
.bh-payout-admin__list { list-style: none; margin: 0; display: flex; flex-direction: column; gap: 0.5rem; }
.bh-payout-admin__list a {
    display: block; text-decoration: none; color: #0f172a; background: #f8fafc;
    border-radius: 0.5rem; padding: 0.8rem 0.9rem; font-weight: 650;
}
.bh-payout-admin__list a:hover { background: #f1f5f9; }
.bh-payout-admin__note { border-radius: 0.75rem; padding: 0.75rem 1rem; }
.bh-payout-admin__note--bad { background: #fef2f2; color: #991b1b; }
</style>
