<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'
import DigitalAssetPicker from '../../../Components/Seller/DigitalAssetPicker.vue'
import CategoryTreeNode from '../../../Components/Seller/CategoryTreeNode.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    mode: { type: String, default: 'create' }, record: { type: Object, default: () => ({}) }, lang: { type: String, default: '' }, languages: { type: Array, default: () => [] },
    pageTitle: { type: String, required: true }, categories: { type: Array, default: () => [] },
    frequentlyBoughtCategories: { type: Array, default: () => [] }, brands: { type: Array, default: () => [] },
    attributes: { type: Array, default: () => [] }, colors: { type: Array, default: () => [] },
    taxes: { type: Array, default: () => [] }, warranties: { type: Array, default: () => [] },
    features: { type: Object, required: true }, routes: { type: Object, required: true }, labels: { type: Object, required: true }, imageUrls: { type: Object, default: () => ({}) },
})

const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errors = computed(() => page.props.errors || {})
const categoryIds = ref(props.record.categoryIds || [])
const mainCategory = ref(props.record.category_id || null)
const selectedAttributes = ref(props.record.attributes || [])
const attributeChoices = ref(Object.fromEntries(Object.entries(props.record.choiceOptions || {}).map(([id, selected]) => [id, { values: selected, selected }])))
const variants = ref((props.record.stocks || []).filter((stock) => stock.variant).map((stock) => ({ name: stock.variant.replace(/_/g, '.'), key: stock.variant })))
const variantValues = reactive({})
;(props.record.stocks || []).filter((stock) => stock.variant).forEach((stock) => { variantValues[stock.variant] = { price: stock.price, sku: stock.sku, quantity: stock.quantity, image: stock.image || '' } })
const variantBusy = ref(false)
const asyncError = ref('')
const skuMessage = ref('')
const tagDraft = ref('')
const tags = ref(props.record.tags || [])
const relatedQuery = ref('')
const relatedCategory = ref('')
const relatedResults = ref([])
const relatedBusy = ref(false)
const selectedRelated = ref(props.record.selectedRelated || [])
const notesDialog = ref(null)
const notes = ref([])
const noteType = ref('')
const notesBusy = ref(false)
const notesError = ref('')
const previewSequence = ref(0)

const initial = {
    name: '', brand_id: '', unit: '', weight: '0.00', min_qty: '1', barcode: '', photos: '', thumbnail_img: '',
    video_provider: 'youtube', video_link: '', colors: [], colors_active: false, unit_price: '0', date_range: '', discount: '0',
    discount_type: 'amount', current_stock: '0', sku: '', external_link: '', external_link_btn: '',
    short_description: '', description: '', pdf: '', meta_title: '', meta_description: '', meta_img: '',
    refundable: true, refund_note_id: '', has_warranty: false, warranty_id: '', warranty_note_id: '',
    frequently_bought_selection_type: 'product', fq_bought_product_category_id: '', shipping_type: 'free',
    flat_shipping_cost: '0', is_quantity_multiplied: false, low_stock_quantity: '1',
    stock_visibility_state: 'quantity', cash_on_delivery: true, est_shipping_days: '', slug: '',
}
const form = reactive({ ...initial, ...props.record, colors: [...(props.record.colors || [])] })
const hasVariants = computed(() => variants.value.length > 0)
const activeAttributeIds = computed(() => selectedAttributes.value.filter((id) => attributeChoices.value[id]?.selected?.length))
const categoryOptions = computed(() => flattenCategories(props.frequentlyBoughtCategories))
const savedNotes = reactive({ refund: props.record.refund_note || '', warranty: props.record.warranty_note || '' })
const taxValues = reactive(props.taxes.map((tax) => ({ id: tax.id, value: tax.value || '0', type: tax.type || 'amount' })))
const legacyVariantValues = {}

function flattenCategories(nodes, depth = 0) {
    return nodes.flatMap((node) => [{ ...node, displayName: `${'— '.repeat(depth)}${node.name}` }, ...flattenCategories(node.children || [], depth + 1)])
}

function toggleCategory(id, checked) {
    const key = Number(id)
    categoryIds.value = checked ? [...new Set([...categoryIds.value, key])] : categoryIds.value.filter((item) => item !== key)
    if (!checked && Number(mainCategory.value) === key) mainCategory.value = categoryIds.value[0] || null
}

function selectMainCategory(id) {
    mainCategory.value = Number(id)
    if (!categoryIds.value.includes(Number(id))) categoryIds.value.push(Number(id))
}

function addTag() {
    const value = tagDraft.value.trim()
    if (value && !tags.value.some((tag) => tag.value === value)) tags.value.push({ value })
    tagDraft.value = ''
}

