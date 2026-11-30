<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-pos" data-testid="admin-pos-manager">
        <h1>{{ pageTitle }}</h1>
        <p>The POS terminal UI is not bundled in this commerce MVP slice. Use the legacy POS addon package and cashier hardware workflows when the addon is installed.</p>
        <p>
            <a :href="routes.configuration">POS configuration</a>
            ·
            <a :href="routes.legacyHub">Legacy admin index</a>
        </p>
    </main>
</template>

<style scoped>
.bh-admin-pos { display: grid; gap: 1rem; padding: 0 0 1.5rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
</style>