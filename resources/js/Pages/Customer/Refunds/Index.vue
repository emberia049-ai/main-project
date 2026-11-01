<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    refunds: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-refunds" aria-labelledby="bh-refunds-title">
        <header class="bh-card bh-customer-refunds__heading"><h1 id="bh-refunds-title">{{ pageTitle }}</h1><p class="bh-muted">{{ labels.note }}</p></header>
        <div class="bh-card bh-customer-refunds__table-wrap">
            <table>
                <thead><tr><th scope="col">{{ labels.request }}</th><th scope="col">{{ labels.order }}</th><th scope="col">{{ labels.reason }}</th><th scope="col">{{ labels.reviewStatus }}</th><th scope="col">{{ labels.progress }}</th></tr></thead>
                <tbody>
                    <tr v-for="refund in refunds" :key="refund.id">
                        <td>#{{ refund.id }}</td><td>{{ refund.orderCode }}</td><td>{{ refund.reason }}</td>
                        <td><Link v-if="refund.rejectReasonUrl" :href="refund.rejectReasonUrl">{{ labels.viewRejection }}</Link><template v-else-if="refund.status === 1">{{ labels.approvedLegacy }}</template><template v-else>{{ labels.underReview }}</template></td>
                        <td>{{ refund.progressLabel }}</td>
                    </tr>
                    <tr v-if="!refunds.length"><td colspan="5">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
