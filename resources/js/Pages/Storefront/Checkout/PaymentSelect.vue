<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    carts: { type: Array, default: () => [] },
    shippingInfo: { type: Object, default: null },
    summary: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    walletBalance: { type: String, default: '' },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-checkout bh-my">
        <div class="bh-container">
            <h1 class="bh-heading bh-mb">{{ pageTitle }}</h1>
            <div class="bh-row">
                <div class="bh-col-lg-8">
                    <div class="bh-card bh-mb">
                        <div class="bh-card-head">{{ labels.selectPayment }}</div>
                        <div class="bh-card-body">
                            <form :action="routes.payment" method="POST">
                                <input type="hidden" name="_token" :value="$page.props.csrf_token">
                                <div class="bh-mb" id="payment-actions">
                                    <label v-for="method in paymentMethods" :key="method.value" class="bh-check">
                                        <input type="radio" name="payment_method" :value="method.value" :checked="method.default">
                                        {{ method.label }}
                                        <span v-if="method.value === 'wallet' && walletBalance"> ({{ walletBalance }})</span>
                                    </label>
                                </div>
                                <button class="bh-btn bh-btn--primary" type="submit">{{ labels.payNow }}</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="bh-col-lg-4">
                    <div class="bh-card bh-mb" v-if="shippingInfo">
                        <div class="bh-card-head">{{ labels.shippingAddress }}</div>
                        <div class="bh-card-body">
                            <strong>{{ shippingInfo.name }}</strong>
                            <p class="bh-muted">{{ shippingInfo.address }}, {{ shippingInfo.city }}, {{ shippingInfo.country }}</p>
                        </div>
                    </div>
                    <div class="bh-card">
                        <div class="bh-card-head">{{ labels.orderSummary }}</div>
                        <div class="bh-card-body">
                            <div v-for="c in carts" :key="c.id" class="bh-summary-row">
                                <span>{{ c.name }} × {{ c.quantity }}</span>
                                <b>{{ c.price }}</b>
                            </div>
                            <table class="bh-table bh-mt">
                                <tbody>
                                    <tr><td>{{ labels.subtotal }}</td><td class="bh-text-right">{{ summary.subtotal }}</td></tr>
                                    <tr><td>{{ labels.tax }}</td><td class="bh-text-right">{{ summary.tax }}</td></tr>
                                    <tr><td>{{ labels.shipping }}</td><td class="bh-text-right">{{ summary.shipping }}</td></tr>
                                    <tr v-if="summary.couponDiscount"><td>{{ labels.couponDiscount }}</td><td class="bh-text-right">-{{ summary.couponDiscount }}</td></tr>
                                    <tr class="bh-total"><td>{{ labels.total }}</td><td class="bh-text-right">{{ summary.total }}</td></tr>
                                </tbody>
                            </table>
                            <Link :href="routes.cart" class="bh-btn bh-btn--ghost bh-btn--sm bh-mt">{{ labels.cart }}</Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
