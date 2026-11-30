<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    links: { type: Array, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-settings-hub" data-testid="admin-settings-hub">
        <h1>{{ pageTitle }}</h1>
        <ul>
            <li v-for="link in links" :key="link.href"><a :href="link.href">{{ link.label }}</a></li>
        </ul>
    </main>
</template>

<style scoped>
.bh-admin-settings-hub { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-settings-hub ul { margin: 0; padding: 1rem 1.25rem; list-style: none; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; display: grid; gap: .5rem; }
</style>