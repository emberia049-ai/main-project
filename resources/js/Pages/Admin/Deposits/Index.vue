<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    rows: { type: Array, default: () => [] },
    emptyLabel: { type: String, required: true },
    pagination: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-deposits" data-testid="admin-deposit-requests">
        <header>
            <h1>{{ pageTitle }}</h1>
            <p>Pending customer wallet deposit requests (read-only queue).</p>
        </header>
        <p v-if="!rows.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in rows" :key="row.id">{{ row.label }}</li>
        </ul>
        <p v-if="pagination.last > 1">Page {{ pagination.current }} of {{ pagination.last }}</p>
    </main>
</template>

<style scoped>
.bh-admin-deposits { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-admin-deposits h1 { margin: 0 0 .25rem; color: #0f172a; }
.bh-admin-deposits ul { margin: 0; padding: 1rem 1.25rem; list-style: none; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; display: grid; gap: .5rem; }
</style>