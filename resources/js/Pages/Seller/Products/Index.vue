<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

const props = defineProps({
    pageTitle: { type: String, required: true }, mode: { type: String, required: true },
    products: { type: Array, default: () => [] }, pagination: { type: Object, default: () => ({ links: [] }) },
    search: { type: String, default: '' }, approvalEnabled: { type: Boolean, default: false },
    createUrl: { type: String, default: '' }, searchUrl: { type: String, required: true }, routes: { type: Object, required: true },
    profile: { type: Object, default: null },
    labels: { type: Object, required: true }, sourceProduct: { type: Object, default: null },
    notice: { type: String, default: '' },
    readOnlyLabel: { type: String, default: '' },
})
const selected = ref([])
const busyIds = ref([])
const feedback = ref(props.notice || '')
const commercialOpenId = ref(null)
const commercialBusy = ref(false)
const commercialForm = reactive({
    commercial_price: '', margin_amount: '', margin_type: 'flat', commercial_stock: '', est_shipping_days: '', discount: '', is_live: true,
})

function commercialUrl(mapId, method = 'show') {
    const base = `/seller/imported-products/map/${mapId}/commercial`
    return method === 'show' ? base : base
}

async function openCommercial(mapId) {
    if (commercialOpenId.value === mapId) {
        commercialOpenId.value = null
        return
    }
    commercialOpenId.value = mapId
    commercialBusy.value = true
    feedback.value = ''
    try {
        const response = await fetch(commercialUrl(mapId), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        const data = await response.json()
        if (!response.ok || !data.success) throw new Error()
        commercialForm.commercial_price = data.map.commercial_price != null ? String(data.map.commercial_price) : ''
        commercialForm.margin_amount = data.map.margin_amount != null ? String(data.map.margin_amount) : ''
        commercialForm.margin_type = data.map.margin_type || 'flat'
        commercialForm.commercial_stock = data.map.commercial_stock != null ? String(data.map.commercial_stock) : ''
        commercialForm.est_shipping_days = data.map.est_shipping_days != null ? String(data.map.est_shipping_days) : ''
        commercialForm.discount = data.map.discount != null ? String(data.map.discount) : ''
        commercialForm.is_live = Boolean(data.map.is_live)
    } catch {
        feedback.value = 'Could not load commercial settings for this import.'
        commercialOpenId.value = null
    } finally {
        commercialBusy.value = false
    }
}

async function saveCommercial(mapId) {
    commercialBusy.value = true
    feedback.value = ''
    try {
        const body = {
            commercial_price: commercialForm.commercial_price.trim() || null,
            margin_amount: commercialForm.margin_amount === '' ? null : Number(commercialForm.margin_amount),
            margin_type: commercialForm.margin_type,
            commercial_stock: commercialForm.commercial_stock === '' ? null : Number(commercialForm.commercial_stock),
            est_shipping_days: commercialForm.est_shipping_days === '' ? null : Number(commercialForm.est_shipping_days),
            discount: commercialForm.discount === '' ? null : Number(commercialForm.discount),
            is_live: commercialForm.is_live,
        }
        const response = await fetch(commercialUrl(mapId), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(body),
        })
        const data = await response.json()
        if (!response.ok || !data.success) {
            const first = data.errors ? Object.values(data.errors).flat()[0] : ''
            throw new Error(first || 'Could not save commercial settings.')
        }
        commercialForm.commercial_price = data.map.commercial_price != null ? String(data.map.commercial_price) : ''
        commercialForm.margin_amount = data.map.margin_amount != null ? String(data.map.margin_amount) : ''
        commercialForm.margin_type = data.map.margin_type || 'flat'
        commercialForm.commercial_stock = data.map.commercial_stock != null ? String(data.map.commercial_stock) : ''
        commercialForm.est_shipping_days = data.map.est_shipping_days != null ? String(data.map.est_shipping_days) : ''
        commercialForm.discount = data.map.discount != null ? String(data.map.discount) : ''
        feedback.value = 'Commercial settings saved.'
    } catch (error) {
        feedback.value = error?.message || 'Could not save commercial settings. Check prices (up to 2 decimals).'
    } finally {
        commercialBusy.value = false
    }
}
const allSelected = computed(() => props.products.length > 0 && selected.value.length === props.products.length)
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

function toggleAll(event) {
    selected.value = event.target.checked ? props.products.map((product) => product.id) : []
}

