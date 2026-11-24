<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    view: { type: String, required: true },
    notice: { type: String, default: '' },
    requests: { type: Array, default: () => [] },
    emptyLabel: { type: String, default: '' },
    order: { type: Object, default: null },
    routes: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-refund" aria-labelledby="refund-title">
        <header class="bh-refund__header">
            <div>
                <h1 id="refund-title">{{ pageTitle }}</h1>
                <p v-if="order">{{ order.code }}</p>
                <p v-if="order">{{ order.eligible }}</p>
            </div>
            <a :href="routes.history">Refund requests</a>
        </header>
        <p v-if="notice" class="bh-refund__note bh-refund__note--ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-refund__note bh-refund__note--bad" role="alert">{{ errorText }}</p>

        <form v-if="view === 'create'" class="bh-refund__card" :action="routes.store" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <label>Reason<input name="reason" required maxlength="500"></label>
            <label>Note<textarea name="note" maxlength="1000"></textarea></label>
            <button class="bh-btn bh-btn--primary" type="submit">Request a refund</button>
        </form>

        <div v-else class="bh-refund__card">
            <p v-if="!requests.length">{{ emptyLabel }}</p>
            <article v-for="item in requests" :key="item.id">
                <h2>{{ item.label }}</h2>
                <p>{{ item.reason }}</p>
                <p>{{ item.note }}</p>
                <p>{{ item.status }}</p>
                <ul>
                    <li v-for="line in item.history" :key="line">{{ line }}</li>
                </ul>
            </article>
        </div>
    </section>
</template>

<style scoped>
.bh-refund { display: grid; gap: 1rem; width: min(860px, calc(100% - 2rem)); margin: 1.5rem auto 2rem; color: #334155; }
.bh-refund__header { display: flex; justify-content: space-between; gap: 1rem; align-items: end; }
.bh-refund h1, .bh-refund h2 { margin: 0 0 .35rem; color: #0f172a; }
.bh-refund p { margin: 0; }
.bh-refund__card { display: grid; gap: .85rem; padding: 1.25rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; }
.bh-refund label { display: grid; gap: .35rem; font-weight: 700; color: #0f172a; }
.bh-refund input, .bh-refund textarea { width: 100%; min-height: 42px; padding: .55rem .7rem; border: 1px solid #e2e8f0; border-radius: .6rem; font: inherit; }
.bh-refund textarea { min-height: 96px; }
.bh-refund ul { margin: 0; padding-left: 1.1rem; }
.bh-refund__note { padding: .75rem 1rem; border-radius: .75rem; }
.bh-refund__note--ok { background: #ecfdf3; color: #166534; }
.bh-refund__note--bad { background: #fef2f2; color: #991b1b; }
</style>
