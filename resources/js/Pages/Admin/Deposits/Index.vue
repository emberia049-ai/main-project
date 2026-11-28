<script setup>
import { Head } from '@inertiajs/vue3'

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
    <main class="bh-deposit-admin">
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
.bh-deposit-admin { min-height: 100vh; display: grid; gap: 1rem; padding: 2rem; background: #f8fafc; color: #334155; }
.bh-deposit-admin ul { margin: 0; padding: 1rem 1.25rem; list-style: none; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; display: grid; gap: .5rem; }
</style>