<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    view: { type: String, required: true },
    inquiry: { type: Object, default: null },
    productId: { type: String, default: '' },
    notice: { type: String, default: null },
    routes: { type: Object, required: true },
})
const page = usePage()
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
const csrf = computed(() => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-brand">
        <h1>{{ pageTitle }}</h1>
        <p v-if="notice" class="bh-brand__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-brand__note" role="alert">{{ errorText }}</p>
        <form v-if="view === 'create'" :action="routes.store" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <label>Product<input name="product" :value="productId" required></label>
            <label>Quantity<input name="quantity" type="number" min="1" required></label>
            <label>Contact<input name="contact" required></label>
            <label>Required date<input name="required_date" type="date" required></label>
            <label>Note<textarea name="note"></textarea></label>
            <button class="bh-btn bh-btn--primary" type="submit">Send B2B inquiry</button>
        </form>
        <article v-else>
            <p>{{ inquiry.label }}</p>
            <p>{{ inquiry.detailLabel }}</p>
            <p>{{ inquiry.responseLabel }}</p>
        </article>
    </main>
</template>

<style scoped>
.bh-brand { display: grid; gap: 1rem; padding: 1.5rem; }
.bh-brand h1 { margin: 0; color: #0f172a; }
.bh-brand form, .bh-brand article { display: grid; gap: .75rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-brand label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-brand input, .bh-brand textarea { min-height: 42px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-brand__note { background: #fef2f2; color: #991b1b; border-radius: .75rem; padding: .75rem 1rem; }
.bh-brand__ok { background: #f0fdf4; color: #166534; border-radius: .75rem; padding: .75rem 1rem; }
</style>
