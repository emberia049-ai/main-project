<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    document: { type: Object, required: true },
    notice: { type: String, default: '' },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
const state = computed(() => props.document.state || 'pending')
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-kyc-admin bh-admin-kyc">
        <header>
            <p><a :href="routes.index">Seller KYC</a></p>
            <h1>{{ pageTitle }}</h1>
            <p>{{ document.status }}</p>
        </header>
        <p v-if="notice" class="bh-kyc-admin__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-kyc-admin__bad" role="alert">{{ errorText }}</p>
        <section class="bh-kyc-admin__card">
            <p>{{ document.seller }}</p>
            <p>{{ document.email }}</p>
            <p>{{ document.type }}</p>
            <p>{{ document.file }}</p>
            <p v-if="document.downloadUrl">
                <a :href="document.downloadUrl" rel="nofollow">Download document (signed link)</a>
            </p>
            <p v-if="document.rejectionReason">Reason {{ document.rejectionReason }}</p>
        </section>
        <section v-if="state === 'pending'" class="bh-kyc-admin__card bh-kyc-admin__actions">
            <form :action="routes.approve" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <button class="bh-btn bh-btn--primary" type="submit">Approve document</button>
            </form>
            <form :action="routes.reject" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <label>Rejection reason<input name="reason" required maxlength="500"></label>
                <button class="bh-btn" type="submit">Reject document</button>
            </form>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-kyc {
    padding: 1.25rem 1.5rem;
}
.bh-kyc-admin { display: grid; gap: 1rem; color: #334155; }
.bh-kyc-admin__card { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; display: grid; gap: .35rem; }
.bh-kyc-admin__actions form { display: grid; gap: .5rem; margin-top: .5rem; }
.bh-kyc-admin__ok { background: #ecfdf3; color: #166534; padding: .75rem 1rem; border-radius: .75rem; }
.bh-kyc-admin__bad { background: #fef2f2; color: #991b1b; padding: .75rem 1rem; border-radius: .75rem; }
</style>