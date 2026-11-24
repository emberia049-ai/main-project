<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, required: true },
    rows: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
    emptyLabel: { type: String, required: true },
    notice: { type: String, default: null },
    routes: { type: Object, required: true },
})
const page = usePage()
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
const csrf = computed(() => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-brand">
        <header>
            <h1>{{ pageTitle }}</h1>
            <p>Manage the products owned by this brand partner. New products stay pending until admin moderation.</p>
            <a :href="routes.inquiries">B2B inquiries</a>
        </header>
        <p v-if="notice" class="bh-brand__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-brand__note" role="alert">{{ errorText }}</p>
        <form :action="routes.index" method="GET">
            <label>Search products<input name="q" :value="filters.q"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Search brand products</button>
        </form>
        <form :action="routes.store" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <h2>Add brand product</h2>
            <label>Product name<input name="name" required></label>
            <label>Unit<input name="unit" required></label>
            <label>Description<textarea name="description"></textarea></label>
            <button class="bh-btn bh-btn--primary" type="submit">Create brand product</button>
        </form>
        <p v-if="!rows.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in rows" :key="row.id">
                <a :href="`${routes.attributes}/${row.id}/attributes`">{{ row.label }}</a>
                <p>{{ row.moderationLabel }}</p>
            </li>
        </ul>
    </main>
</template>

<style scoped>
.bh-brand { min-height: 100vh; display: grid; gap: 1rem; align-content: start; padding: 2rem; background: #f8fafc; color: #334155; }
.bh-brand h1, .bh-brand h2 { margin: 0 0 .35rem; color: #0f172a; }
.bh-brand form, .bh-brand ul, .bh-brand > p { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-brand form { display: grid; gap: .75rem; }
.bh-brand label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-brand input, .bh-brand textarea { min-height: 42px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-brand ul { margin: 0; list-style: none; display: grid; gap: .75rem; }
.bh-brand a { color: #6d28d9; font-weight: 700; }
.bh-brand__note { background: #fef2f2; color: #991b1b; }
.bh-brand__ok { background: #f0fdf4; color: #166534; }
</style>
