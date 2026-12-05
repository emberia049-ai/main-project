<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    refund: { type: Object, required: true },
    notice: { type: String, default: '' },
    canReview: { type: Boolean, default: false },
    canProcess: { type: Boolean, default: false },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-refunds" data-testid="admin-refund-request-show">
        <header>
            <a :href="routes.index">Refund requests</a>
            <h1>{{ pageTitle }}</h1>
        </header>
        <p v-if="notice" class="bh-admin-refunds__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-admin-refunds__note" role="alert">{{ errorText }}</p>
        <section>
            <p>{{ refund.customer }}</p>
            <p>{{ refund.email }}</p>
            <p>{{ refund.order }}</p>
            <p>{{ refund.reason }}</p>
            <p>{{ refund.note }}</p>
            <p>{{ refund.status }}</p>
            <h2>Refund history</h2>
            <ul>
                <li v-for="line in refund.history" :key="line">{{ line }}</li>
            </ul>
            <template v-if="refund.state === 'pending' && canReview">
                <form :action="routes.approve" method="POST"><input type="hidden" name="_token" :value="csrf"><button class="bh-btn bh-btn--primary" type="submit">Approve refund</button></form>
                <form :action="routes.reject" method="POST"><input type="hidden" name="_token" :value="csrf"><button type="submit">Reject refund</button></form>
            </template>
            <form v-if="refund.state === 'approved' && canProcess" :action="routes.processed" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <p>Use this after completing the refund separately. This action only updates the request status.</p>
                <button type="submit">Mark refund processed</button>
            </form>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-refunds { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-admin-refunds h1, .bh-admin-refunds h2 { margin: 0 0 .5rem; color: #0f172a; }
.bh-admin-refunds section, .bh-admin-refunds__ok, .bh-admin-refunds__note { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-admin-refunds section { display: grid; gap: .45rem; }
.bh-admin-refunds p { margin: 0; }
.bh-admin-refunds form { margin-top: .4rem; }
.bh-admin-refunds__ok { background: #ecfdf3; color: #166534; }
.bh-admin-refunds__note { background: #fef2f2; color: #991b1b; }
</style>
