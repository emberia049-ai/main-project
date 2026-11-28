<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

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
    <main>
        <h1>{{ pageTitle }}</h1>
        <p v-if="errorText" role="alert">{{ errorText }}</p>
        <nav aria-label="Operational links">
            <a v-for="link in links" :key="link.href" :href="link.href">{{ link.label }}</a>
        </nav>
        <section v-for="[title, key] in groups" :key="key">
            <h2>{{ title }}</h2>
            <p v-for="line in metrics[key]" :key="line">{{ line }}</p>
        </section>
        <form :action="routes.dashboard" method="GET">
            <h2>Report search</h2>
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
        </form>
        <h2>Report results</h2>
        <p v-if="!results.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in results" :key="row">{{ row }}</li>
        </ul>
    </main>
</template>
