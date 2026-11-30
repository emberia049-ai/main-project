<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    view: { type: String, required: true },
    rows: { type: Array, default: () => [] },
    inquiry: { type: Object, default: null },
    filters: { type: Object, required: true },
    emptyLabel: { type: String, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-brand-admin" data-testid="admin-brand-inquiries">
        <header>
            <a :href="routes.activity">Brand partner activity</a>
            <h1>{{ pageTitle }}</h1>
        </header>
        <template v-if="view === 'list'">
            <form :action="routes.index" method="GET">
                <label>Search inquiries<input name="q" :value="filters.q"></label>
                <button class="bh-btn bh-btn--primary" type="submit">Search brand inquiries</button>
            </form>
            <p v-if="!rows.length">{{ emptyLabel }}</p>
            <ul v-else>
                <li v-for="row in rows" :key="row.id"><a :href="`${routes.index}/${row.id}`">{{ row.label }}</a></li>
            </ul>
        </template>
        <article v-else>
            <p>{{ inquiry.brandLabel }}</p>
            <p>{{ inquiry.label }}</p>
            <p>{{ inquiry.detailLabel }}</p>
            <p>{{ inquiry.responseLabel }}</p>
        </article>
    </main>
</template>

<style scoped>
.bh-brand-admin { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-brand-admin h1 { margin: .35rem 0; color: #0f172a; }
.bh-brand-admin form, .bh-brand-admin ul, .bh-brand-admin article, .bh-brand-admin > p { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-brand-admin form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-brand-admin label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-brand-admin input { min-height: 42px; min-width: 220px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-brand-admin ul { margin: 0; list-style: none; display: grid; gap: .5rem; }
.bh-brand-admin a { color: #6d28d9; font-weight: 700; }
</style>
