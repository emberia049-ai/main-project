<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    orders: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
    variant: { type: String, default: 'history' },
    refundHistoryUrl: { type: String, default: '' },
    refundHistoryLabel: { type: String, default: '' },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-orders" aria-labelledby="bh-orders-title">
        <header class="bh-card"><h1 id="bh-orders-title" class="bh-heading">{{ pageTitle }}</h1><p v-if="refundHistoryUrl"><a :href="refundHistoryUrl">{{ refundHistoryLabel }}</a></p></header>
        <div class="bh-card bh-table-wrap">
            <table>
                <thead><tr>
                    <th>{{ labels.code }}</th>
                    <th>{{ labels.date }}</th>
                    <th>{{ labels.orderType }}</th>
                    <th>{{ labels.amount }}</th>
                    <th>{{ labels.deliveryStatus }}</th>
                    <th>{{ labels.paymentStatus }}</th>
                    <th class="bh-text-right">{{ labels.options }}</th>
                </tr></thead>
                <tbody>
                    <tr v-for="row in orders" :key="row.id">
                        <td><Link :href="row.detailsUrl">{{ row.code }}</Link></td>
                        <td class="bh-muted">{{ row.date }}</td>
                        <td><span class="bh-badge bh-badge--info">{{ row.orderType }}</span></td>
                        <td class="bh-strong">{{ row.grandTotal }}</td>
                        <td><span class="bh-badge bh-badge--warning">{{ row.status }}</span></td>
                        <td>
                            <span class="bh-badge" :class="row.paymentStatus === 'paid' ? 'bh-badge--success' : 'bh-badge--danger'">{{ row.paymentStatus === 'paid' ? labels.paid : labels.unpaid }}</span>
                            <span v-if="!row.paymentStatusViewed" style="color:green"><strong>*</strong></span>
                        </td>
                        <td class="bh-text-right">
                            <div class="bh-row-actions">
                                <Link :href="row.detailsUrl" class="bh-icon-btn" :title="labels.orderDetails">&#128065;</Link>
                                <a :href="row.receiptUrl" class="bh-icon-btn" :title="labels.downloadInvoice">&#128424;</a>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
