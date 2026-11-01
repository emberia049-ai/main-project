<script setup>
import { reactive, ref, computed } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    search: { type: String, default: '' },
    products: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [], meta: {} }) },
    importedProductIds: { type: Array, default: () => [] },
    currencyCode: { type: String, default: '' },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const search = ref(props.search)
const selected = ref([...props.importedProductIds])
const importing = ref(false)
const message = ref('')
const form = useForm({ product_ids: [] })

const visibleProducts = computed(() => props.products)
function applySearch() {
    router.get(props.routes.index, { search: search.value }, { preserveState: true, replace: true })
}
function toggle(productId) {
    if (selected.value.includes(productId)) selected.value = selected.value.filter((id) => id !== productId)
    else selected.value.push(productId)
}
function goTo(link) {
    if (link.url) router.get(link.url, { search: search.value }, { preserveState: true })
}
function importSelected() {
    if (!selected.value.length || importing.value) return
    importing.value = true
    form.product_ids = selected.value
    form.post(props.routes.import, {
        onSuccess: () => { message.value = 'ok' },
        onFinish: () => { importing.value = false },
    })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-market" aria-labelledby="bh-market-title">
        <header class="bh-seller-market__heading bh-card">
            <h1 id="bh-market-title">{{ pageTitle }}</h1>
            <input v-model="search" class="bh-input bh-market__search" type="search" :placeholder="labels.searchPlaceholder" @keyup.enter="applySearch" @search="applySearch">
        </header>

        <div v-if="!visibleProducts.length" class="bh-card">{{ labels.empty }}</div>
        <div v-else class="bh-market-grid">
            <label v-for="product in visibleProducts" :key="product.id" class="bh-market-card" :class="{ 'is-selected': selected.includes(product.id) }">
                <input type="checkbox" class="bh-visually-hidden" :checked="selected.includes(product.id)" @change="toggle(product.id)">
                <img :src="product.thumbnail" :alt="product.name" class="bh-market-card__img" loading="lazy">
                <span class="bh-market-card__body">
                    <strong>{{ product.name }}</strong>
                    <span class="bh-market-card__price">
                        <del v-if="product.discountPercent > 0">{{ product.basePrice }}</del>
                        {{ currencyCode }} {{ product.discountedPrice }}
                        <em v-if="product.discountPercent > 0" class="bh-market-card__discount">-{{ product.discountPercent }}%</em>
                    </span>
                    <span v-if="product.sellerProfit" class="bh-market-card__profit">{{ labels.profit }} {{ currencyCode }} {{ product.sellerProfit }}</span>
                </span>
            </label>
        </div>

        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <button v-for="link in pagination.links" :key="link.label" type="button" class="bh-pagination__link" :class="{ 'is-active': link.active }" :disabled="!link.url" @click="goTo(link)">{{ link.label }}</button>
        </nav>

        <button type="button" class="bh-btn bh-btn--primary bh-market-import" :disabled="!selected.length || importing" @click="importSelected">
            {{ labels.importSelected }} ({{ selected.length }})
        </button>
    </section>
</template>