async function updateFlag(product, flag, event) {
    const checked = event.target.checked
    const endpoint = flag === 'published' ? props.routes.published : props.routes.featured
    busyIds.value = [...busyIds.value, product.id]
    feedback.value = ''
    try {
        const body = new FormData()
        body.append('_token', csrf)
        body.append('id', product.id)
        body.append('status', checked ? '1' : '0')
        const response = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'text/plain' } })
        const result = (await response.text()).trim()
        if (!response.ok || result !== '1') throw new Error()
    } catch {
        event.target.checked = !checked
        feedback.value = 'Could not save this status. The displayed value has been restored.'
    } finally {
        busyIds.value = busyIds.value.filter((id) => id !== product.id)
    }
}

function bulkDelete() {
    if (!selected.value.length || !window.confirm(props.labels.deleteSelection + '?')) return
    if (props.mode === 'imported') {
        router.post(props.routes.bulkImportedDelete, { id: selected.value }, { preserveScroll: true, onSuccess: () => { selected.value = [] } })
        return
    }
    const payload = new FormData()
    payload.append('_token', csrf)
    selected.value.forEach((id) => payload.append('id[]', id))
    fetch(props.routes.bulkDelete, { method: 'POST', body: payload, credentials: 'same-origin' })
        .then((response) => { if (!response.ok) throw new Error(); return response.text() })
        .then(() => router.reload({ only: ['products', 'pagination'], preserveScroll: true }))
        .catch(() => { feedback.value = 'Could not delete the selected products. Please retry.' })
}

