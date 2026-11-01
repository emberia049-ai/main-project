<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    isEdit: { type: Boolean, default: false },
    product: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    lang: { type: String, default: 'en' },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const name = ref(props.product?.name || '')
const categoryId = ref(props.product?.categoryId || '')
const brandId = ref(props.product?.brandId || '')
const unit = ref(props.product?.unit || '')
const condition = ref(props.product?.condition || 'new')
const location = ref(props.product?.location || '')
const unitPrice = ref(props.product?.unitPrice || '')
const description = ref(props.product?.description || '')
const tags = ref(props.product?.tags || '')
const isSubmitting = ref(false)
const errorMessage = ref('')

function submitForm() {
    isSubmitting.value = true
    errorMessage.value = ''

    const payload = {
        name: name.value,
        category_id: categoryId.value,
        brand_id: brandId.value || null,
        unit: unit.value,
        conditon: condition.value,
        location: location.value,
        unit_price: unitPrice.value,
        description: description.value,
        tags: [JSON.stringify(tags.value.split(',').map(t => ({ value: t.trim() })).filter(t => t.value))],
        added_by: 'customer',
        lang: props.lang,
    }

    if (props.isEdit) {
        payload._method = 'PATCH'
    }

    router.post(props.routes.submit, payload, {
        preserveScroll: true,
        onError: () => {
            errorMessage.value = props.labels.submitError || 'An error occurred while saving the product.'
        },
        onFinish: () => {
            isSubmitting.value = false
        },
    })
}
</script>

<template>
    <Head :title="pageTitle" />

    <section class="bh-product-form" aria-labelledby="bh-form-title">
        <header class="bh-card bh-header">
            <div>
                <p class="bh-eyebrow">{{ labels.customerWorkspace }}</p>
                <h1 id="bh-form-title" class="bh-heading">{{ pageTitle }}</h1>
            </div>
            <div class="bh-header-actions">
                <Link :href="routes.index" class="bh-btn bh-btn--outline">
                    &larr; {{ labels.backToProducts }}
                </Link>
            </div>
        </header>

        <div v-if="errorMessage" class="bh-alert bh-alert--danger">
            {{ errorMessage }}
        </div>

        <form @submit.prevent="submitForm" class="bh-form">
            <!-- General Info Card -->
            <div class="bh-card bh-form-section">
                <h2 class="bh-subheading">{{ labels.generalInfo }}</h2>

                <div class="bh-field">
                    <label for="product-name">{{ labels.productName }} *</label>
                    <input
                        id="product-name"
                        v-model="name"
                        type="text"
                        required
                        class="bh-input"
                        :placeholder="labels.productName"
                    />
                </div>

                <div class="bh-form-grid">
                    <div class="bh-field">
                        <label for="product-category">{{ labels.category }} *</label>
                        <select id="product-category" v-model="categoryId" required class="bh-input">
                            <option value="">{{ labels.selectCategory }}</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">
                                {{ c.name }}
                            </option>
                        </select>
                    </div>

                    <div class="bh-field">
                        <label for="product-brand">{{ labels.brand }}</label>
                        <select id="product-brand" v-model="brandId" class="bh-input">
                            <option value="">{{ labels.selectBrand }}</option>
                            <option v-for="b in brands" :key="b.id" :value="b.id">
                                {{ b.name }}
                            </option>
                        </select>
                    </div>

                    <div class="bh-field">
                        <label for="product-unit">{{ labels.unit }} *</label>
                        <input
                            id="product-unit"
                            v-model="unit"
                            type="text"
                            required
                            class="bh-input"
                            placeholder="pc, kg, set"
                        />
                    </div>

                    <div class="bh-field">
                        <label for="product-condition">{{ labels.condition }} *</label>
                        <select id="product-condition" v-model="condition" required class="bh-input">
                            <option value="new">{{ labels.conditionNew }}</option>
                            <option value="used">{{ labels.conditionUsed }}</option>
                        </select>
                    </div>
                </div>

                <div class="bh-form-grid">
                    <div class="bh-field">
                        <label for="product-location">{{ labels.location }} *</label>
                        <input
                            id="product-location"
                            v-model="location"
                            type="text"
                            required
                            class="bh-input"
                            :placeholder="labels.location"
                        />
                    </div>

                    <div class="bh-field">
                        <label for="product-price">{{ labels.unitPrice }} *</label>
                        <input
                            id="product-price"
                            v-model="unitPrice"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="bh-input"
                            placeholder="0.00"
                        />
                    </div>
                </div>

                <div class="bh-field">
                    <label for="product-tags">{{ labels.tags }}</label>
                    <input
                        id="product-tags"
                        v-model="tags"
                        type="text"
                        class="bh-input"
                        :placeholder="labels.tagsHelp"
                    />
                    <span class="bh-field-help">{{ labels.tagsHelp }}</span>
                </div>

                <div class="bh-field">
                    <label for="product-description">{{ labels.description }}</label>
                    <textarea
                        id="product-description"
                        v-model="description"
                        rows="5"
                        class="bh-input"
                        :placeholder="labels.description"
                    ></textarea>
                </div>

                <div class="bh-form-footer">
                    <Link :href="routes.index" class="bh-btn bh-btn--outline">
                        {{ labels.cancel }}
                    </Link>
                    <button type="submit" class="bh-btn bh-btn--primary" :disabled="isSubmitting">
                        {{ isSubmitting ? '...' : (isEdit ? labels.updateProduct : labels.saveProduct) }}
                    </button>
                </div>
            </div>
        </form>
    </section>
</template>

<style scoped>
.bh-product-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.bh-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding: 1.5rem;
}
.bh-eyebrow {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-brand-berry, #a91560);
    margin-bottom: 0.25rem;
    text-transform: uppercase;
}
.bh-header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}
.bh-alert {
    padding: 1rem 1.25rem;
    border-radius: 4px;
    font-size: 0.875rem;
    font-weight: 500;
}
.bh-alert--danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.bh-form-section {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}
.bh-subheading {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 0;
}
.bh-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1.25rem;
}
.bh-field {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}
.bh-field label {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--color-brand-navy, #13263c);
}
.bh-input {
    width: 100%;
    padding: 0.625rem 0.75rem;
    border: 1px solid var(--color-slate-light, #d1d8e0);
    border-radius: 4px;
    font-size: 0.875rem;
    font-family: inherit;
}
.bh-input:focus {
    outline: none;
    border-color: var(--color-brand-berry, #a91560);
}
.bh-field-help {
    font-size: 0.75rem;
    color: var(--color-slate, #627592);
}
.bh-form-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    margin-top: 1rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--color-slate-light, #e2e8f0);
}
.bh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.5rem 1.25rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    border: 1px solid transparent;
    transition: background 0.15s ease-in-out;
}
.bh-btn--primary {
    background: var(--color-brand-berry, #a91560);
    color: #ffffff;
}
.bh-btn--primary:hover {
    background: #8e1251;
}
.bh-btn--outline {
    background: transparent;
    border-color: var(--color-slate-light, #d1d8e0);
    color: var(--color-brand-navy, #13263c);
}
.bh-btn--outline:hover {
    background: var(--color-canvas, #f5f7f9);
}
</style>

