<script setup>
import { Head } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({ pageTitle: { type: String, required: true }, coupons: { type: Array, default: () => [] }, routes: { type: Object, required: true }, labels: { type: Object, required: true } })

function deleteCoupon(coupon) {
    if (window.confirm(`${props.labels.deleteConfirm}\n\n${coupon.code}`)) window.location.assign(coupon.deleteUrl)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-coupons" aria-labelledby="bh-seller-coupons-title">
        <header class="bh-seller-coupons__heading"><div><p class="bh-kicker">SELLER WORKSPACE / PROMOTIONS</p><h1 id="bh-seller-coupons-title">{{ pageTitle }}</h1><p>Review and maintain the coupon offers available from your seller account.</p></div><a class="bh-btn bh-btn--primary" :href="routes.create">{{ labels.add }}</a></header>
        <div class="bh-seller-coupons__table-wrap"><table><caption class="bh-visually-hidden">{{ labels.all }}</caption><thead><tr><th scope="col">#</th><th scope="col">{{ labels.code }}</th><th scope="col">{{ labels.type }}</th><th scope="col">{{ labels.start }}</th><th scope="col">{{ labels.end }}</th><th scope="col">{{ labels.options }}</th></tr></thead>
            <tbody><tr v-for="(coupon,index) in coupons" :key="coupon.id"><td>{{ index + 1 }}</td><td><code class="bh-seller-coupons__code">{{ coupon.code }}</code></td><td><span class="bh-seller-coupons__type">{{ coupon.type }}</span></td><td>{{ coupon.startDate }}</td><td>{{ coupon.endDate }}</td><td class="bh-seller-coupons__actions"><a class="bh-btn bh-btn--secondary" :href="coupon.editUrl">{{ labels.edit }}</a><button class="bh-btn bh-btn--danger" type="button" @click="deleteCoupon(coupon)">{{ labels.delete }}</button></td></tr><tr v-if="!coupons.length"><td colspan="6" class="bh-seller-coupons__empty">{{ labels.empty }}</td></tr></tbody>
        </table></div>
    </section>
</template>
