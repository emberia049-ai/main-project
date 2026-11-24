<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    order: { type: Object, required: true },
    labels: { type: Object, required: true },
    flags: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true },
})

const payTypeOpen = ref(false)
const onlineOpen = ref(false)
const offlineOpen = ref(false)
const offlineBody = ref('')
const reviewModalOpen = ref(false)
const reviewModalContent = ref('')
const payForm = useForm({ order_id: props.order.id, payment_option: '' })

function productReview(productId) {
    window.axios.post(props.routes.productReviewModal, { product_id: productId }).then((res) => {
        reviewModalContent.value = res.data
        reviewModalOpen.value = true
    })
}
function selectPaymentType() { payTypeOpen.value = true }
function paymentModal(type) {
    payTypeOpen.value = false
    if (type === 'online') { onlineOpen.value = true } else if (type === 'offline') {
        window.axios.post(props.routes.offlineRePaymentModal, { order_id: props.order.id }).then((res) => {
            offlineBody.value = res.data
            offlineOpen.value = true
        })
    }
}
function submitOnline() { payForm.post(props.routes.rePayment) }
const refundStateLabel = (state) => ({ send: props.labels.send, pending: props.labels.pending, rejected: props.labels.rejected, approved: props.labels.approved, na: props.labels.na, non_refundable: props.labels.nonRefundable }[state] || state)
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-order-details" aria-labelledby="bh-order-title">
        <header class="bh-titlebar">
            <h1 id="bh-order-title" class="bh-heading">{{ labels.orderId }}: {{ order.code }}</h1>
            <p v-if="order.refundHistoryUrl"><a :href="order.refundHistoryUrl">{{ order.refundHistoryLabel }}</a></p>
            <p v-if="order.refundRequestUrl"><a :href="order.refundRequestUrl">{{ order.refundRequestLabel }}</a></p>
        </header>

        <div class="bh-card bh-mb">
            <h2 class="bh-subheading">{{ labels.orderSummary }}</h2>
            <div class="bh-grid-2">
                <table><tbody>
                    <tr><td class="bh-k">{{ labels.orderCode }}:</td><td>{{ order.code }}</td></tr>
                    <tr><td class="bh-k">{{ labels.customer }}:</td><td>{{ order.customerName }}</td></tr>
                    <tr v-if="order.customerEmail"><td class="bh-k">{{ labels.email }}:</td><td>{{ order.customerEmail }}</td></tr>
                    <tr><td class="bh-k">{{ labels.shippingAddress }}:</td><td>{{ order.shippingAddress }}</td></tr>
                </tbody></table>
                <table><tbody>
                    <tr><td class="bh-k">{{ labels.orderDate }}:</td><td>{{ order.date }}</td></tr>
                    <tr><td class="bh-k">{{ labels.orderStatus }}:</td><td><span class="bh-status" :data-state="order.deliveryStatus">{{ order.deliveryStatus }}</span></td></tr>
                    <tr><td class="bh-k">{{ labels.paymentStatus }}:</td><td><span class="bh-status" :data-state="order.paymentStatus">{{ order.paymentStatus }}</span></td></tr>
                    <tr><td class="bh-k">{{ labels.totalOrderAmount }}:</td><td>{{ order.totalAmount }}</td></tr>
                    <tr><td class="bh-k">{{ labels.shippingMethod }}:</td><td>{{ labels.flatShippingRate }}</td></tr>
                    <tr><td class="bh-k">{{ labels.paymentMethod }}:</td><td>{{ order.paymentType }}</td></tr>
                    <tr><td class="bh-k">{{ labels.additionalInfo }}</td><td>{{ order.additionalInfo }}</td></tr>
                    <tr v-if="order.trackingCode"><td class="bh-k">{{ labels.trackingCode }}:</td><td>{{ order.trackingCode }}</td></tr>
                </tbody></table>
            </div>
        </div>

        <div class="bh-details-layout">
            <div class="bh-card bh-table-wrap">
                <h2 class="bh-subheading">{{ labels.orderDetails }}</h2>
                <table>
                    <thead><tr>
                        <th>{{ labels.no }}</th><th>{{ labels.product }}</th><th>{{ labels.variation }}</th><th>{{ labels.quantity }}</th>
                        <th>{{ labels.deliveryType }}</th><th>{{ labels.price }}</th>
                        <th v-if="flags.refundAddon">{{ labels.refund }}</th>
                        <th class="bh-text-right">{{ labels.review }}</th>
                    </tr></thead>
                    <tbody>
                        <tr v-for="(d, i) in order.details" :key="d.id">
                            <td>{{ String(i + 1).padStart(2, '0') }}</td>
                            <td>
                                <a v-if="d.productAvailable && !d.isAuction" :href="`/product/${d.productSlug}`" target="_blank">{{ d.productName }}</a>
                                <a v-else-if="d.productAvailable && d.isAuction" :href="`/auction-product/${d.productSlug}`" target="_blank">{{ d.productName }}</a>
                                <strong v-else>{{ labels.productUnavailable }}</strong>
                            </td>
                            <td>{{ d.variation }}</td>
                            <td>{{ d.quantity }}</td>
                            <td v-html="order.shippingType?.label || ''"></td>
                            <td class="bh-strong">{{ d.price }}</td>
                            <td v-if="flags.refundAddon">
                                <Link v-if="d.refund.state === 'send'" :href="d.refund.url" class="bh-btn bh-btn--primary bh-btn--sm">{{ refundStateLabel('send') }}</Link>
                                <b v-else :class="{ 'bh-text-info': d.refund.state === 'pending', 'bh-text-success': d.refund.state === 'rejected' || d.refund.state === 'approved' }">{{ refundStateLabel(d.refund.state) }}</b>
                            </td>
                            <td class="bh-text-right">
                                <button v-if="d.deliveryStatus === 'delivered'" class="bh-btn bh-btn--primary bh-btn--sm" @click="productReview(d.productId)">{{ labels.reviewBtn }}</button>
                                <span v-else class="bh-text-danger">{{ labels.notDeliveredYet }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <aside>
                <div class="bh-card">
                    <h2 class="bh-subheading">{{ labels.orderAmount }}</h2>
                    <table><tbody>
                        <tr><td class="bh-k">{{ labels.subtotal }}</td><td class="bh-text-right">{{ order.subtotal }}</td></tr>
                        <tr><td class="bh-k">{{ labels.shipping }}</td><td class="bh-text-right">{{ order.shipping }}</td></tr>
                        <tr><td class="bh-k">{{ labels.tax }}</td><td class="bh-text-right">{{ order.tax }}</td></tr>
                        <tr><td class="bh-k">{{ labels.coupon }}</td><td class="bh-text-right">{{ order.coupon }}</td></tr>
                        <tr><td class="bh-k">{{ labels.total }}</td><td class="bh-text-right"><strong>{{ order.grandTotal }}</strong></td></tr>
                    </tbody></table>
                </div>
                <button v-if="order.showPayButton" class="bh-btn bh-btn--primary bh-btn--block" @click="flags.offlinePaymentAddon ? selectPaymentType() : (onlineOpen = true)">{{ labels.makePayment }}</button>
            </aside>
        </div>

        <div v-if="reviewModalOpen" class="bh-modal" role="dialog" aria-modal="true">
            <div class="bh-modal__box"><div v-html="reviewModalContent"></div><button class="bh-btn bh-btn--secondary" @click="reviewModalOpen = false">{{ labels.cancel }}</button></div>
        </div>
        <div v-if="payTypeOpen" class="bh-modal" role="dialog" aria-modal="true">
            <div class="bh-modal__box">
                <h3>{{ labels.selectPaymentType }}</h3>
                <label>{{ labels.paymentType }}
                    <select class="bh-input" @change="paymentModal($event.target.value)">
                        <option value="">{{ labels.selectOne }}</option>
                        <option value="online">{{ labels.onlinePayment }}</option>
                        <option value="offline">{{ labels.offlinePayment }}</option>
                    </select>
                </label>
                <button class="bh-btn bh-btn--secondary" @click="payTypeOpen = false">{{ labels.cancel }}</button>
            </div>
        </div>
        <div v-if="onlineOpen" class="bh-modal" role="dialog" aria-modal="true">
            <div class="bh-modal__box">
                <h3>{{ labels.makePayment }}</h3>
                <form @submit.prevent="submitOnline">
                    <label>{{ labels.paymentMethod }}
                        <select v-model="payForm.payment_option" class="bh-input" required><option value="">--</option></select>
                    </label>
                    <div class="bh-actions">
                        <button type="button" class="bh-btn bh-btn--secondary" @click="onlineOpen = false">{{ labels.cancel }}</button>
                        <button type="submit" class="bh-btn bh-btn--primary" :disabled="payForm.processing">{{ labels.confirm }}</button>
                    </div>
                </form>
            </div>
        </div>
        <div v-if="offlineOpen" class="bh-modal" role="dialog" aria-modal="true">
            <div class="bh-modal__box bh-modal__box--lg">
                <h3>{{ labels.offlineOrderPayment }}</h3>
                <div v-html="offlineBody"></div>
                <button class="bh-btn bh-btn--secondary" @click="offlineOpen = false">{{ labels.cancel }}</button>
            </div>
        </div>
    </section>
</template>
