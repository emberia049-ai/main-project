<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    notice: { type: String, default: '' },
    order: { type: Object, required: true },
    intent: { type: Object, default: null },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-card">
        <h1>{{ pageTitle }}</h1>
        <p v-if="notice" role="status">{{ notice }}</p>
        <p v-if="errorText" role="alert">{{ errorText }}</p>
        <p>Order {{ order.code }}</p>
        <p>Payment status {{ order.paymentStatus }}</p>
        <p v-if="!intent">No payment intent yet.</p>
        <template v-else>
            <p>{{ intent.summary }}</p>
            <p>{{ intent.methodLabel }}</p>
            <h2>Payment history</h2>
            <ul>
                <li v-for="entry in intent.history" :key="entry.label">{{ entry.label }}</li>
            </ul>
        </template>
        <form v-if="!intent" :action="routes.create" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Create payment intent</button>
        </form>
        <form v-else-if="intent.status === 'pending'" :action="routes.status" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <label>Update payment status
                <select name="status">
                    <option value="paid">Paid</option>
                    <option value="failed">Failed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </label>
            <button type="submit">Update payment intent</button>
        </form>
        <p><a :href="routes.orders">Order history</a></p>
    </section>
</template>
