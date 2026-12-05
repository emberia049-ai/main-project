<script setup>
import { Head, Link } from '@inertiajs/vue3'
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
        <header class="bh-admin-settings-hub__header">
            <h1>{{ pageTitle }}</h1>
            <Link v-if="routes.legacyHub" class="bh-btn bh-btn--secondary" :href="routes.legacyHub">Legacy admin index</Link>
        </header>
        <p class="bh-admin-settings-hub__lead">Configuration entry points for setup, payments, shipping, currency, tax, languages, mail, storage, social integrations, analytics, push notifications, and addons. Overview links keep secrets and edits on the legacy form linked from that page.</p>
        <nav class="bh-admin-settings-hub__card" aria-label="Setup links">
            <ul>
                <li v-for="link in links" :key="link.href">
                    <Link class="bh-admin-settings-hub__link" :href="link.href">{{ link.label }}</Link>
                </li>
            </ul>
        </nav>
    </main>
</template>

<style scoped>
.bh-admin-settings-hub { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-settings-hub__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-settings-hub__lead { margin: 0; color: #64748b; font-size: .95rem; }
.bh-admin-settings-hub__card ul { margin: 0; padding: 1rem 1.25rem; list-style: none; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; display: grid; gap: .5rem; }
.bh-admin-settings-hub__link { display: block; padding: .35rem 0; color: #0f172a; text-decoration: none; font-weight: 600; }
.bh-admin-settings-hub__link:hover { color: #2563eb; text-decoration: underline; }
</style>
