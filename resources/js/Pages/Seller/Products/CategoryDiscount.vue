<script setup>
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true }, search: { type: String, default: '' },
    categories: { type: Array, default: () => [] }, pagination: { type: Object, default: () => ({ currentPage: 1, lastPage: 1, links: [] }) },
    routes: { type: Object, required: true }, labels: { type: Object, required: true },
})
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const rows = ref(props.categories.map((category) => ({ ...category, discount: '0', dateRange: '' })))
const search = ref(props.search)
const dialog = ref(null)
const selected = ref(null)
const busy = ref(false)
const notice = ref(null)
const pageLinks = computed(() => (props.pagination.links || []).filter((link) => /^\d+$/.test(String(link.label).trim()) || /Previous|Next|«|»/i.test(String(link.label))))

function askToSet(category) {
    notice.value = null
    if (Number(category.discount) < 0) {
        notice.value = { type: 'error', text: props.labels.negativeDiscount }
        return
    }
    selected.value = category
    dialog.value?.showModal()
}

async function applyDiscount() {
    if (!selected.value || busy.value) return
    busy.value = true
    notice.value = null
    try {
        const body = new URLSearchParams({
            _token: csrf, category_id: String(selected.value.id), discount: selected.value.discount,
            date_range: selected.value.dateRange,
        })
        const response = await fetch(props.routes.discount, {
            method: 'POST', credentials: 'same-origin', headers: {
                'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
            }, body,
        })
        const result = await response.text()
        if (!response.ok || result.trim() !== '1') throw new Error(props.labels.error)
        dialog.value?.close()
        notice.value = { type: 'success', text: props.labels.success }
    } catch (error) {
        notice.value = { type: 'error', text: error.message || props.labels.error }
    } finally {
        busy.value = false
    }
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-category-discount" aria-labelledby="bh-category-discount-title">
        <header class="bh-category-discount__heading">
            <div><p class="bh-kicker">SELLER WORKSPACE / PRICING</p><h1 id="bh-category-discount-title">{{ pageTitle }}</h1><p>Set a percentage discount and optional date window for products in a category.</p></div>
            <form :action="routes.search" method="GET" role="search" class="bh-category-discount__search">
                <label for="category-discount-search">{{ labels.name }}</label><div><input id="category-discount-search" v-model="search" name="search" type="search" :placeholder="labels.name"><button class="bh-btn bh-btn--primary" type="submit">{{ labels.search || 'Search' }}</button></div>
            </form>
        </header>
        <p v-if="notice" class="bh-category-discount__notice" :class="`is-${notice.type}`" role="status">{{ notice.text }}</p>
        <div class="bh-category-discount__table-wrap">
            <table>
                <caption class="bh-visually-hidden">{{ labels.categories }}</caption>
                <thead><tr><th scope="col">#</th><th scope="col">{{ labels.icon }}</th><th scope="col">{{ labels.name }}</th><th scope="col">{{ labels.parent }}</th><th scope="col">{{ labels.discount }}</th><th scope="col">{{ labels.discountRange }}</th><th scope="col">{{ labels.action }}</th></tr></thead>
                <tbody>
                    <tr v-for="(category, index) in rows" :key="category.id">
                        <td>{{ (pagination.currentPage - 1) * 15 + index + 1 }}</td>
                        <td><img v-if="category.icon" :src="category.icon" :alt="`${labels.icon}: ${category.name}`" class="bh-category-discount__icon"><span v-else aria-hidden="true">—</span></td>
                        <td><span class="bh-category-discount__category-name">{{ category.name }}</span><span v-if="category.digital" class="bh-category-discount__digital">{{ labels.digital }}</span></td>
                        <td>{{ category.parent || '—' }}</td>
                        <td><label class="bh-category-discount__percent"><span class="bh-visually-hidden">{{ labels.discount }}: {{ category.name }}</span><input v-model="category.discount" type="number" min="0" step="0.01" :aria-label="`${labels.discount}: ${category.name}`"><span aria-hidden="true">%</span></label></td>
                        <td><label><span class="bh-visually-hidden">{{ labels.discountRange }}: {{ category.name }}</span><input v-model="category.dateRange" type="text" autocomplete="off" placeholder="DD-MM-YYYY HH:mm:ss to DD-MM-YYYY HH:mm:ss" :aria-label="`${labels.discountRange}: ${category.name}`"></label></td>
                        <td><button class="bh-btn bh-btn--primary" type="button" @click="askToSet(category)">{{ labels.set }}</button></td>
                    </tr>
                    <tr v-if="!rows.length"><td colspan="7" class="bh-category-discount__empty">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
        </div>
        <nav v-if="pagination.lastPage > 1" class="bh-category-discount__pagination" :aria-label="labels.pagination">
            <a v-for="(link, index) in pageLinks" :key="`${link.url}-${index}`" :href="link.url || undefined" :aria-current="link.active ? 'page' : undefined" :aria-disabled="!link.url ? 'true' : undefined" :class="{ 'is-active': link.active, 'is-disabled': !link.url }">{{ /previous|«/i.test(String(link.label)) ? labels.previous : /next|»/i.test(String(link.label)) ? labels.next : link.label }}</a>
        </nav>
        <dialog ref="dialog" class="bh-category-discount__dialog" aria-labelledby="bh-category-discount-confirm-title">
            <h2 id="bh-category-discount-confirm-title">{{ labels.confirmTitle }}</h2>
            <p v-if="selected"><strong>{{ selected.name }}</strong> · {{ selected.discount }}%</p>
            <footer><button class="bh-btn bh-btn--secondary" type="button" :disabled="busy" @click="dialog?.close()">{{ labels.cancel }}</button><button class="bh-btn bh-btn--primary" type="button" :disabled="busy" @click="applyDiscount">{{ busy ? labels.loading : labels.confirm }}</button></footer>
        </dialog>
    </section>
</template>
