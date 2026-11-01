<script setup>
import { computed, nextTick, ref, watch } from 'vue'

const props = defineProps({
    productId: { type: [Number, String], default: null },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const emit = defineEmits(['close', 'cart-added'])
const dialog = ref(null)
const product = ref(null)
const selectedOptions = ref({})
const selectedColor = ref('')
const quantity = ref(1)
const currentImage = ref('')
const variant = ref(null)
const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const requestVersion = ref(0)
const shareMessage = ref('')
let loadVersion = 0
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

const maxQuantity = computed(() => Math.max(0, Number(variant.value?.max_limit ?? product.value?.totalStock ?? 0)))
const canSubmit = computed(() => Boolean(product.value?.showCart && !product.value?.externalUrl && !loading.value && !submitting.value && (product.value.digital || variant.value?.in_stock === 1) && quantity.value >= (product.value?.minQuantity || 1) && (!maxQuantity.value || quantity.value <= maxQuantity.value)))

function selectionBody() {
    const body = new URLSearchParams({ _token: csrfToken, id: String(product.value.id), quantity: String(quantity.value) })
    Object.entries(selectedOptions.value).forEach(([attributeId, value]) => body.set(`attribute_id_${attributeId}`, value))
    if (selectedColor.value) body.set('color', selectedColor.value)
    return body
}

function priceText(markup) {
    return new DOMParser().parseFromString(String(markup || ''), 'text/html').body.textContent.trim()
}

async function refreshVariant() {
    if (!product.value || product.value.digital) {
        variant.value = null
        return
    }
    const version = ++requestVersion.value
    loading.value = true
    error.value = ''
    try {
        const response = await fetch(props.routes.variantPrice, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
            body: selectionBody(),
        })
        if (!response.ok) throw new Error('variant')
        const result = await response.json()
        if (version !== requestVersion.value) return
        variant.value = result
        if (result.max_limit > 0) quantity.value = Math.min(Math.max(quantity.value, product.value.minQuantity), result.max_limit)
        if (result.in_stock !== 1) error.value = props.labels.outOfStock
    } catch {
        if (version === requestVersion.value) error.value = props.labels.variantUnavailable
    } finally {
        if (version === requestVersion.value) loading.value = false
    }
}

async function loadProduct(id) {
    if (!id) return
    const version = ++loadVersion
    loading.value = true
    error.value = ''
    product.value = null
    variant.value = null
    try {
        const response = await fetch(props.routes.cartShowModal, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
            body: new URLSearchParams({ _token: csrfToken, id: String(id) }),
        })
        if (!response.ok) throw new Error('product')
        const result = await response.json()
        if (version !== loadVersion) return
        product.value = result
        shareMessage.value = ''
        selectedOptions.value = Object.fromEntries(product.value.choices.map((choice) => [choice.attributeId, choice.values[0] || '']))
        selectedColor.value = product.value.colors[0]?.value || ''
        quantity.value = product.value.minQuantity || 1
        currentImage.value = product.value.photos[0] || product.value.imageUrl
        await nextTick()
        if (!dialog.value?.open) dialog.value?.showModal()
        await refreshVariant()
    } catch {
        if (version !== loadVersion) return
        error.value = props.labels.quickViewUnavailable
        await nextTick()
        if (!dialog.value?.open) dialog.value?.showModal()
    } finally {
        if (version === loadVersion) loading.value = false
    }
}

async function submitCart(buyNow = false) {
    if (!product.value?.showCart) {
        error.value = props.labels.customerForCart
        return
    }
    if (!canSubmit.value) {
        error.value ||= props.labels.chooseOptions
        return
    }
    submitting.value = true
    error.value = ''
    try {
        const response = await fetch(props.routes.cartAdd, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
            body: selectionBody(),
        })
        if (!response.ok) throw new Error('cart')
        const result = await response.json()
        if (Number(result.status) !== 1) {
            error.value = new DOMParser().parseFromString(String(result.modal_view || ''), 'text/html').body.textContent.trim() || props.labels.cartFailed
            return
        }
        emit('cart-added', Number(result.cart_count || 0))
        if (buyNow) window.location.assign(props.routes.cart)
        else error.value = props.labels.addedToCart
    } catch {
        error.value = props.labels.cartFailed
    } finally {
        submitting.value = false
    }
}

