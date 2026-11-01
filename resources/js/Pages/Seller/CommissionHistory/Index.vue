<script setup>
import { Head } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true }, dateRange: { type: String, default: '' },
    transactions: { type: Array, default: () => [] }, pagination: { type: Object, default: () => ({ currentPage: 1, lastPage: 1, links: [] }) },
    routes: { type: Object, required: true }, labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-commission-history" aria-labelledby="bh-commission-history-title">
        <header class="bh-commission-history__heading"><div><p class="bh-kicker">SELLER WORKSPACE / SETTLEMENTS</p><h1 id="bh-commission-history-title">{{ pageTitle }}</h1><p>Review the commission entries currently available for your seller account.</p></div></header>
        <form :action="routes.index" method="GET" class="bh-commission-history__filters">
            <label for="commission-date-range"><span>{{ labels.dateRange }}</span><input id="commission-date-range" type="text" name="date_range" :value="dateRange" autocomplete="off" placeholder="YYYY-MM-DD / YYYY-MM-DD"></label>
            <button class="bh-btn bh-btn--primary" type="submit">{{ labels.filter }}</button>
        </form>
        <div class="bh-commission-history__table-wrap"><table>
            <caption class="bh-visually-hidden">{{ pageTitle }}</caption>
            <thead><tr><th scope="col">{{ labels.number }}</th><th scope="col">{{ labels.orderCode }}</th><th scope="col">{{ labels.adminCommission }}</th><th scope="col">{{ labels.earning }}</th><th scope="col">{{ labels.createdAt }}</th></tr></thead>
            <tbody><tr v-for="transaction in transactions" :key="transaction.id"><td>{{ transaction.number }}</td><td>{{ transaction.orderCodeCell }}</td><td class="bh-commission-history__money">{{ transaction.commission }}</td><td class="bh-commission-history__money">{{ transaction.earning }}</td><td><span class="bh-commission-history__status" :class="`is-${transaction.status}`">{{ transaction.createdAtCell }}</span></td></tr><tr v-if="!transactions.length"><td colspan="5" class="bh-commission-history__empty">{{ labels.empty }}</td></tr></tbody>
        </table></div>
        <nav v-if="pagination.lastPage > 1" class="bh-commission-history__pagination" :aria-label="labels.pagination"><template v-for="(link,index) in pagination.links" :key="`${link.label}-${index}`"><a v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined" :class="{ 'is-active': link.active }">{{ link.label }}</a><span v-else aria-disabled="true">{{ link.label }}</span></template></nav>
    </section>
</template>
