<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    carts: { type: Array, default: () => [] },
    carriers: { type: Array, default: () => [] },
    shippingInfo: { type: Object, default: null },
    shippingType: { type: String, default: '' },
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
                    <div class="bh-card bh-mb" v-if="shippingInfo">
                        <div class="bh-card-head">{{ labels.shippingAddress }}</div>
                        <div class="bh-card-body">
                            <strong>{{ shippingInfo.name }}</strong>
                            <p class="bh-muted">{{ shippingInfo.address }}, {{ shippingInfo.city }}, {{ shippingInfo.state }}, {{ shippingInfo.country }} {{ shippingInfo.postalCode }}</p>
                            <p class="bh-muted">{{ shippingInfo.phone }}</p>
                        </div>
                    </div>
                    <form :action="routes.storeDelivery" method="POST">
                        <input type="hidden" name="_token" :value="$page.props.csrf_token">
                        <div class="bh-card bh-mb" v-for="c in carts" :key="c.id">
                            <div class="bh-card-body bh-summary-row">
                                <span>{{ c.name }} × {{ c.quantity }}</span>
                                <span>{{ labels.homeDelivery }}</span>
                            </div>
                        </div>
                        <div v-if="shippingType === 'carrier_wise_shipping' && carriers.length" class="bh-card bh-mb">
                            <div class="bh-card-head">{{ labels.carrier }}</div>
                            <div class="bh-card-body">
                                <label v-for="carrier in carriers" :key="carrier.id" class="bh-checkbox bh-mb">
                                    <input type="radio" name="carrier_id" :value="carrier.id">
                                    <span>{{ carrier.name }} ({{ carrier.transitTime }})</span>
                                </label>
                            </div>
                        </div>
                        <button class="bh-btn bh-btn--primary" type="submit">{{ labels.proceed }}</button>
                    </form>
                </div>
                <div class="bh-col-lg-4">
                    <div class="bh-card">
                        <div class="bh-card-head">{{ labels.cart }} ({{ carts.length }})</div>
                        <div class="bh-card-body">
                            <div v-for="c in carts" :key="c.id" class="bh-summary-row">
                                <span>{{ c.name }} × {{ c.quantity }}</span>
                                <b>{{ c.price }}</b>
                            </div>
                            <Link :href="routes.cart" class="bh-btn bh-btn--ghost bh-btn--sm bh-mt">{{ labels.cart }}</Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
