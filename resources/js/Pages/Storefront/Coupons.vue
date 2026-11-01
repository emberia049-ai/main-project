<script setup>
import { Head } from '@inertiajs/vue3'
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    coupons: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
function copy(code) {
    if (navigator.clipboard) navigator.clipboard.writeText(code)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-coupons bh-bg-white">
        <div class="bh-container">
            <h1 class="bh-heading bh-my">{{ pageTitle }}</h1>
            <div class="bh-coupon-grid">
                <article v-for="c in coupons" :key="c.id" class="bh-coupon-card">
                    <strong>{{ c.discount }}</strong>
                    <span class="bh-coupon-code">{{ c.code }}</span>
                    <p class="bh-muted">{{ labels.minBuy }}: {{ c.minBuy }}<template v-if="c.maxDiscount"> · {{ labels.maxDiscount }}: {{ c.maxDiscount }}</template></p>
                    <p class="bh-muted">{{ labels.validUntil }}: {{ c.endDate }} · {{ labels.from }}: {{ c.sellerName }}</p>
                    <button class="bh-btn bh-btn--primary bh-btn--sm" type="button" @click="copy(c.code)">{{ labels.copyCode }}</button>
                </article>
            </div>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