function removeImport(url) {
    if (window.confirm(`${props.labels.delete}?`)) window.location.assign(url)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-products" aria-labelledby="bh-seller-products-title">
        <header class="bh-seller-products__heading">
            <div><p class="bh-kicker">SELLER WORKSPACE / CATALOG</p><h1 id="bh-seller-products-title">{{ pageTitle }}</h1></div>
            <a v-if="mode === 'products'" class="bh-btn bh-btn--primary" :href="createUrl">＋ {{ labels.addProduct }}</a>
        </header>

        <aside v-if="sourceProduct" class="bh-seller-products__source">
            <img :src="sourceProduct.thumbnail" alt="">
            <div><span>Original listing</span><a :href="sourceProduct.url" target="_blank" rel="noopener">{{ sourceProduct.name }}</a><small>SKU identity · {{ sourceProduct.skinHash || '—' }}</small></div>
        </aside>

        <div v-if="mode === 'bulk-upload'" class="bh-seller-products__bulk">
            <article class="bh-seller-products__bulk-card">
                <p class="bh-kicker">01 / PREPARE YOUR FILE</p>
                <h2>{{ labels.bulkUpload }}</h2>
                <ol><li v-for="(step, index) in labels.uploadSteps" :key="index"><span>{{ String(index + 1).padStart(2, '0') }}</span>{{ step }}</li></ol>
                <a class="bh-btn bh-btn--primary" :href="routes.demoFile" download>{{ labels.downloadSkeleton }}</a>
            </article>
            <article class="bh-seller-products__bulk-card">
                <p class="bh-kicker">02 / REFERENCE IDS</p>
                <h2>{{ labels.category }} &amp; {{ labels.brand }}</h2>
                <ol><li v-for="(step, index) in labels.referenceSteps" :key="index"><span>{{ String(index + 1).padStart(2, '0') }}</span>{{ step }}</li></ol>
                <div class="bh-seller-products__tools"><a class="bh-btn bh-btn--secondary" :href="routes.categoriesPdf">{{ labels.downloadCategories }}</a><a class="bh-btn bh-btn--secondary" :href="routes.brandsPdf">{{ labels.downloadBrands }}</a></div>
            </article>
            <article class="bh-seller-products__bulk-card bh-seller-products__bulk-card--upload">
                <p class="bh-kicker">03 / IMPORT</p><h2>{{ labels.csv }}</h2>
                <form :action="routes.upload" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="_token" :value="csrf">
                    <label for="bulk-product-file">{{ labels.csv }}<input id="bulk-product-file" name="bulk_file" type="file" required></label>
                    <button class="bh-btn bh-btn--primary" type="submit">{{ labels.uploadCsv }}</button>
                </form>
            </article>
        </div>

        <p v-if="profile?.state" class="bh-seller-products__feedback" role="status">{{ labels.profileStatus }}: {{ labels[profile.state] || profile.state }}<span v-if="profile.rejectionReason"> — {{ profile.rejectionReason }}</span></p>
        <p v-if="feedback" class="bh-seller-products__feedback" role="alert">{{ feedback }}</p>
        <article v-if="mode !== 'bulk-upload'" class="bh-seller-products__panel">
            <div class="bh-seller-products__toolbar">
                <div><p class="bh-kicker">{{ mode === 'history' ? 'DISTRIBUTION RECORD' : 'CATALOG REGISTER' }}</p><h2>{{ mode === 'history' ? labels.allImports : labels.allProducts }}</h2></div>
                <div class="bh-seller-products__tools">
                    <form class="bh-seller-products__search" :action="searchUrl" method="GET" role="search">
                        <input v-if="mode === 'history'" type="hidden" name="id" :value="sourceProduct.id">
                        <label class="bh-visually-hidden" for="seller-products-search">{{ labels.search }}</label>
                        <input id="seller-products-search" type="search" name="search" :value="search" :placeholder="labels.search">
                        <button class="bh-btn bh-btn--secondary" type="submit">{{ labels.searchSubmit }}</button>
                    </form>
                    <button v-if="mode !== 'history'" class="bh-btn bh-btn--secondary" type="button" :disabled="!selected.length" @click="bulkDelete">{{ labels.deleteSelection }}<span v-if="selected.length"> · {{ selected.length }}</span></button>
                </div>
            </div>

            <div class="bh-seller-products__table-wrap">
                <table class="bh-seller-products__table">
                    <caption class="bh-visually-hidden">{{ pageTitle }}</caption>
                    <thead v-if="mode === 'products'"><tr>
                        <th scope="col"><input type="checkbox" :checked="allSelected" :aria-label="labels.selectAll" @change="toggleAll"></th>
                        <th scope="col">{{ labels.name }}</th><th scope="col">{{ labels.quantity }}</th><th scope="col">{{ labels.price }}</th><th scope="col">{{ labels.platformFee }}</th><th scope="col">{{ labels.yourSale }}</th>
                        <th v-if="approvalEnabled" scope="col">{{ labels.approval }}</th><th scope="col">{{ labels.published }}</th><th scope="col">{{ labels.featured }}</th><th scope="col">{{ labels.options }}</th>
                    </tr></thead>
                    <thead v-else><tr><th scope="col"><input type="checkbox" :checked="allSelected" :aria-label="labels.selectAll" @change="toggleAll"></th><th scope="col">{{ labels.name }}</th><th scope="col">{{ labels.category }}</th><th scope="col">{{ mode === 'history' ? labels.importer : labels.profit }}</th><th scope="col">{{ labels.options }}</th></tr></thead>
                    <tbody>
                        <tr v-for="product in products" :key="product.id">
                            <td><input v-model="selected" type="checkbox" :value="product.id" :aria-label="`${labels.selectRow}: ${product.name}`"></td>
                            <template v-if="mode === 'products'">
                                <td><a class="bh-seller-products__product-link" :href="product.url" target="_blank" rel="noopener">{{ product.name }}</a><small class="bh-seller-products__identity">SKU identity · {{ product.skuHash || '—' }}</small></td>
                                <td>{{ product.quantity }}</td><td>{{ product.price }}</td><td>{{ product.platformFee || '—' }}</td><td>{{ product.sellerSale || '—' }}</td>
                                <td v-if="approvalEnabled"><span class="bh-seller-products__status" :class="product.approvalState === 'approved' ? 'is-approved' : 'is-pending'">{{ labels[product.approvalState] || (product.approved ? labels.approved : labels.pending) }}</span><small v-if="product.rejectionReason">{{ product.rejectionReason }}</small></td>
                                <td><label class="bh-seller-products__toggle"><span class="bh-visually-hidden">{{ labels.published }} · {{ product.name }}</span><input type="checkbox" :checked="product.published" :disabled="busyIds.includes(product.id)" @change="updateFlag(product, 'published', $event)"><span aria-hidden="true"></span></label></td>
                                <td><label class="bh-seller-products__toggle"><span class="bh-visually-hidden">{{ labels.featured }} · {{ product.name }}</span><input type="checkbox" :checked="product.featured" :disabled="busyIds.includes(product.id)" @change="updateFlag(product, 'featured', $event)"><span aria-hidden="true"></span></label></td>
                                <td><div class="bh-seller-products__row-actions"><a class="bh-btn bh-btn--secondary" :href="product.importHistoryUrl">{{ labels.trackImports }}</a><a class="bh-btn bh-btn--secondary" :href="product.editUrl">{{ labels.edit }}</a><a class="bh-btn bh-btn--secondary" :href="product.duplicateUrl">{{ labels.duplicate }}</a><button class="bh-btn bh-btn--danger" type="button" @click="removeImport(product.deleteUrl)">{{ labels.delete }}</button></div></td>
                            </template>
                            <template v-else-if="mode === 'imported'">
                                <td>
                                    <a class="bh-seller-products__product-link" :href="product.url" target="_blank" rel="noopener">{{ product.name }}</a>
                                    <small class="bh-seller-products__identity">{{ readOnlyLabel }} Lineage depth {{ product.lineageDepth }}<span v-if="product.parentMapId"> · Parent map {{ product.parentMapId }}</span><span v-if="product.derivativeToken"> · {{ product.derivativeToken }}</span></small>
                                </td>
                                <td>{{ product.category || '—' }}</td>
                                <td>{{ product.sellerProfit }}</td>
                                <td>
                                    <div class="bh-seller-products__row-actions">
                                        <button class="bh-btn bh-btn--secondary" type="button" :disabled="commercialBusy" @click="openCommercial(product.id)">
                                            {{ commercialOpenId === product.id ? 'Close commercial' : 'Commercial' }}
                                        </button>
                                        <button class="bh-btn bh-btn--danger" type="button" @click="removeImport(product.deleteUrl)">{{ labels.delete }}</button>
                                    </div>
                                </td>
                            </template>
                            <template v-else>
                                <td><a class="bh-seller-products__product-link" :href="product.url" target="_blank" rel="noopener">{{ product.name }}</a><small class="bh-seller-products__identity">SKU identity · {{ product.skinHash || '—' }}</small></td><td>{{ product.category || '—' }}</td>
                                <td><span class="bh-seller-products__importer"><img :src="product.sellerAvatar" alt=""><span>{{ product.sellerName }}</span></span></td><td>—</td>
                            </template>
                        </tr>
                        <tr v-if="!products.length"><td class="bh-seller-products__empty" :colspan="mode === 'products' ? (approvalEnabled ? 10 : 9) : 5">{{ labels.empty }}</td></tr>
                    </tbody>
                </table>
            </div>
            <div v-if="mode === 'imported' && commercialOpenId" class="bh-seller-products__commercial bh-card">
                <h3>Commercial attributes</h3>
                <p class="bh-kicker">Map #{{ commercialOpenId }}. {{ readOnlyLabel }}</p>
                <form class="bh-seller-products__commercial-form" @submit.prevent="saveCommercial(commercialOpenId)">
                    <label>Commercial price<input name="commercial_price" v-model="commercialForm.commercial_price" inputmode="decimal" autocomplete="off"></label>
                    <label>Margin amount<input name="margin_amount" v-model="commercialForm.margin_amount" inputmode="decimal" autocomplete="off"></label>
                    <label>Margin type
                        <select name="margin_type" v-model="commercialForm.margin_type">
                            <option value="flat">Flat</option>
                            <option value="percentage">Percentage</option>
                        </select>
                    </label>
                    <label>Stock<input name="commercial_stock" v-model="commercialForm.commercial_stock" inputmode="numeric" autocomplete="off"></label>
                    <label>Est. shipping days<input name="est_shipping_days" v-model="commercialForm.est_shipping_days" inputmode="numeric" autocomplete="off"></label>
                    <label>Discount (%)<input name="discount" v-model="commercialForm.discount" inputmode="decimal" autocomplete="off"></label>
                    <label class="bh-seller-products__toggle-inline"><input v-model="commercialForm.is_live" type="checkbox"> Live on storefront</label>
                    <div class="bh-seller-products__tools">
                        <button class="bh-btn bh-btn--primary" type="submit" :disabled="commercialBusy">Save</button>
                        <button class="bh-btn bh-btn--secondary" type="button" :disabled="commercialBusy" @click="commercialOpenId = null">Cancel</button>
                    </div>
                </form>
            </div>
            <footer class="bh-seller-products__pagination">
                <span>{{ labels.showing }} {{ pagination.from || 0 }}–{{ pagination.to || 0 }} {{ labels.of }} {{ pagination.total || 0 }}</span>
                <nav :aria-label="labels.products">
                    <a v-for="(link, index) in pagination.links" :key="`${index}-${link.label}`" :href="link.url || undefined" :aria-current="link.active ? 'page' : undefined" :aria-disabled="!link.url ? 'true' : undefined" v-html="link.label"></a>
                </nav>
            </footer>
        </article>
    </section>
</template>
