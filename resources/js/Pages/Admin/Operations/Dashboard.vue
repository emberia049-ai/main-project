<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    metrics: { type: Object, required: true },
    results: { type: Array, default: () => [] },
    emptyLabel: { type: String, required: true },
    links: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
})

const page = usePage()
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
const groups = [
    ['Sellers', 'sellers'],
    ['Products', 'products'],
    ['Orders', 'orders'],
    ['Payments', 'payments'],
    ['Payouts', 'payouts'],
    ['Refunds', 'refunds'],
    ['Cash on delivery', 'cod'],
    ['Moderation', 'moderation'],
    ['Commission', 'commission'],
    ['Fulfillment', 'fulfillment'],
]
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-ops">
        <header class="bh-admin-ops__head">
            <h1>{{ pageTitle }}</h1>
            <p class="bh-admin-ops__lead">Read-only operational metrics with deep links to MVP admin screens.</p>
        </header>
        <p v-if="errorText" class="bh-admin-ops__alert" role="alert">{{ errorText }}</p>
        <nav class="bh-admin-ops__links" aria-label="Operational links">
            <a v-for="link in links" :key="link.href" class="bh-admin-ops__pill" :href="link.href">{{ link.label }}</a>
        </nav>
        <div class="bh-admin-ops__grid">
            <section v-for="[title, key] in groups" :key="key" class="bh-admin-ops__panel">
                <h2>{{ title }}</h2>
                <p v-for="line in metrics[key]" :key="line" class="bh-admin-ops__metric">{{ line }}</p>
            </section>
        </div>
        <section class="bh-admin-ops__panel bh-admin-ops__search">
            <form :action="routes.dashboard" method="GET">
                <h2>Report search</h2>
                <div class="bh-admin-ops__form-row">
                    <label>Search<input name="q" :value="filters.q"></label>
                    <label>Section
                        <select name="section">
                            <option value="" :selected="filters.section === ''">Recent orders</option>
                            <option value="sellers" :selected="filters.section === 'sellers'">Sellers</option>
                            <option value="products" :selected="filters.section === 'products'">Products</option>
                            <option value="orders" :selected="filters.section === 'orders'">Orders</option>
                            <option value="payments" :selected="filters.section === 'payments'">Payments</option>
                        </select>
                    </label>
                    <label>Status<input name="status" :value="filters.status"></label>
                    <button type="submit">Apply report filter</button>
                </div>
            </form>
        </section>
        <section class="bh-admin-ops__panel">
            <h2>Report results</h2>
            <p v-if="!results.length" class="bh-admin-ops__empty">{{ emptyLabel }}</p>
            <ul v-else class="bh-admin-ops__results">
                <li v-for="row in results" :key="row">{{ row }}</li>
            </ul>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-ops {
    padding: 1.5rem clamp(1rem, 4vw, 2.5rem);
    display: grid;
    gap: 1rem;
}
.bh-admin-ops__head h1 { margin: 0; font-size: 1.5rem; font-weight: 800; }
.bh-admin-ops__lead { margin: 0.35rem 0 0; color: #64748b; font-size: 0.9rem; }
.bh-admin-ops__alert {
    padding: 0.75rem 1rem;
    border-left: 4px solid #dc2626;
    background: #fef2f2;
    border-radius: 0.5rem;
}
.bh-admin-ops__links { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.bh-admin-ops__pill {
    display: inline-flex;
    align-items: center;
    padding: 0.45rem 0.75rem;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #fff;
    font-size: 0.85rem;
    font-weight: 600;
    color: #334155;
    text-decoration: none;
}
.bh-admin-ops__pill:hover { border-color: #b81768; color: #b81768; }
.bh-admin-ops__grid {
    display: grid;
    gap: 1rem;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
}
.bh-admin-ops__panel {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1rem 1.1rem;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
}
.bh-admin-ops__panel h2 { margin: 0 0 0.5rem; font-size: 1rem; font-weight: 700; }
.bh-admin-ops__metric { margin: 0.25rem 0; font-size: 0.9rem; color: #475569; }
.bh-admin-ops__form-row {
    display: grid;
    gap: 0.75rem;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    align-items: end;
}
.bh-admin-ops__form-row label { display: grid; gap: 0.25rem; font-size: 0.85rem; font-weight: 600; }
.bh-admin-ops__form-row input,
.bh-admin-ops__form-row select {
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    padding: 0.45rem 0.6rem;
}
.bh-admin-ops__form-row button {
    border: none;
    border-radius: 0.5rem;
    padding: 0.55rem 1rem;
    background: #b81768;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}
.bh-admin-ops__empty { color: #64748b; }
.bh-admin-ops__results { margin: 0; padding-left: 1.1rem; }
</style>