function toggleRelated(item) {
    const exists = selectedRelated.value.some((product) => Number(product.id) === Number(item.id))
    selectedRelated.value = exists ? selectedRelated.value.filter((product) => Number(product.id) !== Number(item.id)) : [...selectedRelated.value, item]
}

async function searchRelated() {
    relatedBusy.value = true
    asyncError.value = ''
    try {
        const query = new URLSearchParams({ search: relatedQuery.value, category: relatedCategory.value })
        const response = await fetch(`${props.routes.relatedProducts}?${query}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!response.ok) throw new Error(props.labels.error)
        relatedResults.value = await response.json()
    } catch (error) {
        asyncError.value = error.message || props.labels.error
    } finally {
        relatedBusy.value = false
    }
}

async function loadNotes(type) {
    noteType.value = type
    notesBusy.value = true
    notesError.value = ''
    try {
        const response = await fetch(props.routes.notes, {
            method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ note_type: type }),
        })
        if (!response.ok) throw new Error(props.labels.error)
        notes.value = await response.json()
        notesDialog.value?.showModal()
    } catch (error) {
        notesError.value = error.message || props.labels.error
    } finally {
        notesBusy.value = false
    }
}

function chooseNote(note) {
    if (noteType.value === 'refund') {
        form.refund_note_id = note.id
        savedNotes.refund = note.description
    } else {
        form.warranty_note_id = note.id
        savedNotes.warranty = note.description
    }
    notesDialog.value?.close()
}

function resetDraft() {
    localStorage.removeItem('tempdataproduct_physical')
    localStorage.removeItem('tempload_physical')
    window.location.reload()
}

function formatDescription(tag) {
    const textarea = document.getElementById('product-description')
    if (!textarea) return
    const start = textarea.selectionStart
    const end = textarea.selectionEnd
    const selected = form.description.slice(start, end) || 'text'
    const wrapper = tag === 'ul' ? `<ul><li>${selected}</li></ul>` : `<${tag}>${selected}</${tag}>`
    form.description = `${form.description.slice(0, start)}${wrapper}${form.description.slice(end)}`
    requestAnimationFrame(() => { textarea.focus(); textarea.setSelectionRange(start, start + wrapper.length) })
}

async function checkSku() {
    skuMessage.value = ''
    if (form.sku.length < 3) return
    try {
        const response = await fetch(`${props.routes.skuCheck}?${new URLSearchParams({ sku: form.sku })}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!response.ok) throw new Error()
        const result = await response.json()
        if (result.exists) skuMessage.value = props.labels.skuExists
    } catch {
        skuMessage.value = props.labels.skuCheckError
    }
}

