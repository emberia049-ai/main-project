<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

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
    <div class="bh-kyc">
        <header class="bh-kyc__header">
            <div>
                <h1>{{ pageTitle }}</h1>
                <p>Upload identity and business documents for admin verification.</p>
            </div>
            <p class="bh-kyc__status">{{ view.summary }}</p>
        </header>

        <p v-if="notice" class="bh-kyc__note bh-kyc__note--ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-kyc__note bh-kyc__note--bad" role="alert">{{ errorText }}</p>

        <section class="bh-kyc__card">
            <h2>Uploaded documents</h2>
            <p v-if="!view.documents.length" class="bh-kyc__empty">{{ view.emptyLabel }}</p>
            <ul v-else>
                <li v-for="line in view.documents" :key="line">{{ line }}</li>
            </ul>
        </section>

        <section v-for="type in view.types" :key="type.key" class="bh-kyc__card">
            <h2>{{ type.label }}</h2>
            <form v-if="type.canUpload" :action="routes.store" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="document_type" :value="type.key">
                <label>
                    Select file
                    <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
                </label>
                <button class="bh-btn bh-btn--primary" type="submit">Upload {{ type.label }}</button>
            </form>
            <p v-else class="bh-kyc__empty">Awaiting review for {{ type.label }}.</p>
        </section>
    </div>
</template>

<style scoped>
.bh-kyc { display: flex; flex-direction: column; gap: 1rem; }
.bh-kyc__header, .bh-kyc__card {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.25rem 1.5rem;
}
.bh-kyc__header { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; align-items: center; }
.bh-kyc h1 { margin: 0 0 0.25rem; font-size: 1.5rem; color: #0f172a; }
.bh-kyc h2 { margin: 0 0 0.75rem; font-size: 1.05rem; color: #0f172a; }
.bh-kyc p { margin: 0; color: #64748b; }
.bh-kyc__status { font-weight: 700; color: #0f172a; }
.bh-kyc ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
.bh-kyc li { background: #f8fafc; border-radius: 0.5rem; padding: 0.7rem 0.85rem; color: #334155; }
.bh-kyc form { display: grid; gap: 0.75rem; margin-top: 0.5rem; }
.bh-kyc label { display: grid; gap: 0.35rem; font-weight: 600; color: #0f172a; }
.bh-kyc__note { border-radius: 0.75rem; padding: 0.75rem 1rem; }
.bh-kyc__note--ok { background: #ecfdf3; color: #166534; }
.bh-kyc__note--bad { background: #fef2f2; color: #991b1b; }
.bh-kyc__empty { padding: 0.35rem 0; }
</style>