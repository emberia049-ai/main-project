<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import DeliveryLayout from '../../../Layouts/DeliveryLayout.vue'

defineOptions({ layout: DeliveryLayout })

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
    <div class="bh-payout">
        <header class="bh-payout__header">
            <div>
                <h1>{{ pageTitle }}</h1>
                <p>Commission ledger and payout requests for your deliveries.</p>
            </div>
            <nav class="bh-payout__nav" aria-label="Payout sections">
                <a :href="routes.ledger">Commission ledger</a>
                <a :href="routes.pending">Pending payouts</a>
            </nav>
        </header>

        <p v-if="notice" class="bh-payout__note bh-payout__note--ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-payout__note bh-payout__note--bad" role="alert">{{ errorText }}</p>

        <div class="bh-payout__stats">
            <article class="bh-payout__stat">
                <span>Commission rate</span>
                <strong>{{ view.commission }}</strong>
            </article>
            <article class="bh-payout__stat">
                <span>Available now</span>
                <strong>{{ view.eligible }}</strong>
            </article>
        </div>

        <section class="bh-payout__card">
            <h2>Commission ledger</h2>
            <p v-if="!view.ledger.length" class="bh-payout__empty">{{ view.emptyLedger }}</p>
            <ul v-else>
                <li v-for="line in view.ledger" :key="line">{{ line }}</li>
            </ul>
        </section>

        <section class="bh-payout__card">
            <h2>Pending payouts</h2>
            <p v-if="!view.pending.length" class="bh-payout__empty">{{ view.emptyPending }}</p>
            <ul v-else>
                <li v-for="line in view.pending" :key="line">{{ line }}</li>
            </ul>
            <form v-if="view.canRequest" :action="routes.store" method="POST" class="bh-payout__request">
                <input type="hidden" name="_token" :value="csrf">
                <label>
                    Payout amount (optional)
                    <input
                        type="number"
                        name="amount"
                        step="0.01"
                        min="0.01"
                        :max="view.eligibleAmount"
                        :placeholder="view.eligibleAmount"
                    >
                </label>
                <p class="bh-payout__hint">Leave blank to request the full eligible amount.</p>
                <button class="bh-btn bh-btn--primary" type="submit">Request payout</button>
            </form>
        </section>

        <section class="bh-payout__card">
            <h2>Payout history</h2>
            <p v-if="!view.history.length" class="bh-payout__empty">{{ view.emptyHistory }}</p>
            <ul v-else>
                <li v-for="line in view.history" :key="line">{{ line }}</li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.bh-payout { display: flex; flex-direction: column; gap: 1rem; }
.bh-payout__header, .bh-payout__card, .bh-payout__stat {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem;
}
.bh-payout__header, .bh-payout__card { padding: 1.25rem 1.5rem; }
.bh-payout__header { display: flex; justify-content: space-between; gap: 1rem; align-items: center; flex-wrap: wrap; }
.bh-payout h1 { margin: 0 0 0.25rem; font-size: 1.5rem; color: #0f172a; }
.bh-payout h2 { margin: 0 0 0.75rem; font-size: 1.05rem; color: #0f172a; }
.bh-payout p { margin: 0; color: #64748b; }
.bh-payout__nav { display: flex; gap: 0.5rem; }
.bh-payout__nav a {
    text-decoration: none; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0;
    border-radius: 999px; padding: 0.4rem 0.75rem; font-size: 0.875rem; font-weight: 600;
}
.bh-payout__stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
.bh-payout__stat { padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.25rem; }
.bh-payout__stat span { color: #64748b; font-size: 0.8125rem; }
.bh-payout__stat strong { color: #0f172a; font-size: 1.05rem; }
.bh-payout ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
.bh-payout li { background: #f8fafc; border-radius: 0.5rem; padding: 0.7rem 0.85rem; color: #334155; }
.bh-payout__empty { padding: 0.75rem 0; }
.bh-payout form { margin-top: 1rem; }
.bh-payout__request { display: grid; gap: 0.5rem; max-width: 20rem; }
.bh-payout__request label { display: grid; gap: 0.35rem; font-weight: 600; color: #0f172a; }
.bh-payout__request input { min-height: 42px; padding: 0.45rem 0.65rem; border: 1px solid #e2e8f0; border-radius: 0.6rem; }
.bh-payout__hint { font-size: 0.8125rem; }
.bh-payout__note { border-radius: 0.75rem; padding: 0.75rem 1rem; }
.bh-payout__note--ok { background: #ecfdf3; color: #166534; }
.bh-payout__note--bad { background: #fef2f2; color: #991b1b; }
</style>
