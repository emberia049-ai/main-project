<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'
import DigitalAssetPicker from '../../../Components/Seller/DigitalAssetPicker.vue'
import CategoryTreeNode from '../../../Components/Seller/CategoryTreeNode.vue'

defineOptions({ layout: SellerLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' }, sellerContext: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true }, mode: { type: String, required: true },
    categories: { type: Array, default: () => [] }, taxes: { type: Array, default: () => [] },
    record: { type: Object, default: null }, imageUrls: { type: Object, default: () => ({}) },
    relatedProducts: { type: Array, default: () => [] }, features: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) }, lang: { type: String, default: '' }, languages: { type: Array, default: () => [] },
})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const editing = computed(() => props.mode === 'edit')
const action = computed(() => editing.value ? `${props.routes.updateBase}/${props.record.id}` : props.routes.store)
const errors = computed(() => page.props.errors || {})
const selectedCategories = ref((props.record?.categoryIds || []).map(Number))
const mainCategoryId = ref(props.record?.mainCategoryId || null)
const tags = ref([...(props.record?.tags || [])])
const tagDraft = ref('')
const selectedProducts = ref([...(props.relatedProducts || [])])
const relatedChoice = ref(props.record?.selectionType || 'product')
const relatedCategory = ref(props.record?.selectedRelatedCategory || '')
const relatedCategoryFilter = ref('')
const relatedSearch = ref('')
const relatedResults = ref([])
const relatedBusy = ref(false)
const taxRows = reactive(props.taxes.map((tax) => ({ ...tax })))
const formState = reactive({
    name: props.record?.name || '', slug: props.record?.slug || '', fileName: props.record?.fileName || '',
    photos: props.record?.photos || '', thumbnail: props.record?.thumbnail || '', metaTitle: props.record?.metaTitle || '',
    metaDescription: props.record?.metaDescription || '', metaImage: props.record?.metaImage || '', unitPrice: props.record?.unitPrice ?? '',
    dateRange: props.record?.dateRange || '', discount: props.record?.discount ?? 0,
    discountType: props.record?.discountType || 'amount', description: props.record?.description || '',
})

function toggleCategory(id, checked) {
    const key = Number(id)
    selectedCategories.value = checked
        ? [...new Set([...selectedCategories.value, key])]
        : selectedCategories.value.filter((value) => value !== key)
    if (!checked && Number(mainCategoryId.value) === key) mainCategoryId.value = selectedCategories.value[0] || null
}

function selectMainCategory(id) {
    mainCategoryId.value = Number(id)
    if (!selectedCategories.value.includes(Number(id))) selectedCategories.value.push(Number(id))
}

function addTag() {
    const tag = tagDraft.value.trim()
    if (tag && !tags.value.includes(tag)) tags.value.push(tag)
    tagDraft.value = ''
}

function clearDraft() {
    localStorage.removeItem('tempdataproduct_digital')
    localStorage.removeItem('tempload_digital')
    window.location.reload()
}