let choiceRequest = 0
watch(selectedAttributes, async (ids) => {
    const version = ++choiceRequest
    const next = {}
    ids.forEach((id) => {
        const existing = attributeChoices.value[id]
        next[id] = { values: existing?.values || [], selected: existing?.selected || [] }
    })
    attributeChoices.value = next
    for (const id of ids) {
        const existing = attributeChoices.value[id]
        try {
            const response = await fetch(`${props.routes.attributeValues}?${new URLSearchParams({ attribute_id: id })}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            if (!response.ok) throw new Error(props.labels.error)
            const values = await response.json()
            next[id] = { values, selected: existing?.selected?.filter((value) => values.includes(value)) || [] }
        } catch (error) {
            next[id] = { values: [], selected: existing?.selected || [] }
            asyncError.value = error.message || props.labels.error
        }
    }
    if (version === choiceRequest) attributeChoices.value = next
})

let previewTimer
watch([() => form.colors_active, () => form.colors.slice(), () => selectedAttributes.value, () => JSON.stringify(attributeChoices.value), () => form.unit_price, () => form.name], () => {
    clearTimeout(previewTimer)
    previewTimer = setTimeout(previewVariants, 280)
}, { deep: true })

async function previewVariants() {
    const sequence = ++previewSequence.value
    const selectedChoiceIds = activeAttributeIds.value
    const shouldPreview = (form.colors_active && form.colors.length) || selectedChoiceIds.length
    if (!shouldPreview) {
        variants.value = []
        Object.keys(variantValues).forEach((key) => delete variantValues[key])
        return
    }
    variantBusy.value = true
    asyncError.value = ''
    const body = new FormData()
    body.append('_token', csrf)
    body.append('name', form.name)
    body.append('unit_price', form.unit_price)
    if (form.colors_active) body.append('colors_active', '1')
    form.colors.forEach((color) => body.append('colors[]', color))
    selectedChoiceIds.forEach((id) => {
        body.append('choice_no[]', id)
        ;(attributeChoices.value[id]?.selected || []).forEach((value) => body.append(`choices[${id}][]`, value))
    })
    try {
        const response = await fetch(props.routes.variantPreview, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } })
        const result = await response.json()
        if (!response.ok) throw new Error(result.message || props.labels.error)
        if (sequence !== previewSequence.value) return
        const nextKeys = new Set(result.variants.map((item) => item.key))
        Object.keys(variantValues).forEach((key) => { if (!nextKeys.has(key)) delete variantValues[key] })
        result.variants.forEach((item) => {
            if (!variantValues[item.key]) variantValues[item.key] = {
                price: legacyVariantValues[item.key]?.price || form.unit_price,
                sku: legacyVariantValues[item.key]?.sku || '',
                quantity: legacyVariantValues[item.key]?.quantity || '10',
                image: legacyVariantValues[item.key]?.image || '',
            }
        })
        variants.value = result.variants
    } catch (error) {
        if (sequence === previewSequence.value) asyncError.value = error.message || props.labels.error
    } finally {
        if (sequence === previewSequence.value) variantBusy.value = false
    }
}

watch(form, (value) => {
    const data = { form: { ...value, colors: [...value.colors] }, categoryIds: [...categoryIds.value], mainCategory: mainCategory.value,
        selectedAttributes: [...selectedAttributes.value], attributeChoices: attributeChoices.value, tags: tags.value, selectedRelated: selectedRelated.value,
        variantValues: { ...variantValues }, savedNotes: { ...savedNotes }, taxValues: taxValues.map((row) => ({ ...row })) }
    localStorage.setItem('tempdataproduct_physical', JSON.stringify(data))
    localStorage.setItem('tempload_physical', 'yes')
}, { deep: true })
watch([categoryIds, mainCategory, selectedAttributes, attributeChoices, tags, selectedRelated, savedNotes], () => {
    const current = localStorage.getItem('tempdataproduct_physical')
    let data = {}
    try { data = current ? JSON.parse(current) : {} } catch { data = {} }
    Object.assign(data, { categoryIds: [...categoryIds.value], mainCategory: mainCategory.value,
        selectedAttributes: [...selectedAttributes.value], attributeChoices: attributeChoices.value, tags: tags.value,
        selectedRelated: selectedRelated.value, variantValues: { ...variantValues }, savedNotes: { ...savedNotes }, taxValues: taxValues.map((row) => ({ ...row })) })
    localStorage.setItem('tempdataproduct_physical', JSON.stringify(data))
    localStorage.setItem('tempload_physical', 'yes')
}, { deep: true })
watch(taxValues, (values) => {
    const current = localStorage.getItem('tempdataproduct_physical')
    let data = {}
    try { data = current ? JSON.parse(current) : {} } catch { data = {} }
    data.taxValues = values.map((row) => ({ ...row }))
    localStorage.setItem('tempdataproduct_physical', JSON.stringify(data))
}, { deep: true })

function restoreDraft() {
    try {
        if (localStorage.getItem('tempload_physical') !== 'yes') return
        const saved = JSON.parse(localStorage.getItem('tempdataproduct_physical') || '{}')
        if (saved.form) Object.assign(form, saved.form)
        else {
            const oldFields = ['name','brand_id','unit','weight','min_qty','barcode','photos','thumbnail_img','video_provider','video_link','unit_price','date_range','discount','discount_type','current_stock','sku','external_link','external_link_btn','short_description','description','pdf','meta_title','meta_description','meta_img','refundable','refund_note_id','has_warranty','warranty_id','warranty_note_id','frequently_bought_selection_type','fq_bought_product_category_id','shipping_type','flat_shipping_cost','is_quantity_multiplied','low_stock_quantity','stock_visibility_state','cash_on_delivery','est_shipping_days']
            oldFields.forEach((key) => { if (Object.prototype.hasOwnProperty.call(saved, key)) form[key] = saved[key] })
            if (typeof saved['tags[]'] === 'string') tags.value = saved['tags[]'].split(',').filter(Boolean).map((value) => ({ value }))
            categoryIds.value = saved['category_ids[]'] || []
            mainCategory.value = saved.category_id || null
            form.colors = saved['colors[]'] || []
            form.colors_active = Boolean(saved.colors_active)
            selectedAttributes.value = saved['choice_attributes[]'] || []
            selectedAttributes.value.forEach((id) => {
                const oldValues = saved[`choice_options_${id}[]`] || []
                attributeChoices.value[id] = { values: [], selected: Array.isArray(oldValues) ? oldValues : [oldValues] }
            })
            Object.keys(saved).forEach((key) => {
                const match = key.match(/^(price|sku|qty|img)_(.+)$/)
                if (!match) return
                const [, field, variant] = match
                const fieldName = field === 'qty' ? 'quantity' : field === 'img' ? 'image' : field
                const variantKey = variant.replace(/\./g, '_')
                legacyVariantValues[variantKey] ||= { price: form.unit_price, sku: '', quantity: '10', image: '' }
                legacyVariantValues[variantKey][fieldName] = saved[key]
            })
        }
        categoryIds.value = saved.categoryIds || categoryIds.value
        mainCategory.value = saved.mainCategory || null
        selectedAttributes.value = saved.selectedAttributes || selectedAttributes.value
        attributeChoices.value = saved.attributeChoices || {}
        tags.value = saved.tags || []
        selectedRelated.value = saved.selectedRelated || []
        Object.assign(variantValues, saved.variantValues || {})
        Object.assign(savedNotes, saved.savedNotes || {})
        ;(saved.taxValues || []).forEach((row, index) => { if (taxValues[index]) Object.assign(taxValues[index], row) })
    } catch {
        localStorage.removeItem('tempdataproduct_physical')
        localStorage.removeItem('tempload_physical')
    }
}
if (props.mode === 'create') restoreDraft()
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-physical-product-create" aria-labelledby="bh-physical-product-title">
        <header class="bh-physical-product-create__heading">
            <div><p class="bh-kicker">SELLER WORKSPACE / PHYSICAL LISTING</p><h1 id="bh-physical-product-title">{{ pageTitle }}</h1><p>Set up the commercial, stock and discovery details for this listing.</p></div>
            <button v-if="mode === 'create'" class="bh-btn bh-btn--secondary" type="button" @click="resetDraft">{{ labels.clearTempdata }}</button>
        </header>
        <p v-if="Object.keys(errors).length" class="bh-physical-product-create__errors" role="alert"><strong>{{ labels.error }}</strong><span v-for="(messages, key) in errors" :key="key">{{ Array.isArray(messages) ? messages[0] : messages }}</span></p>
        <p v-if="asyncError" class="bh-physical-product-create__errors" role="alert">{{ asyncError }}</p>

        <form :action="routes.store" method="POST" enctype="multipart/form-data" id="choice_form" class="bh-physical-product-create__layout">
            <input type="hidden" name="_token" :value="csrf"><input type="hidden" name="added_by" value="seller">
            <template v-if="mode === 'edit'"><input type="hidden" name="_method" value="POST"><input type="hidden" name="id" :value="record.id"><input type="hidden" name="lang" :value="lang"></template>
            <input v-if="mode === 'edit'" type="hidden" name="slug" :value="form.slug">
            <nav v-if="mode === 'edit' && languages.length" class="bh-physical-product-create__languages" aria-label="Product language">
                <a v-for="language in languages" :key="language.code" :href="`${routes.edit}?lang=${encodeURIComponent(language.code)}`" :aria-current="language.code === lang ? 'page' : undefined">{{ language.name }}</a>
            </nav>
            <input v-for="id in categoryIds" :key="`category-${id}`" type="hidden" name="category_ids[]" :value="id">
            <input type="hidden" name="tags[]" :value="JSON.stringify(tags)">
            <input v-for="id in activeAttributeIds" :key="`attribute-${id}`" type="hidden" name="choice_no[]" :value="id">
            <template v-for="id in activeAttributeIds" :key="`choices-${id}`"><input v-for="value in attributeChoices[id]?.selected || []" :key="`${id}-${value}`" type="hidden" :name="`choice_options_${id}[]`" :value="value"></template>
            <input v-for="product in selectedRelated" :key="`related-${product.id}`" type="hidden" name="fq_bought_product_ids[]" :value="product.id">
            <input v-if="features.refund" type="hidden" name="refund_note_id" :value="form.refund_note_id">
            <input type="hidden" name="warranty_note_id" :value="form.warranty_note_id">
            <input v-for="tax in taxValues" :key="`tax-id-${tax.id}`" type="hidden" name="tax_id[]" :value="tax.id">
            <input v-for="tax in taxValues" :key="`tax-value-${tax.id}`" type="hidden" name="tax[]" :value="tax.value">
            <input v-for="tax in taxValues" :key="`tax-type-${tax.id}`" type="hidden" name="tax_type[]" :value="tax.type">

            <div class="bh-physical-product-create__main">
                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">01 / {{ labels.productInformation }}</p><h2>{{ labels.productInformation }}</h2></header>
                    <div class="bh-physical-product-create__grid">
                        <label class="bh-physical-product-create__wide"><span>{{ labels.name }} *</span><input v-model="form.name" name="name" type="text" maxlength="255" required><small v-if="errors.name">{{ errors.name }}</small></label>
                        <label><span>{{ labels.brand }}</span><select v-model="form.brand_id" name="brand_id"><option value="">{{ labels.selectBrand }}</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select></label>
                        <label><span>{{ labels.unit }} *</span><input v-model="form.unit" name="unit" :placeholder="labels.unitHint" required></label>
                        <label><span>{{ labels.weight }} ({{ labels.inKg }})</span><input v-model="form.weight" name="weight" type="number" min="0" step="0.01"></label>
                        <label><span>{{ labels.minimumQty }} *</span><input v-model="form.min_qty" name="min_qty" type="number" min="1" required></label>
                        <label class="bh-physical-product-create__wide"><span>{{ labels.tags }}</span><div class="bh-physical-product-create__tag-box"><span v-for="tag in tags" :key="tag.value" class="bh-physical-product-create__tag">{{ tag.value }}<button type="button" :aria-label="`${labels.remove} ${tag.value}`" @click="tags = tags.filter((item) => item.value !== tag.value)">×</button></span><input v-model="tagDraft" :placeholder="labels.tagHint" @keydown.enter.prevent="addTag" @keydown.,.prevent="addTag"></div></label>
                        <label v-if="features.barcode"><span>{{ labels.barcode }}</span><input v-model="form.barcode" name="barcode"></label>
                    </div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">02 / {{ labels.images }}</p><h2>{{ labels.images }}</h2></header>
                    <div class="bh-physical-product-create__grid">
                        <label><span>{{ labels.gallery }}</span><DigitalAssetPicker v-model="form.photos" name="photos" multiple accept="image/*" :initial-urls="imageUrls" :media-url="routes.media" :labels="labels" :csrf-token="csrf" /></label>
                        <label><span>{{ labels.thumbnail }}</span><DigitalAssetPicker v-model="form.thumbnail_img" name="thumbnail_img" accept="image/*" :initial-urls="imageUrls" :media-url="routes.media" :labels="labels" :csrf-token="csrf" /></label>
                    </div><p class="bh-physical-product-create__hint">{{ labels.galleryHint }} {{ labels.thumbnailHint }}</p>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">03 / {{ labels.videos }}</p><h2>{{ labels.videos }}</h2></header>
                    <div class="bh-physical-product-create__grid">
                        <label><span>{{ labels.videoProvider }}</span><select v-model="form.video_provider" name="video_provider"><option value="youtube">YouTube</option><option value="dailymotion">Dailymotion</option><option value="vimeo">Vimeo</option></select></label>
                        <label><span>{{ labels.videoLink }}</span><input v-model="form.video_link" name="video_link" type="url"></label>
                    </div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">04 / {{ labels.variation }}</p><h2>{{ labels.variation }}</h2></header>
                    <div class="bh-physical-product-create__grid">
                        <label class="bh-physical-product-create__toggle"><input v-model="form.colors_active" type="checkbox" name="colors_active" value="1"><span>{{ labels.colors }}</span></label>
                        <label><span>{{ labels.colors }}</span><select v-model="form.colors" name="colors[]" multiple :disabled="!form.colors_active"><option v-for="color in colors" :key="color.code" :value="color.code">{{ color.name }}</option></select></label>
                        <label class="bh-physical-product-create__wide"><span>{{ labels.attributes }}</span><select v-model="selectedAttributes" multiple><option v-for="attribute in attributes" :key="attribute.id" :value="attribute.id">{{ attribute.name }}</option></select><small>{{ labels.attributeHint }}</small></label>
                        <div v-for="id in selectedAttributes" :key="`attribute-choice-${id}`" class="bh-physical-product-create__choice">
                            <input type="text" :value="attributes.find((attribute) => Number(attribute.id) === Number(id))?.name" readonly :aria-label="labels.attributes">
                            <select v-model="attributeChoices[id].selected" multiple :aria-label="attributes.find((attribute) => Number(attribute.id) === Number(id))?.name"><option v-for="value in attributeChoices[id]?.values || []" :key="value" :value="value">{{ value }}</option></select>
                        </div>
                    </div>
                    <p v-if="variantBusy" class="bh-physical-product-create__hint" role="status">{{ labels.loading }}</p>
                    <div v-if="hasVariants" class="bh-physical-product-create__variant-table">
                        <table><caption class="bh-visually-hidden">{{ labels.variation }}</caption><thead><tr><th>{{ labels.variant }}</th><th>{{ labels.variantPrice }}</th><th>{{ labels.sku }}</th><th>{{ labels.quantity }}</th><th>{{ labels.photo }}</th></tr></thead>
                            <tbody><tr v-for="variant in variants" :key="variant.key"><th scope="row">{{ variant.name }}</th>
                                <td><input v-model="variantValues[variant.key].price" type="number" min="0" step="0.01" :name="`price_${variant.key}`" required></td>
                                <td><input v-model="variantValues[variant.key].sku" type="text" :name="`sku_${variant.key}`"></td>
                                <td><input v-model="variantValues[variant.key].quantity" type="number" min="0" step="1" :name="`qty_${variant.key}`" required></td>
                                <td><DigitalAssetPicker v-model="variantValues[variant.key].image" :name="`img_${variant.key}`" accept="image/*" :initial-urls="imageUrls" :media-url="routes.media" :labels="labels" :csrf-token="csrf" /></td>
                            </tr></tbody>
                        </table>
                    </div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">05 / {{ labels.priceStock }}</p><h2>{{ labels.priceStock }}</h2></header>
                    <div class="bh-physical-product-create__grid">
                        <label><span>{{ labels.unitPrice }} *</span><input v-model="form.unit_price" name="unit_price" type="number" min="0" step="0.01" required></label>
                        <label><span>{{ labels.discountRange }}</span><input v-model="form.date_range" name="date_range" type="text" :placeholder="`${labels.selectDate} · DD-MM-YYYY HH:mm:ss to DD-MM-YYYY HH:mm:ss`"></label>
                        <label><span>{{ labels.discount }} *</span><input v-model="form.discount" name="discount" type="number" min="0" step="0.01" required></label>
                        <label><span>{{ labels.discountType }}</span><select v-model="form.discount_type" name="discount_type"><option value="amount">{{ labels.flat }}</option><option value="percent">{{ labels.percent }}</option></select></label>
                        <label v-if="!hasVariants"><span>{{ labels.quantity }} *</span><input v-model="form.current_stock" name="current_stock" type="number" min="0" step="1" required></label>
                        <label v-if="!hasVariants"><span>{{ labels.sku }} *</span><input v-model="form.sku" name="sku" type="text" required @input="form.sku = form.sku.replace(/\s/g, '')" @blur="checkSku"><small v-if="skuMessage" role="status">{{ skuMessage }}</small></label>
                        <label v-if="features.externalLink"><span>{{ labels.externalLink }}</span><input v-model="form.external_link" name="external_link" type="url"><small>{{ labels.externalLinkHint }}</small></label>
                        <label v-if="features.externalLink"><span>{{ labels.externalButton }}</span><input v-model="form.external_link_btn" name="external_link_btn"><small>{{ labels.externalLinkHint }}</small></label>
                    </div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">06 / {{ labels.description }}</p><h2>{{ labels.description }}</h2></header>
                    <div class="bh-physical-product-create__grid"><label class="bh-physical-product-create__wide"><span>{{ labels.shortDescription }}</span><textarea v-model="form.short_description" name="short_description" rows="3" @input="form.meta_description = form.short_description"></textarea></label><label class="bh-physical-product-create__wide"><span>{{ labels.descriptionLabel }}</span><span class="bh-physical-product-create__editor-tools" role="group" :aria-label="labels.textFormatting"><button type="button" @mousedown.prevent @click="formatDescription('strong')">{{ labels.bold }}</button><button type="button" @mousedown.prevent @click="formatDescription('em')">{{ labels.italic }}</button><button type="button" @mousedown.prevent @click="formatDescription('ul')">{{ labels.bulletList }}</button></span><textarea id="product-description" v-model="form.description" name="description" rows="8"></textarea></label></div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">07 / {{ labels.pdfSpecification }}</p><h2>{{ labels.pdfSpecification }}</h2></header>
                    <DigitalAssetPicker v-model="form.pdf" name="pdf" accept=".pdf,application/pdf" :media-url="routes.media" :labels="labels" :csrf-token="csrf" />
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">08 / {{ labels.seo }}</p><h2>{{ labels.seo }}</h2></header>
                    <div class="bh-physical-product-create__grid"><label><span>{{ labels.metaTitle }}</span><input v-model="form.meta_title" name="meta_title"></label><label class="bh-physical-product-create__wide"><span>{{ labels.metaDescription }}</span><textarea v-model="form.meta_description" name="meta_description" rows="4"></textarea></label><label><span>{{ labels.metaImage }}</span><DigitalAssetPicker v-model="form.meta_img" name="meta_img" accept="image/*" :initial-urls="imageUrls" :media-url="routes.media" :labels="labels" :csrf-token="csrf" /></label><label v-if="mode === 'edit'"><span>{{ labels.slug }}</span><input v-model="form.slug" name="slug"></label></div>
                </article>

                <article v-if="features.refund" class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">09 / {{ labels.refund }}</p><h2>{{ labels.refund }}</h2></header>
                    <label class="bh-physical-product-create__toggle"><input v-model="form.refundable" type="checkbox" name="refundable" value="1"><span>{{ labels.refundable }}</span></label>
                    <div v-if="form.refundable" class="bh-physical-product-create__note"><p v-if="savedNotes.refund">{{ savedNotes.refund }}</p><button class="bh-btn bh-btn--secondary" type="button" @click="loadNotes('refund')">{{ labels.selectRefundNote }}</button></div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">10 / {{ labels.warranty }}</p><h2>{{ labels.warranty }}</h2></header>
                    <label class="bh-physical-product-create__toggle"><input v-model="form.has_warranty" type="checkbox" name="has_warranty" value="1"><span>{{ labels.hasWarranty }}</span></label>
                    <div v-if="form.has_warranty" class="bh-physical-product-create__grid"><label><span>{{ labels.selectWarranty }} *</span><select v-model="form.warranty_id" name="warranty_id" required><option value="">{{ labels.selectWarranty }}</option><option v-for="warranty in warranties" :key="warranty.id" :value="warranty.id">{{ warranty.name }}</option></select></label><div class="bh-physical-product-create__note"><p v-if="savedNotes.warranty">{{ savedNotes.warranty }}</p><button class="bh-btn bh-btn--secondary" type="button" @click="loadNotes('warranty')">{{ labels.selectWarrantyNote }}</button></div></div>
                </article>

                <article class="bh-physical-product-create__card">
                    <header><p class="bh-kicker">11 / {{ labels.frequentlyBought }}</p><h2>{{ labels.frequentlyBought }}</h2></header>
                    <fieldset class="bh-physical-product-create__radio-group"><legend>{{ labels.frequentlyBought }}</legend><label><input v-model="form.frequently_bought_selection_type" type="radio" name="frequently_bought_selection_type" value="product">{{ labels.selectProduct }}</label><label><input v-model="form.frequently_bought_selection_type" type="radio" name="frequently_bought_selection_type" value="category">{{ labels.selectCategory }}</label></fieldset>
                    <div v-if="form.frequently_bought_selection_type === 'product'" class="bh-physical-product-create__related">
                        <div class="bh-physical-product-create__related-search"><label><span>{{ labels.searchProducts }}</span><input v-model="relatedQuery" type="search" @keydown.enter.prevent="searchRelated"></label><label><span>{{ labels.category }}</span><select v-model="relatedCategory"><option value="">{{ labels.selectCategory }}</option><option v-for="category in categoryOptions" :key="category.id" :value="category.id">{{ category.displayName }}</option></select></label><button class="bh-btn bh-btn--secondary" type="button" :disabled="relatedBusy" @click="searchRelated">{{ relatedBusy ? labels.loading : labels.search }}</button></div>
                        <div v-if="relatedResults.length" class="bh-physical-product-create__related-results"><label v-for="product in relatedResults" :key="product.id"><input type="checkbox" :checked="selectedRelated.some((item) => Number(item.id) === Number(product.id))" @change="toggleRelated(product)"><span>{{ product.name }}<small>{{ product.price }}</small></span></label></div>
                        <ul v-if="selectedRelated.length" class="bh-physical-product-create__selected"><li v-for="product in selectedRelated" :key="product.id">{{ product.name }}<button type="button" :aria-label="`${labels.remove} ${product.name}`" @click="toggleRelated(product)">×</button></li></ul>
                        <p v-if="!relatedResults.length && !selectedRelated.length" class="bh-physical-product-create__hint">{{ labels.relatedHint }}</p>
                    </div>
                    <label v-else><span>{{ labels.category }} *</span><select v-model="form.fq_bought_product_category_id" name="fq_bought_product_category_id" required><option value="">{{ labels.selectCategory }}</option><option v-for="category in categoryOptions" :key="category.id" :value="category.id">{{ category.displayName }}</option></select></label>
                </article>
            </div>

            <aside class="bh-physical-product-create__side">
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">12 / {{ labels.productCategory }}</p><h2>{{ labels.productCategory }}</h2><small>{{ labels.categoryHelp }}</small></header>
                    <ul class="bh-category-tree"><CategoryTreeNode v-for="category in categories" :key="category.id" :item="category" :selected-ids="categoryIds" :main-category-id="mainCategory" :labels="labels" @toggle="toggleCategory" @select-main="selectMainCategory" /></ul>
                </article>
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">13 / {{ labels.shipping }}</p><h2>{{ labels.shipping }}</h2></header>
                    <template v-if="features.productShipping"><fieldset class="bh-physical-product-create__radio-group"><legend>{{ labels.shipping }}</legend><label><input v-model="form.shipping_type" name="shipping_type" type="radio" value="free">{{ labels.freeShipping }}</label><label><input v-model="form.shipping_type" name="shipping_type" type="radio" value="flat_rate">{{ labels.flatRate }}</label></fieldset><label v-if="form.shipping_type === 'flat_rate'"><span>{{ labels.shippingCost }} *</span><input v-model="form.flat_shipping_cost" name="flat_shipping_cost" type="number" min="0" step="0.01" required></label><label class="bh-physical-product-create__toggle"><input v-model="form.is_quantity_multiplied" name="is_quantity_multiplied" type="checkbox" value="1"><span>{{ labels.quantityMultiply }}</span></label></template>
                    <p v-else class="bh-physical-product-create__hint">{{ labels.adminShipping }}</p>
                </article>
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">14 / {{ labels.lowStock }}</p><h2>{{ labels.lowStock }}</h2></header><label><span>{{ labels.quantity }}</span><input v-model="form.low_stock_quantity" name="low_stock_quantity" type="number" min="0" step="1"></label></article>
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">15 / {{ labels.stockVisibility }}</p><h2>{{ labels.stockVisibility }}</h2></header><fieldset class="bh-physical-product-create__radio-group"><legend>{{ labels.stockVisibility }}</legend><label><input v-model="form.stock_visibility_state" type="radio" name="stock_visibility_state" value="quantity">{{ labels.showQuantity }}</label><label><input v-model="form.stock_visibility_state" type="radio" name="stock_visibility_state" value="text">{{ labels.showText }}</label><label><input v-model="form.stock_visibility_state" type="radio" name="stock_visibility_state" value="hide">{{ labels.hideStock }}</label></fieldset></article>
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">16 / {{ labels.cashDelivery }}</p><h2>{{ labels.cashDelivery }}</h2></header><label v-if="features.cashOnDelivery" class="bh-physical-product-create__toggle"><input v-model="form.cash_on_delivery" type="checkbox" name="cash_on_delivery" value="1"><span>{{ labels.status }}</span></label><p v-else class="bh-physical-product-create__hint">{{ labels.cashManaged }}</p></article>
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">17 / {{ labels.shippingEstimate }}</p><h2>{{ labels.shippingEstimate }}</h2></header><label><span>{{ labels.shippingDays }}</span><span class="bh-physical-product-create__days"><input v-model="form.est_shipping_days" name="est_shipping_days" type="number" min="1" step="1"><b>{{ labels.days }}</b></span></label></article>
                <article class="bh-physical-product-create__card"><header><p class="bh-kicker">18 / {{ labels.tax }}</p><h2>{{ labels.tax }}</h2></header><div v-for="(tax, index) in taxes" :key="tax.id" class="bh-physical-product-create__tax"><strong>{{ tax.name }}</strong><label><span>{{ labels.tax }}</span><input v-model="taxValues[index].value" type="number" min="0" step="0.01"></label><label><span>{{ labels.taxType }}</span><select v-model="taxValues[index].type"><option value="amount">{{ labels.flat }}</option><option value="percent">{{ labels.percent }}</option></select></label></div></article>
                <footer><button class="bh-btn bh-btn--primary" type="submit" name="button" value="publish">{{ mode === 'edit' ? labels.updateProduct : labels.uploadProduct }}</button></footer>
            </aside>
        </form>

        <dialog ref="notesDialog" class="bh-physical-product-create__notes" :aria-label="labels.selectNote">
            <header><h2>{{ noteType === 'refund' ? labels.selectRefundNote : labels.selectWarrantyNote }}</h2><button class="bh-btn bh-btn--secondary" type="button" @click="notesDialog?.close()">{{ labels.close }}</button></header>
            <p v-if="notesBusy" role="status">{{ labels.loading }}</p><p v-if="notesError" role="alert">{{ notesError }}</p>
            <p v-if="!notesBusy && !notes.length && !notesError">{{ labels.noNotes }}</p>
            <div class="bh-physical-product-create__note-options"><button v-for="note in notes" :key="note.id" type="button" @click="chooseNote(note)">{{ note.description }}</button></div>
        </dialog>
    </section>
</template>

