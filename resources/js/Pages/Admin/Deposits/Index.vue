<script setup>
import { Head, router } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'
import { ref } from 'vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    rows: { type: Array, default: () => [] },
    emptyLabel: { type: String, required: true },
    notice: { type: String, default: '' },
    pagination: { type: Object, required: true },
    routes: { type: Object, required: true },
})

const busyId = ref(null)
const review = (url, id, action) => {
    if (busyId.value !== null) return
    if (!window.confirm(`${action} deposit request #${id}?`)) return
    busyId.value = id
    router.post(url.replace('__ID__', String(id)), {}, {
        preserveScroll: true,
        onFinish: () => { busyId.value = null },
    })
}
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-deposits" data-testid="admin-deposit-requests">
        <header>
            <h1>{{ pageTitle }}</h1>
            <p>Review customer wallet deposit requests. Approval credits the customer wallet once.</p>
        </header>
        <p v-if="notice" role="status">{{ notice }}</p>
        <p v-if="!rows.length">{{ emptyLabel }}</p>
        <ul v-else>
            <li v-for="row in rows" :key="row.id" class="deposit-row">
                <div><strong>#{{ row.id }} · {{ row.customer || 'Unknown customer' }}</strong><br><span>{{ row.email }} · {{ row.amount }} · {{ row.status }}</span><br><span v-if="row.paymentReference">Reference: {{ row.paymentReference }}</span><br><a :href="row.receiptUrl">View receipt</a><p v-if="row.status === 'needs_review'" class="review-note">Legacy record needs balance reconciliation before it can be approved.</p></div>
                <div class="actions">
                    <template v-if="row.canReview">
                        <button type="button" :disabled="busyId !== null" @click="review(routes.approve, row.id, 'Approve')">Approve</button>
                        <button type="button" class="reject" :disabled="busyId !== null" @click="review(routes.reject, row.id, 'Reject')">Reject</button>
                    </template>
                </div>
            </li>
        </ul>
        <p v-if="pagination.last > 1">Page {{ pagination.current }} of {{ pagination.last }}</p>
    </main>
</template>

<style scoped>
.bh-admin-deposits { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-admin-deposits h1 { margin: 0 0 .25rem; color: #0f172a; }
.deposit-row { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.75rem 0; border-bottom:1px solid #e2e8f0; }
.deposit-row:last-child { border-bottom:0; }
.actions { display:flex; gap:.5rem; }
.actions button { border:0; border-radius:.375rem; padding:.5rem .75rem; color:white; background:#15803d; cursor:pointer; }
.actions button.reject { background:#b91c1c; }
.actions button:disabled { opacity:.55; cursor:wait; }
.review-note { margin:.3rem 0 0; color:#92400e; font-size:.875rem; }
@media (max-width: 640px) { .deposit-row { align-items:flex-start; flex-direction:column; } }
.bh-admin-deposits ul { margin: 0; padding: 1rem 1.25rem; list-style: none; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; display: grid; gap: .5rem; }
</style>