async function searchRelated() {
    relatedBusy.value = true
    try {
        const query = new URLSearchParams({ search: relatedSearch.value, category: relatedCategoryFilter.value, product_id: String(props.record?.id || '') })
        const response = await fetch(`${props.routes.relatedSearch}?${query}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!response.ok) throw new Error(props.labels.error)
        relatedResults.value = await response.json()
    } finally {
        relatedBusy.value = false
    }
}

function toggleRelated(product) {
    const exists = selectedProducts.value.some((item) => Number(item.id) === Number(product.id))
    selectedProducts.value = exists ? selectedProducts.value.filter((item) => Number(item.id) !== Number(product.id)) : [...selectedProducts.value, product]
}

const serializedTags = computed(() => JSON.stringify(tags.value.map((value) => ({ value }))))
function flattenCategories(nodes, depth = 0) {
    return nodes.flatMap((node) => [{ ...node, displayName: `${'　'.repeat(depth)}${depth ? '└ ' : ''}${node.name}` }, ...flattenCategories(node.children || [], depth + 1)])
}
const flatCategories = computed(() => flattenCategories(props.categories))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-digital-form" aria-labelledby="bh-digital-form-title">
        <header class="bh-digital-form__heading">
            <div><p class="bh-kicker">{{ labels.digitalProducts }}</p><h1 id="bh-digital-form-title">{{ pageTitle }}</h1></div>
            <button v-if="!editing" type="button" class="bh-btn bh-btn--secondary" @click="clearDraft">{{ labels.clearTempdata }}</button>
        </header>
        <nav v-if="editing && languages.length > 1" class="bh-digital-form__languages" :aria-label="labels.selectLanguage"><a v-for="language in languages" :key="language.code" :href="`${routes.editBase}/${record.id}/edit?lang=${encodeURIComponent(language.code)}`" :aria-current="language.code === lang ? 'page' : undefined">{{ language.name }}</a></nav>
        <p v-if="Object.keys(errors).length" class="bh-digital-form__errors" role="alert"><strong>{{ labels.error }}</strong><span v-for="(message, key) in errors" :key="key">{{ message }}</span></p>

        <form class="bh-digital-form__layout" :action="action" method="POST">
            <input type="hidden" name="_token" :value="csrfToken">
            <input v-if="editing" type="hidden" name="_method" value="POST">
            <input v-if="editing" type="hidden" name="id" :value="record.id">
            <input type="hidden" name="lang" :value="lang">
            <input type="hidden" name="added_by" value="seller">
            <input type="hidden" name="digital" value="1">
            <input type="hidden" name="tags[]" :value="serializedTags">
            <input v-for="id in selectedCategories" :key="id" type="hidden" name="category_ids[]" :value="id">
            <input v-for="product in selectedProducts" :key="product.id" type="hidden" name="fq_bought_product_ids[]" :value="product.id">
            <input v-for="tax in taxRows" :key="`tax-id-${tax.id}`" type="hidden" name="tax_id[]" :value="tax.id">
            <input v-for="tax in taxRows" :key="`tax-value-${tax.id}`" type="hidden" name="tax[]" :value="tax.amount">
            <input v-for="tax in taxRows" :key="`tax-type-${tax.id}`" type="hidden" name="tax_type[]" :value="tax.type">

            <div class="bh-digital-form__main">
                <article class="bh-digital-form__card">
                    <header><p class="bh-kicker">01 / {{ labels.general }}</p><h2>{{ labels.general }}</h2></header>
                    <div class="bh-digital-form__grid">
                        <label class="bh-digital-form__wide"><span>{{ labels.name }} *</span><input v-model="formState.name" name="name" type="text" maxlength="255" required></label>
                        <label><span>{{ labels.productFile }}</span><DigitalAssetPicker v-model="formState.fileName" name="file_name" :media-url="routes.media" :initial-urls="imageUrls" :labels="labels" :csrf-token="csrfToken" /></label>
                        <label><span>{{ labels.tags }}</span><div class="bh-digital-form__tag-box"><span v-for="tag in tags" :key="tag" class="bh-digital-form__tag">{{ tag }}<button type="button" :aria-label="`${labels.remove} ${tag}`" @click="tags = tags.filter((item) => item !== tag)">×</button></span><input v-model="tagDraft" type="text" :placeholder="labels.tagHint" @keydown.enter.prevent="addTag" @keydown.,.prevent="addTag"></div></label>
                    </div>
                </article>

                <article class="bh-digital-form__card">
                    <header><p class="bh-kicker">02 / {{ labels.images }}</p><h2>{{ labels.images }}</h2></header>
                    <div class="bh-digital-form__grid">
                        <label><span>{{ labels.gallery }}</span><DigitalAssetPicker v-model="formState.photos" name="photos" multiple accept="image/*" :media-url="routes.media" :initial-urls="imageUrls" :labels="labels" :csrf-token="csrfToken" /></label>
                        <label><span>{{ labels.thumbnail }}</span><DigitalAssetPicker v-model="formState.thumbnail" name="thumbnail_img" accept="image/*" :media-url="routes.media" :initial-urls="imageUrls" :labels="labels" :csrf-token="csrfToken" /></label>
                    </div>
                </article>

                <article class="bh-digital-form__card">
                    <header><p class="bh-kicker">03 / {{ labels.meta }}</p><h2>{{ labels.meta }}</h2></header>
                    <div class="bh-digital-form__grid">
                        <label><span>{{ labels.metaTitle }}</span><input v-model="formState.metaTitle" name="meta_title" type="text" maxlength="255"></label>
                        <label class="bh-digital-form__wide"><span>{{ labels.metaDescription }}</span><textarea v-model="formState.metaDescription" name="meta_description" rows="3"></textarea></label>
                        <label><span>{{ labels.metaImage }}</span><DigitalAssetPicker v-model="formState.metaImage" name="meta_img" accept="image/*" :media-url="routes.media" :initial-urls="imageUrls" :labels="labels" :csrf-token="csrfToken" /></label>
                        <label v-if="editing"><span>{{ labels.slug }}</span><input v-model="formState.slug" name="slug" type="text"></label>
                    </div>
                </article>

                <article class="bh-digital-form__card">
                    <header><p class="bh-kicker">04 / {{ labels.price }}</p><h2>{{ labels.price }}</h2></header>
                    <div class="bh-digital-form__grid">
                        <label><span>{{ labels.unitPrice }} *</span><input v-model="formState.unitPrice" name="unit_price" type="number" min="0.01" step="0.01" required></label>
                        <label><span>{{ labels.discountRange }}</span><input v-model="formState.dateRange" name="date_range" type="text" :placeholder="labels.selectDate" autocomplete="off"></label>
                        <label><span>{{ labels.discount }} *</span><input v-model="formState.discount" name="discount" type="number" min="0" step="0.01" required></label>
                        <label><span>{{ labels.discountType }}</span><select v-model="formState.discountType" name="discount_type"><option value="amount">{{ labels.flat }}</option><option value="percent">{{ labels.percent }}</option></select></label>
                    </div>
                    <div v-if="taxRows.length" class="bh-digital-form__taxes"><h3>{{ labels.tax }}</h3><div v-for="tax in taxRows" :key="tax.id" class="bh-digital-form__tax-row"><strong>{{ tax.name }}</strong><input v-model="tax.amount" type="number" min="0" step="0.01" :aria-label="`${labels.tax}: ${tax.name}`" required><select v-model="tax.type" :aria-label="`${labels.tax} ${tax.name} ${labels.discountType}`"><option value="amount">{{ labels.flat }}</option><option value="percent">{{ labels.percent }}</option></select></div></div>
                </article>

                <article class="bh-digital-form__card">
                    <header><p class="bh-kicker">05 / {{ labels.description }}</p><h2>{{ labels.description }}</h2></header>
                    <textarea v-model="formState.description" name="description" rows="8"></textarea>
                </article>

                <article class="bh-digital-form__card">
                    <header><p class="bh-kicker">06 / {{ labels.frequentlyBought }}</p><h2>{{ labels.frequentlyBought }}</h2></header>
                    <fieldset class="bh-digital-form__radio-group"><legend>{{ labels.frequentlyBought }}</legend><label><input v-model="relatedChoice" type="radio" name="frequently_bought_selection_type" value="product">{{ labels.selectProduct }}</label><label><input v-model="relatedChoice" type="radio" name="frequently_bought_selection_type" value="category">{{ labels.selectCategory }}</label></fieldset>
                        <div v-if="relatedChoice === 'product'" class="bh-related-products">
                        <div class="bh-related-products__search"><label><span>{{ labels.searchProducts }}</span><input v-model="relatedSearch" type="search" @keydown.enter.prevent="searchRelated"></label><label><span>{{ labels.category }}</span><select v-model="relatedCategoryFilter"><option value="">{{ labels.allProducts }}</option><option v-for="category in flatCategories" :key="category.id" :value="category.id">{{ category.displayName }}</option></select></label><button class="bh-btn bh-btn--secondary" type="button" :disabled="relatedBusy" @click="searchRelated">{{ relatedBusy ? labels.search : labels.searchProducts }}</button></div>
                        <ul v-if="relatedResults.length" class="bh-related-products__results"><li v-for="product in relatedResults" :key="product.id"><label><input type="checkbox" :checked="selectedProducts.some((item) => Number(item.id) === Number(product.id))" @change="toggleRelated(product)"><span>{{ product.name }} <small>{{ product.category }} · {{ product.price }}</small></span></label></li></ul>
                        <div v-if="selectedProducts.length" class="bh-related-products__selected"><h3>{{ labels.selectProduct }}</h3><div v-for="product in selectedProducts" :key="`selected-${product.id}`" class="bh-related-products__item"><span>{{ product.name }} <small>{{ product.price }}</small></span><button type="button" class="bh-btn bh-btn--secondary" @click="toggleRelated(product)">{{ labels.remove }}</button></div></div>
                    </div>
                    <label v-else><span>{{ labels.relatedCategory }}</span><select v-model="relatedCategory" name="fq_bought_product_category_id"><option value="">{{ labels.selectCategory }}</option><option v-for="category in flatCategories" :key="category.id" :value="category.id">{{ category.displayName }}</option></select></label>
                </article>
            </div>

            <aside class="bh-digital-form__sidebar bh-digital-form__card">
                <header><p class="bh-kicker">07 / {{ labels.categoryTree }}</p><h2>{{ labels.categoryTree }}</h2></header>
                <p v-if="errors.category_ids || errors.category_id" class="bh-digital-form__field-error" role="alert">{{ labels.categoryRequired }} {{ errors.category_ids || errors.category_id }}</p>
                <ul class="bh-category-tree"><CategoryTreeNode v-for="category in categories" :key="category.id" :item="category" :selected-ids="selectedCategories" :main-category-id="mainCategoryId" :labels="labels" @toggle="toggleCategory" @select-main="selectMainCategory" /></ul>
                <footer><a class="bh-btn bh-btn--secondary" :href="routes.digitalIndex">{{ labels.cancel }}</a><button class="bh-btn bh-btn--primary" type="submit">{{ editing ? labels.update : labels.save }}</button></footer>
            </aside>
        </form>
    </section>
</template>
