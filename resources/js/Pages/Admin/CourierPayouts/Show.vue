<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    payout: { type: Object, required: true },
    notice: { type: String, default: '' },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
const state = computed(() => props.payout.state || 'pending')
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-payout-admin bh-admin-payouts">
        <header class="bh-payout-admin__header">
            <div>
                <p class="bh-payout-admin__kicker"><a :href="routes.index">Payout requests</a></p>
                <h1>{{ pageTitle }}</h1>
                <p>{{ payout.summary }}</p>
            </div>
            <span class="bh-payout-admin__badge" :data-state="state">{{ payout.status }}</span>
        </header>

        <p v-if="notice" class="bh-payout-admin__note bh-payout-admin__note--ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-payout-admin__note bh-payout-admin__note--bad" role="alert">{{ errorText }}</p>

        <section class="bh-payout-admin__card">
            <dl>
                <div>
                    <dt>Courier</dt>
                    <dd>{{ payout.courier }}</dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>{{ payout.email }}</dd>
                </div>
                <div>
                    <dt>Amount</dt>
                    <dd>{{ payout.amount }}</dd>
                </div>
            </dl>
        </section>

        <section class="bh-payout-admin__card">
            <h2>Payout history</h2>
            <ul>
                <li v-for="line in payout.history" :key="line">{{ line }}</li>
            </ul>
        </section>

        <section v-if="state === 'pending' || state === 'approved'" class="bh-payout-admin__actions">
            <form v-if="state === 'pending'" :action="routes.approve" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <button class="bh-btn bh-btn--primary" type="submit">Approve payout</button>
            </form>
            <form v-if="state === 'pending'" :action="routes.reject" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <button class="bh-btn bh-btn--danger" type="submit">Reject payout</button>
            </form>
            <form v-if="state === 'approved'" :action="routes.paid" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <button class="bh-btn bh-btn--secondary" type="submit">Mark payout paid</button>
            </form>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-payouts {
    padding: 1.25rem 1.5rem;
}
.bh-payout-admin {
    box-sizing: border-box;
    color: #0f172a;
    font-family: Inter, "Plus Jakarta Sans", system-ui, sans-serif;
    display: flex; flex-direction: column; gap: 1rem;
}
.bh-payout-admin__header, .bh-payout-admin__card, .bh-payout-admin__actions {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.25rem 1.5rem;
}
.bh-payout-admin__header { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; }
.bh-payout-admin__kicker { margin: 0 0 0.35rem; }
.bh-payout-admin__kicker a { color: #9a0754; font-weight: 650; text-decoration: none; }
.bh-payout-admin h1 { margin: 0 0 0.25rem; font-size: 1.75rem; letter-spacing: -0.02em; }
.bh-payout-admin h2 { margin: 0 0 0.75rem; font-size: 1.05rem; }
.bh-payout-admin p { margin: 0; color: #64748b; }
.bh-payout-admin__badge {
    border-radius: 999px; padding: 0.35rem 0.75rem; font-size: 0.8125rem; font-weight: 700;
    background: #fef3c7; color: #92400e; white-space: nowrap;
}
.bh-payout-admin__badge[data-state="approved"] { background: #e0f2fe; color: #075985; }
.bh-payout-admin__badge[data-state="rejected"] { background: #fee2e2; color: #991b1b; }
.bh-payout-admin__badge[data-state="paid"] { background: #dcfce7; color: #166534; }
.bh-payout-admin dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin: 0; }
.bh-payout-admin dt { color: #64748b; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
.bh-payout-admin dd { margin: 0.2rem 0 0; font-weight: 650; }
.bh-payout-admin ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
.bh-payout-admin li { background: #f8fafc; border-radius: 0.5rem; padding: 0.7rem 0.85rem; }
.bh-payout-admin__actions { display: flex; flex-wrap: wrap; gap: 0.75rem; }
.bh-payout-admin__note { border-radius: 0.75rem; padding: 0.75rem 1rem; }
.bh-payout-admin__note--ok { background: #ecfdf3; color: #166534; }
.bh-payout-admin__note--bad { background: #fef2f2; color: #991b1b; }
</style>
