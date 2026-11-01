<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    refund: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-refund-reason" aria-labelledby="bh-refund-reason-title">
        <div class="bh-card">
            <h1 id="bh-refund-reason-title">{{ pageTitle }}</h1>
            <p>{{ refund.rejectReason }}</p>
            <Link class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.back }}</Link>
        </div>
    </section>
</template>
