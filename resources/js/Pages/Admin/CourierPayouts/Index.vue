<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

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
    <main>
        <h1>{{ pageTitle }}</h1>
        <p v-if="errorText" role="alert">{{ errorText }}</p>
        <form :action="routes.index" method="GET">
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
            <button type="submit">Filter payouts</button>
        </form>
        <p v-if="!rows.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in rows" :key="row.id">
                <a :href="`${routes.index}/${row.id}`">{{ row.label }}</a>
            </li>
        </ul>
    </main>
</template>
