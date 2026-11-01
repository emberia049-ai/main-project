<script setup>
import { Head } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true },
    payments: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-payments" aria-labelledby="bh-seller-payments-title">
        <header class="bh-seller-payments__heading"><div><p class="bh-kicker">SELLER WORKSPACE / FINANCE</p><h1 id="bh-seller-payments-title">{{ pageTitle }}</h1></div></header>
        <div class="bh-card bh-seller-payments__table-wrap">
            <table>
                <caption class="bh-visually-hidden">{{ pageTitle }}</caption>
                <thead><tr><th scope="col">#</th><th scope="col">{{ labels.date }}</th><th scope="col">{{ labels.amount }}</th><th scope="col">{{ labels.transactionType }}</th><th scope="col">{{ labels.source }}</th><th scope="col">{{ labels.paymentMethod }}</th></tr></thead>
                <tbody>
                    <tr v-for="(payment, index) in payments" :key="index">
                        <td>{{ index + 1 }}</td><td>{{ payment.date }}</td><td>{{ payment.amount }}</td>
                        <td><span class="bh-badge bh-badge--primary">{{ payment.type }}</span></td>
                        <td><span class="bh-badge bh-badge--primary">{{ payment.source }}</span></td>
                        <td>{{ payment.paymentMethod }}<template v-if="payment.txnCode"> ({{ labels.trxId }}: {{ payment.txnCode }})</template></td>
                    </tr>
                    <tr v-if="!payments.length"><td colspan="6">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'" :aria-disabled="!link.url">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