async function shareProduct() {
    if (!product.value?.href) return
    shareMessage.value = ''
    try {
        if (navigator.share) {
            await navigator.share({ title: product.value.name, url: product.value.href })
            return
        }
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(product.value.href)
        } else {
            const input = document.createElement('textarea')
            input.value = product.value.href
            input.setAttribute('readonly', '')
            input.style.position = 'fixed'
            input.style.opacity = '0'
            document.body.appendChild(input)
            input.select()
            const copied = document.execCommand('copy')
            input.remove()
            if (!copied) throw new Error('copy')
        }
        shareMessage.value = props.labels.linkCopied
    } catch (reason) {
        if (reason?.name !== 'AbortError') shareMessage.value = props.labels.shareFailed
    }
}

function close() {
    loadVersion++
    requestVersion.value++
    dialog.value?.close()
    emit('close')
}

watch(() => props.productId, (id) => {
    if (id) loadProduct(id)
}, { immediate: true })
</script>

<template>
    <dialog ref="dialog" class="bh-quick-view" aria-labelledby="bh-quick-view-title" @cancel.prevent="close" @click.self="close">
        <header class="bh-quick-view__head">
            <h2 id="bh-quick-view-title">{{ product?.name || labels.quickView }}</h2>
            <button type="button" :aria-label="labels.close" @click="close">×</button>
        </header>
        <div v-if="loading && !product" class="bh-quick-view__loading" role="status">{{ labels.loading }}</div>
        <div v-else-if="product" class="bh-quick-view__content">
            <div class="bh-quick-view__gallery">
                <img class="bh-quick-view__main-image" :src="currentImage || product.imageUrl" :alt="product.name">
                <div v-if="product.photos.length > 1" class="bh-quick-view__thumbnails" :aria-label="labels.productImages">
                    <button v-for="(photo, index) in product.photos" :key="`${photo}-${index}`" type="button" :aria-label="`${labels.showImage} ${index + 1}`" :aria-pressed="currentImage === photo" @click="currentImage = photo"><img :src="photo" alt="" loading="lazy"></button>
                </div>
            </div>
            <section class="bh-quick-view__details">
                <p v-if="product.unit" class="bh-quick-view__unit">{{ product.unit }}</p>
                <p v-if="product.description" class="bh-quick-view__description">{{ product.description }}</p>
                <div class="bh-quick-view__provenance">
                    <a v-if="product.brand" :href="product.brand.href"><span>{{ labels.brand }}</span><strong>{{ product.brand.name }}</strong></a>
                    <a v-if="product.seller" :href="product.seller.href"><img v-if="product.seller.logoUrl" :src="product.seller.logoUrl" alt="" loading="lazy"><span>{{ labels.seller }}</span><strong>{{ product.seller.name }}</strong></a>
                    <a v-if="product.reviewCount > 0" :href="`${product.href}#reviews`"><span>{{ labels.rating }}</span><strong>{{ product.rating.toFixed(1) }} · {{ product.reviewCount }} {{ labels.reviews }}</strong></a>
                    <div v-if="product.refund"><span>{{ labels.refundInfo }}</span><strong>{{ product.refund.refundable ? labels.refundable : labels.notRefundable }}</strong><a :href="product.refund.policyUrl" target="_blank" rel="noopener">{{ labels.viewPolicy }}</a></div>
                </div>
                <p v-if="product.refund?.note" class="bh-quick-view__refund-note">{{ product.refund.note }}</p>
                <section v-if="product.reviews.length" class="bh-quick-view__reviews" aria-labelledby="bh-quick-view-reviews-title">
                    <h3 id="bh-quick-view-reviews-title">{{ labels.recentReviews }}</h3>
                    <article v-for="(review, index) in product.reviews" :key="`${review.reviewer}-${review.date}-${index}`">
                        <div><strong>{{ review.reviewer }}</strong><span>{{ review.rating }}/5 · {{ review.date }}</span></div>
                        <p>{{ review.comment }}</p>
                    </article>
                </section>
                <p class="bh-quick-view__price"><strong>{{ variant ? priceText(variant.price) : product.price }}</strong><span v-if="loading">{{ labels.updatingPrice }}</span></p>
                <fieldset v-for="choice in product.choices" :key="choice.attributeId" class="bh-quick-view__choice">
                    <legend>{{ choice.name }}</legend>
                    <label v-for="value in choice.values" :key="value" :class="{ 'is-selected': selectedOptions[choice.attributeId] === value }">
                        <input v-model="selectedOptions[choice.attributeId]" type="radio" :name="`attribute_id_${choice.attributeId}`" :value="value" @change="refreshVariant">
                        <span>{{ value }}</span>
                    </label>
                </fieldset>
                <fieldset v-if="product.colors.length" class="bh-quick-view__choice">
                    <legend>{{ labels.color }}</legend>
                    <label v-for="color in product.colors" :key="color.value" :class="{ 'is-selected': selectedColor === color.value }">
                        <input v-model="selectedColor" type="radio" name="quick-view-color" :value="color.value" :aria-label="color.name" @change="refreshVariant">
                        <span class="bh-quick-view__swatch" :style="{ '--bh-quick-view-swatch': color.hex }">{{ color.name }}</span>
                    </label>
                </fieldset>
                <label v-if="!product.digital" class="bh-quick-view__quantity">
                    <span>{{ labels.quantity }}</span>
                    <input v-model.number="quantity" type="number" :min="product.minQuantity" :max="maxQuantity || undefined" step="1" @change="refreshVariant">
                </label>
                <p v-if="variant && product.stockVisibility === 'quantity'" class="bh-quick-view__stock">{{ labels.available }}: {{ variant.quantity }}</p>
                <p v-else-if="variant" class="bh-quick-view__stock">{{ variant.in_stock ? labels.inStock : labels.outOfStock }}</p>
                <p v-if="error" class="bh-quick-view__message" :class="{ 'is-success': error === labels.addedToCart }" role="status" aria-live="polite">{{ error }}</p>
                <p v-if="shareMessage" class="bh-quick-view__share-message" role="status" aria-live="polite">{{ shareMessage }}</p>
                <div v-if="product.externalUrl" class="bh-quick-view__actions"><a class="bh-quick-view__primary" :href="product.externalUrl" target="_blank" rel="noopener">{{ product.externalLabel || labels.visitSeller }}</a></div>
                <div v-else-if="product.showCart" class="bh-quick-view__actions">
                    <button class="bh-quick-view__primary" type="button" :disabled="!canSubmit" :aria-busy="submitting" @click="submitCart(false)">{{ submitting ? labels.working : labels.addToCart }}</button>
                    <button class="bh-quick-view__secondary" type="button" :disabled="!canSubmit" :aria-busy="submitting" @click="submitCart(true)">{{ labels.buyNow }}</button>
                </div>
                <p v-else class="bh-quick-view__message">{{ labels.customerForCart }}</p>
                <button class="bh-quick-view__share" type="button" @click="shareProduct">{{ labels.share }}</button>
                <a class="bh-quick-view__details-link" :href="product.href || '#'">{{ labels.viewFullDetails }}</a>
            </section>
        </div>
        <p v-else-if="error" class="bh-quick-view__message" role="alert">{{ error }}</p>
    </dialog>
</template>
