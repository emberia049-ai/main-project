<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    orderId: { type: Number, required: true },
    order: { type: Object, default: null },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
function uploadReceipts(e) {
    const files = e.target.files
    if (! files || ! files.length) return
    const data = new FormData()
    data.append('order_id', props.orderId)
    for (const f of files) data.append('payment_receipts[]', f)
    window.axios.post(props.routes.uploadReceipts, data).then(() => router.reload())
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-thankyou bh-my bh-text-center">
        <div class="bh-container">
            <div class="bh-card bh-narrow">
                <div class="bh-card-body">
                    <h1 class="bh-heading">{{ labels.success }}</h1>
                    <p>{{ labels.orderId }}: <strong>BH{{ orderId }}</strong></p>
                    <template v-if="order">
                        <p>{{ labels.grandTotal }}: <strong>{{ order.grandTotal }}</strong></p>
                        <table class="bh-table bh-my">
                            <thead><tr><th>{{ labels.orderCode }}</th><th>{{ labels.paymentType }}</th><th>{{ labels.deliveryStatus }}</th></tr></thead>
                            <tbody>
                                <tr v-for="o in order.orders" :key="o.code">
                                    <td>{{ o.code }}</td><td>{{ o.paymentType }}</td><td>{{ o.deliveryStatus }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </template>
                    <label class="bh-btn bh-btn--secondary bh-mb">
                        {{ labels.uploadReceipts }}
                        <input type="file" multiple accept="image/*,.pdf" class="bh-hidden" @change="uploadReceipts">
                    </label>
                    <div class="bh-mt">
                        <Link :href="routes.home" class="bh-btn bh-btn--primary">{{ labels.backToHome }}</Link>
                        <Link :href="routes.purchaseHistory" class="bh-btn bh-btn--ghost">{{ labels.viewOrders }}</Link>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
