<script setup>
import { Head } from '@inertiajs/vue3'
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    order: { type: Object, default: null },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-track-order">
        <div class="bh-container bh-text-center">
            <div class="bh-breadcrumb-row">
                <h1 class="bh-heading">{{ pageTitle }}</h1>
                <nav aria-label="breadcrumb"><a :href="'/'">{{ labels.home }}</a> / {{ pageTitle }}</nav>
            </div>
        </div>
        <div class="bh-container bh-text-left">
            <div class="bh-track-form-wrap">
                <form :action="routes.track" method="GET">
                    <div class="bh-card">
                        <div class="bh-card-head bh-text-center">{{ labels.checkStatus }}</div>
                        <div class="bh-card-body">
                            <input type="text" name="order_code" class="bh-input bh-mb" :placeholder="labels.orderCode" required>
                            <div class="bh-text-right"><button class="bh-btn bh-btn--primary" type="submit">{{ labels.track }}</button></div>
                        </div>
                    </div>
                </form>
            </div>

            <template v-if="order">
                <div class="bh-card bh-mt">
                    <div class="bh-card-head">{{ labels.orderSummary }}</div>
                    <div class="bh-card-body bh-grid-2">
                        <table><tbody>
                            <tr><td class="bh-k">{{ labels.orderCode }}:</td><td>{{ order.code }}</td></tr>
                            <tr><td class="bh-k">{{ labels.customer }}:</td><td>{{ order.customerName }}</td></tr>
                            <tr v-if="order.customerEmail"><td class="bh-k">{{ labels.email }}:</td><td>{{ order.customerEmail }}</td></tr>
                            <tr><td class="bh-k">{{ labels.shippingAddress }}:</td><td>{{ order.shippingAddress }}</td></tr>
                        </tbody></table>
                        <table><tbody>
                            <tr><td class="bh-k">{{ labels.orderDate }}:</td><td>{{ order.date }}</td></tr>
                            <tr><td class="bh-k">{{ labels.totalOrderAmount }}:</td><td>{{ order.totalAmount }}</td></tr>
                            <tr><td class="bh-k">{{ labels.shippingMethod }}:</td><td>{{ labels.flatShippingRate }}</td></tr>
                            <tr><td class="bh-k">{{ labels.paymentMethod }}:</td><td>{{ order.paymentType }}</td></tr>
                            <tr><td class="bh-k">{{ labels.deliveryStatus }}:</td><td>{{ order.deliveryStatus }}</td></tr>
                            <tr v-if="order.trackingCode"><td class="bh-k">{{ labels.trackingCode }}:</td><td>{{ order.trackingCode }}</td></tr>
                        </tbody></table>
                    </div>
                </div>
                <div v-if="order.history?.length" class="bh-card bh-mt">
                    <div class="bh-card-head">{{ labels.deliveryHistory }}</div>
                    <div class="bh-card-body">
                        <table><tbody>
                            <tr v-for="(row, i) in order.history" :key="i"><td>{{ row.status }}</td><td>{{ row.createdAt }}</td></tr>
                        </tbody></table>
                    </div>
                </div>
                <div v-for="(item, i) in order.items" :key="i" class="bh-card bh-mt">
                    <div class="bh-card-body">
                        <table><thead><tr><th>{{ labels.productName }}</th><th>{{ labels.quantity }}</th><th>{{ labels.shippedBy }}</th></tr></thead>
                        <tbody><tr><td>{{ item.productName }} ({{ item.variation }})</td><td>{{ item.quantity }}</td><td>{{ item.shippedBy }}</td></tr></tbody></table>
                    </div>
                </div>
            </template>
        </div>
    </section>
</template>
