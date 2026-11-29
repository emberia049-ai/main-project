<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    reports: { type: Array, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-legacy-reports" data-testid="admin-legacy-reports">
        <h1>{{ pageTitle }}</h1>
        <ul>
            <li v-for="report in reports" :key="report.href"><a :href="report.href">{{ report.label }}</a></li>
        </ul>
    </main>
</template>

<style scoped>
.bh-admin-legacy-reports { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-reports ul { margin: 0; padding: 1rem 1.25rem; list-style: none; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; display: grid; gap: .5rem; }
</style>