<script setup>
import { ref } from 'vue'

const props = defineProps({
    product: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    user: { type: Object, default: null },
    csrfToken: { type: String, default: '' },
    listMode: { type: Boolean, default: false },
})

const emit = defineEmits(['notice', 'quick-view'])
const pending = ref('')

async function postAction(action) {
    if (pending.value) return
    pending.value = action
    const body = new URLSearchParams({ _token: props.csrfToken, id: String(props.product.id) })

    try {
        const response = await fetch(action === 'wishlist' ? props.routes.wishlistStore : props.routes.compareAdd, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'text/html',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        })
        if (response.redirected) {
            window.location.assign(response.url)
            return
        }
        const result = await response.text()

        if (!response.ok || result.trim() === '0') {
            emit('notice', { type: 'error', message: props.labels.actionFailed })
            return
        }

        emit('notice', {
            type: 'success',
            message: action === 'wishlist' ? props.labels.wishlistAdded : props.labels.compareAdded,
        })
    } catch {
        emit('notice', { type: 'error', message: props.labels.actionFailed })
    } finally {
        pending.value = ''
    }
}

function addToWishlist() {
    if (!props.user) {
        emit('notice', { type: 'error', message: props.labels.loginForWishlist })
        return
    }
    if (props.user.user_type !== 'customer') {
        emit('notice', { type: 'error', message: props.labels.customerForWishlist })
        return
    }
    postAction('wishlist')
}
</script>

<template>
    <article class="bh-product-card" :class="{ 'bh-product-card--list': listMode }">
        <a class="bh-product-card__media" :href="product.href" :aria-label="`${labels.viewProduct}: ${product.name}`">
            <img :src="product.imageUrl" :alt="product.name" loading="lazy" decoding="async">
            <span v-if="product.discountPercent > 0 && !product.isAuction" class="bh-product-card__discount">-{{ product.discountPercent }}%</span>
            <span v-if="product.isWholesale" class="bh-product-card__wholesale">{{ labels.wholesale }}</span>
        </a>
        <div class="bh-product-card__body">
            <h2><a :href="product.href">{{ product.name }}</a></h2>
            <div class="bh-product-card__price">
                <del v-if="product.basePrice && product.basePrice !== product.price">{{ product.basePrice }}</del>
                <strong>{{ product.price }}</strong>
                <span v-if="product.isAuction">{{ labels.startingBid }}</span>
            </div>
            <div class="bh-product-card__actions">
                <button v-if="!product.isAuction" type="button" :disabled="pending !== ''" :aria-busy="pending === 'wishlist'" :aria-label="`${labels.wishlist}: ${product.name}`" @click="addToWishlist">
                    <span v-if="pending === 'wishlist'" class="bh-action-spinner" aria-hidden="true"></span>
                    <span v-if="pending === 'wishlist'" class="bh-visually-hidden">{{ labels.working }}</span>
                    <svg v-else aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M20.8 8.7c0 5.2-8.8 10-8.8 10s-8.8-4.8-8.8-10a4.7 4.7 0 0 1 8.8-2.3 4.7 4.7 0 0 1 8.8 2.3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                </button>
                <button v-if="!product.isAuction" type="button" :disabled="pending !== ''" :aria-busy="pending === 'compare'" :aria-label="`${labels.compare}: ${product.name}`" @click="postAction('compare')">
                    <span v-if="pending === 'compare'" class="bh-action-spinner" aria-hidden="true"></span>
                    <span v-if="pending === 'compare'" class="bh-visually-hidden">{{ labels.working }}</span>
                    <svg v-else aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M7 4v16m0-16L4 7m3-3 3 3m7 13V4m0 16 3-3m-3 3-3-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <a class="bh-product-card__primary" :href="product.href">{{ product.isAuction ? labels.viewAuction : labels.chooseOptions }}</a>
            </div>
            <button v-if="!product.isAuction && product.canCart" class="bh-product-card__quick-view" type="button" @click="emit('quick-view', product.id)">{{ labels.quickView }}</button>
        </div>
    </article>
</template>
