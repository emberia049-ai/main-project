<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, required: true },
    view: { type: String, required: true },
    rows: { type: Array, default: () => [] },
    inquiry: { type: Object, default: null },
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
            <a :href="routes.products">Brand products</a>
            <h1>{{ pageTitle }}</h1>
        </header>
        <p v-if="notice" class="bh-brand__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-brand__note" role="alert">{{ errorText }}</p>
        <template v-if="view === 'list'">
            <form :action="routes.index" method="GET">
                <label>Search inquiries<input name="q" :value="filters.q"></label>
                <button class="bh-btn bh-btn--primary" type="submit">Search B2B inquiries</button>
            </form>
            <p v-if="!rows.length">{{ emptyLabel }}</p>
            <ul v-else>
                <li v-for="row in rows" :key="row.id"><a :href="`${routes.index}/${row.id}`">{{ row.label }}</a></li>
            </ul>
        </template>
        <article v-else>
            <p>{{ inquiry.label }}</p>
            <p>{{ inquiry.detailLabel }}</p>
            <p>{{ inquiry.responseLabel }}</p>
            <form v-if="inquiry.state === 'open'" :action="routes.reply" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <label>Response<textarea name="reply" required></textarea></label>
                <button class="bh-btn bh-btn--primary" type="submit">Send inquiry response</button>
            </form>
        </article>
    </main>
</template>

<style scoped>
.bh-brand { min-height: 100vh; display: grid; gap: 1rem; align-content: start; padding: 2rem; background: #f8fafc; color: #334155; }
.bh-brand h1 { margin: .35rem 0; color: #0f172a; }
.bh-brand form, .bh-brand ul, .bh-brand article, .bh-brand > p { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-brand form, .bh-brand article { display: grid; gap: .75rem; }
.bh-brand label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-brand input, .bh-brand textarea { min-height: 42px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-brand ul { margin: 0; list-style: none; display: grid; gap: .5rem; }
.bh-brand a { color: #6d28d9; font-weight: 700; }
.bh-brand__note { background: #fef2f2; color: #991b1b; }
.bh-brand__ok { background: #f0fdf4; color: #166534; }
</style>
