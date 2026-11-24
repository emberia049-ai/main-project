<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, required: true },
    payout: { type: Object, required: true },
    notice: { type: String, default: '' },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <main>
        <h1>{{ pageTitle }}</h1>
        <p v-if="notice" role="status">{{ notice }}</p>
        <p v-if="errorText" role="alert">{{ errorText }}</p>
        <p><a :href="routes.index">Payout requests</a></p>
        <p>{{ payout.summary }}</p>
        <p>{{ payout.courier }}</p>
        <p>{{ payout.email }}</p>
        <p>{{ payout.amount }}</p>
        <p>{{ payout.status }}</p>
        <h2>Payout history</h2>
        <ul>
            <li v-for="line in payout.history" :key="line">{{ line }}</li>
        </ul>
        <form :action="routes.approve" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Approve payout</button>
        </form>
        <form :action="routes.reject" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Reject payout</button>
        </form>
        <form :action="routes.paid" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Mark payout paid</button>
        </form>
    </main>
</template>
