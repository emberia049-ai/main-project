<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, required: true },
    refund: { type: Object, required: true },
    notice: { type: String, default: '' },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-refund-admin">
        <header>
            <a :href="routes.index">Refund requests</a>
            <h1>{{ pageTitle }}</h1>
        </header>
        <p v-if="notice" class="bh-refund-admin__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-refund-admin__note" role="alert">{{ errorText }}</p>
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
            <form :action="routes.approve" method="POST"><input type="hidden" name="_token" :value="csrf"><button class="bh-btn bh-btn--primary" type="submit">Approve refund</button></form>
            <form :action="routes.reject" method="POST"><input type="hidden" name="_token" :value="csrf"><button type="submit">Reject refund</button></form>
            <form :action="routes.processed" method="POST"><input type="hidden" name="_token" :value="csrf"><button type="submit">Mark refund processed</button></form>
        </section>
    </main>
</template>

<style scoped>
.bh-refund-admin { min-height: 100vh; display: grid; gap: 1rem; align-content: start; padding: 2rem; background: #f8fafc; color: #334155; }
.bh-refund-admin h1, .bh-refund-admin h2 { margin: 0 0 .5rem; color: #0f172a; }
.bh-refund-admin section, .bh-refund-admin__ok, .bh-refund-admin__note { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-refund-admin section { display: grid; gap: .45rem; }
.bh-refund-admin p { margin: 0; }
.bh-refund-admin form { margin-top: .4rem; }
.bh-refund-admin__ok { background: #ecfdf3; color: #166534; }
.bh-refund-admin__note { background: #fef2f2; color: #991b1b; }
</style>
