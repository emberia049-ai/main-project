<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    posActive: { type: Boolean, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-pos" data-testid="admin-pos-configuration">
        <h1>{{ pageTitle }}</h1>
        <p>POS system addon: <strong>{{ posActive ? 'Activated' : 'Not activated' }}</strong></p>
        <p v-if="!posActive">Install or activate the <code>pos_system</code> addon from the addon manager.</p>
        <p>
            <a :href="routes.addons">Open addon manager</a>
            ·
            <a v-if="posActive" :href="routes.manager">POS manager</a>
            ·
            <a :href="routes.legacyHub">Legacy admin index</a>
        </p>
    </main>
</template>

<style scoped>
.bh-admin-pos { display: grid; gap: 1rem; padding: 1rem 1.25rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; }
</style>