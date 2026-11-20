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
const prices = reactive({})
const parentSkins = reactive({})
const commercial = reactive({})
const form = useForm({ product_ids: [], prices: {}, skin_codes: {}, commercial: {} })
function priceFor(productId) {
    if (!prices[productId]) prices[productId] = { upstream: '', store: '' }
    return prices[productId]
}
function commercialFor(productId) {
    if (!commercial[productId]) commercial[productId] = { stock: '', est_shipping_days: '' }
    return commercial[productId]
}
function parentSkinFor(productId) {
    if (parentSkins[productId] === undefined) parentSkins[productId] = ''
    return parentSkins[productId]
}
function moneyOk(value) {
    return /^\d+(\.\d{1,2})?$/.test(String(value ?? '').trim())
}

const visibleProducts = computed(() => props.products)
function applySearch() {
    router.get(props.routes.index, { search: search.value }, { preserveState: true, replace: true })
}
function toggle(productId) {
    if (selected.value.includes(productId)) selected.value = selected.value.filter((id) => id !== productId)
    else selected.value.push(productId)
}
function onCardClick(event, productId) {
    if (event.target.closest('input, label, button')) return
    toggle(productId)
}
function goTo(link) {
    if (link.url) router.get(link.url, { search: search.value }, { preserveState: true })
}
function importSelected() {
    const ids = selected.value.filter((id) => !props.importedProductIds.includes(id))
    if (!ids.length || importing.value) {
        message.value = ids.length ? '' : 'Choose a product that is not already imported.'
        return
    }
    const quoted = {}
    const skins = {}
    const commercialPayload = {}
    for (const id of ids) {
        const row = priceFor(id)
        if (!moneyOk(row.upstream) || !moneyOk(row.store)) {
            message.value = 'Enter upstream and store prices in rupees, with up to 2 decimals.'
            return
        }
        quoted[id] = { upstream: String(row.upstream).trim(), store: String(row.store).trim() }
        const pasted = String(parentSkinFor(id)).trim()
        if (pasted) skins[id] = pasted
        const extra = commercialFor(id)
        const payload = {}
        const stock = String(extra.stock ?? '').trim()
        const days = String(extra.est_shipping_days ?? '').trim()
        if (stock !== '') payload.stock = stock
        if (days !== '') payload.est_shipping_days = days
        if (Object.keys(payload).length) commercialPayload[id] = payload
    }
    importing.value = true
    message.value = ''
    form.product_ids = ids
    form.prices = quoted
    form.skin_codes = skins
    form.commercial = commercialPayload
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
            <article v-for="product in visibleProducts" :key="product.id" class="bh-market-card" :class="{ 'is-selected': selected.includes(product.id) }" @click="onCardClick($event, product.id)">
                <input :id="`bh-pick-${product.id}`" type="checkbox" class="bh-visually-hidden" :checked="selected.includes(product.id)" @change="toggle(product.id)">
                <label class="bh-visually-hidden" :for="`bh-pick-${product.id}`" :htmlFor="`bh-pick-${product.id}`">{{ product.name }}</label>
                <img :src="product.thumbnail" :alt="product.name" class="bh-market-card__img" width="320" height="240" loading="lazy">
                <span class="bh-market-card__body">
                    <strong>{{ product.name }}</strong>
                    <span class="bh-market-card__price">
                        <del v-if="product.discountPercent > 0">{{ product.basePrice }}</del>
                        {{ currencyCode }} {{ product.discountedPrice }}
                        <em v-if="product.discountPercent > 0" class="bh-market-card__discount">-{{ product.discountPercent }}%</em>
                    </span>
                    <span v-if="product.sellerProfit" class="bh-market-card__profit">{{ labels.profit }} {{ currencyCode }} {{ product.sellerProfit }}</span>
                    <span v-if="!importedProductIds.includes(product.id)" class="bh-market-card__prices">
                        <label :for="`bh-upstream-${product.id}`" :htmlFor="`bh-upstream-${product.id}`">{{ labels.upstreamPrice }}</label>
                        <input :id="`bh-upstream-${product.id}`" v-model="priceFor(product.id).upstream" inputmode="decimal" autocomplete="off">
                        <label :for="`bh-store-${product.id}`" :htmlFor="`bh-store-${product.id}`">{{ labels.storePrice }}</label>
                        <input :id="`bh-store-${product.id}`" v-model="priceFor(product.id).store" inputmode="decimal" autocomplete="off">
                        <label :for="`bh-parent-skin-${product.id}`" :htmlFor="`bh-parent-skin-${product.id}`">{{ labels.parentSkin }}</label>
                        <input
                            :id="`bh-parent-skin-${product.id}`"
                            :value="parentSkinFor(product.id)"
                            autocomplete="off"
                            spellcheck="false"
                            :aria-describedby="`bh-parent-skin-help-${product.id}`"
                            @input="parentSkins[product.id] = $event.target.value"
                        >
                        <small :id="`bh-parent-skin-help-${product.id}`" class="bh-market-card__skin-help">{{ labels.parentSkinHelp }}</small>
                        <label :for="`bh-stock-${product.id}`" :htmlFor="`bh-stock-${product.id}`">{{ labels.commercialStock }}</label>
                        <input :id="`bh-stock-${product.id}`" v-model="commercialFor(product.id).stock" inputmode="numeric" autocomplete="off">
                        <label :for="`bh-ship-${product.id}`" :htmlFor="`bh-ship-${product.id}`">{{ labels.estShippingDays }}</label>
                        <input :id="`bh-ship-${product.id}`" v-model="commercialFor(product.id).est_shipping_days" inputmode="numeric" autocomplete="off">
                    </span>
                </span>
            </article>
        </div>

        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <button v-for="link in pagination.links" :key="link.label" type="button" class="bh-pagination__link" :class="{ 'is-active': link.active }" :disabled="!link.url" @click="goTo(link)">{{ link.label }}</button>
        </nav>

        <p v-if="message" role="status">{{ message }}</p>
        <button type="button" class="bh-btn bh-btn--primary bh-market-import" :disabled="!selected.length || importing" @click="importSelected">
            {{ labels.importSelected }} ({{ selected.length }})
        </button>
    </section>
</template>
