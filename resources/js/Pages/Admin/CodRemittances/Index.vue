<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    pending: { type: Array, default: () => [] },
    notice: { type: String, default: '' },
    emptyLabel: { type: String, required: true },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-cod-remittances" data-testid="admin-cod-remittances">
        <header>
            <h1>{{ pageTitle }}</h1>
            <p>Record courier cash received and review the remittance ledger.</p>
        </header>
        <p v-if="notice" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-admin-cod-remittances__note" role="alert">{{ errorText }}</p>
        <form :action="routes.index" method="GET">
            <label>Search courier, order, or reference<input name="q" :value="filters.q"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Filter remittances</button>
        </form>
        <section v-if="pending.length" aria-labelledby="pending-remittances">
            <h2 id="pending-remittances">Awaiting remittance</h2>
            <ul>
                <li v-for="collection in pending" :key="collection.id">
                    <form :action="collection.confirmUrl" method="POST">
                        <input type="hidden" name="_token" :value="csrf">
                        <span>{{ collection.label }}</span>
                        <button class="bh-btn bh-btn--primary" type="submit">Confirm remittance</button>
                    </form>
                </li>
            </ul>
        </section>
        <h2>Remittance ledger</h2>
        <p v-if="!rows.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in rows" :key="row.id">{{ row.label }}</li>
        </ul>
    </main>
</template>

<style scoped>
.bh-admin-cod-remittances { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-admin-cod-remittances h1 { margin: 0 0 .25rem; color: #0f172a; }
.bh-admin-cod-remittances form, .bh-admin-cod-remittances ul, .bh-admin-cod-remittances > p { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-admin-cod-remittances form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-cod-remittances label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-admin-cod-remittances input { min-height: 42px; min-width: 220px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-admin-cod-remittances ul { margin: 0; list-style: none; display: grid; gap: .5rem; }
.bh-admin-cod-remittances__note { background: #fef2f2; color: #991b1b; }
</style>
