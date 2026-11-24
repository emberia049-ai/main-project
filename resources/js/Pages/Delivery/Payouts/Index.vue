<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, required: true },
    view: { type: Object, required: true },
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
        <p><a :href="routes.ledger">Commission ledger</a> <a :href="routes.pending">Pending payouts</a></p>
        <h2>Commission ledger</h2>
        <p>{{ view.commission }}</p>
        <p v-if="!view.ledger.length">{{ view.emptyLedger }}</p>
        <ul v-else>
            <li v-for="line in view.ledger" :key="line">{{ line }}</li>
        </ul>
        <h2>Pending payouts</h2>
        <p>{{ view.eligible }}</p>
        <p v-if="!view.pending.length">{{ view.emptyPending }}</p>
        <ul v-else>
            <li v-for="line in view.pending" :key="line">{{ line }}</li>
        </ul>
        <form v-if="view.canRequest" :action="routes.store" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit">Request payout</button>
        </form>
        <h2>Payout history</h2>
        <p v-if="!view.history.length">{{ view.emptyHistory }}</p>
        <ul v-else>
            <li v-for="line in view.history" :key="line">{{ line }}</li>
        </ul>
    </main>
</template>
