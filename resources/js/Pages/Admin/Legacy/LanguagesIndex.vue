<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    languages: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-legacy-languages" data-testid="admin-legacy-languages">
        <header class="bh-admin-legacy-languages__header">
            <h1>{{ pageTitle }}</h1>
            <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Setup hub</Link>
        </header>
        <p class="bh-admin-legacy-languages__hint">
            Read-only language browser. Default language, import, RTL/status toggles, translations, and CRUD remain on the legacy manager.
        </p>
        <form :action="routes.index" method="GET">
            <label>Search<input name="search" type="search" :value="filters.search" placeholder="Name or code"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter</button>
            <a class="bh-btn bh-btn--secondary" :href="routes.legacy">Legacy language manager</a>
            <a class="bh-btn" :href="routes.create">Add language (legacy)</a>
        </form>
        <table v-if="languages.data?.length">
            <thead>
                <tr><th>Language</th><th>Code</th><th>App code</th><th>RTL</th><th>Active</th><th>Default</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <tr v-for="row in languages.data" :key="row.id">
                    <td>{{ row.name }}</td>
                    <td>{{ row.code }}</td>
                    <td>{{ row.appLangCode }}</td>
                    <td>{{ row.rtl ? 'Yes' : 'No' }}</td>
                    <td>{{ row.status ? 'Yes' : 'No' }}</td>
                    <td>{{ row.isDefault ? 'Yes' : 'No' }}</td>
                    <td>
                        <a :href="row.translationUrl">Translations</a>
                        ·
                        <a :href="row.editUrl">Edit</a>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-else>No languages found.</p>
        <p v-if="languages.last_page > 1">Page {{ languages.current_page }} of {{ languages.last_page }} ({{ languages.total }} total)</p>
    </main>
</template>

<style scoped>
.bh-admin-legacy-languages { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-languages__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-legacy-languages form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-legacy-languages table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; overflow: hidden; }
.bh-admin-legacy-languages th, .bh-admin-legacy-languages td { padding: .65rem .85rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
.bh-admin-legacy-languages__hint { margin: 0; color: #64748b; }
</style>