<script setup>
import { ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    balance: { type: String, default: '' },
    requests: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({ amount: '', message: '' })
function submit() { form.post(props.routes.store, { preserveScroll: true }) }
const statusClass = { pending: 'bh-badge--warning', approved: 'bh-badge--success', rejected: 'bh-badge--danger' }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-withdraw" aria-labelledby="bh-withdraw-title">
        <header class="bh-seller-withdraw__heading"><div><p class="bh-kicker">SELLER WORKSPACE / FINANCE</p><h1 id="bh-withdraw-title">{{ pageTitle }}</h1></div><strong class="bh-balance">{{ labels.availableBalance }}: {{ balance }}</strong></header>
        <form class="bh-card bh-form" @submit.prevent="submit">
            <label>{{ labels.amount }}<input v-model="form.amount" class="bh-input" type="number" min="1" step="0.01" required></label>
            <label>{{ labels.message }}<textarea v-model="form.message" class="bh-input"></textarea></label>
            <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.sendRequest }}</button>
        </form>
        <div class="bh-card bh-seller-withdraw__table-wrap">
            <table>
                <thead><tr><th scope="col">#</th><th scope="col">{{ labels.date }}</th><th scope="col">{{ labels.amount }}</th><th scope="col">{{ labels.message }}</th><th scope="col">{{ labels.status }}</th></tr></thead>
                <tbody>
                    <tr v-for="(request, index) in requests" :key="request.id"><td>{{ index + 1 }}</td><td>{{ request.createdAt }}</td><td>{{ request.amount }}</td><td>{{ request.message }}</td><td><span class="bh-badge" :class="statusClass[request.status]">{{ labels[request.status] }}</span></td></tr>
                    <tr v-if="!requests.length"><td colspan="5">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
