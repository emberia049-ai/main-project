<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    refund: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const rejectForm = useForm({ refund_id: props.refund.id, reject_reason: '' })
const approveForm = useForm({ refund_id: props.refund.id })
function approve() { approveForm.post(props.routes.approve) }
function reject() { rejectForm.post(props.routes.reject) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-refund-show" aria-labelledby="bh-refund-title">
        <header class="bh-seller-refund-show__heading bh-card"><div><Link :href="routes.index">← {{ labels.back }}</Link><h1 id="bh-refund-title">{{ pageTitle }} #{{ refund.id }}</h1></div></header>
        <article class="bh-card bh-kv">
            <div><dt>{{ labels.order }}</dt><dd>{{ refund.orderCode }}</dd></div>
            <div><dt>{{ labels.product }}</dt><dd>{{ refund.product }}</dd></div>
            <div><dt>{{ labels.customer }}</dt><dd>{{ refund.customer }}</dd></div>
            <div><dt>{{ labels.amount }}</dt><dd>{{ refund.amount }}</dd></div>
            <div><dt>{{ labels.claimState || labels.status }}</dt><dd>{{ refund.claimState || refund.status }}</dd></div>
            <div v-if="refund.sellerReview"><dt>{{ labels.status }}</dt><dd>{{ refund.sellerReview }}</dd></div>
            <div><dt>{{ labels.reason }}</dt><dd>{{ refund.reason }}</dd></div>
            <div v-if="refund.rejectReason"><dt>{{ labels.rejectReason }}</dt><dd>{{ refund.rejectReason }}</dd></div>
            <div><dt>{{ labels.date }}</dt><dd>{{ refund.createdAt }}</dd></div>
        </article>
        <div class="bh-card bh-actions">
            <button class="bh-btn bh-btn--primary" type="button" @click="approve">{{ labels.approve }}</button>
            <form class="bh-inline-form" @submit.prevent="reject">
                <input v-model="rejectForm.reject_reason" class="bh-input" :placeholder="labels.rejectReasonPlaceholder">
                <button class="bh-btn bh-btn--danger" type="submit" :disabled="rejectForm.processing">{{ labels.reject }}</button>
            </form>
        </div>
    </section>
</template>
