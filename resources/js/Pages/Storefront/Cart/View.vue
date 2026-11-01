<script setup>
import { Head, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    cartCount: { type: Number, default: 0 },
    groups: { type: Array, default: () => [] },
    allSelected: { type: Boolean, default: false },
    summary: { type: Object, required: true },
    welcomeCoupon: { type: Object, default: null },
    isCustomer: { type: Boolean, default: false },
    isLoggedIn: { type: Boolean, default: false },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const selected = () => props.groups.flatMap(g => g.items.filter(i => i.status === 1).map(i => i.productId))

function toggleAll(e) {
    document.querySelectorAll('.check-one').forEach(el => { el.checked = e.target.checked })
    updateStatus()
}
function toggleGroup(group, e) {
    group.items.forEach(i => { const el = document.querySelector('.check-one-' + (group.isAdmin ? 'admin' : 'seller-' + group.sellerId) + '[value="' + i.productId + '"]'); if (el) el.checked = e.target.checked })
    updateStatus()
}
function updateStatus() {
    const product_id = []
    document.querySelectorAll(".check-one[name='id[]']:checked").forEach(el => product_id.push(el.value))
    window.axios.post(props.routes.updateCartStatus, { product_id })
        .then(() => router.reload({ only: ['groups', 'allSelected', 'summary'] }))
}
function updateQuantity(id, el) {
    window.axios.post(props.routes.updateQuantity, { id, quantity: el.value })
        .then(() => router.reload({ only: ['groups', 'allSelected', 'summary', 'cartCount'] }))
}
function removeItem(e, id) {
    e.preventDefault()
    window.axios.post(props.routes.remove, { id }).then(() => router.reload({ only: ['groups', 'allSelected', 'summary', 'cartCount'] }))
}
function applyCoupon() {
    if (!props.isLoggedIn) { window.dispatchEvent(new CustomEvent('open-login-modal')); return }
    if (!props.isCustomer) { alert(props.labels.loginAsCustomer); return }
    const input = document.getElementById('coupon-code-input')
    window.axios.post(props.routes.applyCoupon, { coupon_code: input ? input.value : '' })
        .then((res) => { if (res.data && res.data.response_message) alert(res.data.response_message.message); router.reload({ only: ['summary'] }) })
}
function removeCoupon() {
    window.axios.post(props.routes.removeCoupon, {}).then(() => router.reload({ only: ['summary'] }))
}
function copyWelcome(code) {
    if (navigator.clipboard) navigator.clipboard.writeText(code)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section id="cart-details" class="bh-cart bh-my">
        <div class="bh-container">
            <div v-if="cartCount > 0" class="bh-row">
                <div class="bh-col-lg-8">
                    <div v-if="welcomeCoupon" class="bh-alert">
                        <div>
                            {{ labels.welcomeCoupon }} <strong>{{ welcomeCoupon.discount }}</strong>
                            {{ labels.discountOnPurchase }} <strong>{{ welcomeCoupon.days }}</strong> {{ labels.daysOfRegistration }}
                        </div>
                        <button class="bh-btn bh-btn--primary bh-btn--sm" type="button" @click="copyWelcome(welcomeCoupon.code)">{{ labels.copyCouponCode }}</button>
                    </div>
                    <div class="bh-card">
                        <div class="bh-mb">
                            <label class="bh-checkbox">
                                <input type="checkbox" class="check-all" :checked="allSelected" @change="toggleAll">
                                <span>{{ labels.selectAll }} ({{ cartCount }})</span>
                            </label>
                        </div>
                        <ul class="bh-cart-list">
                            <li v-for="group in groups" :key="group.sellerId" class="bh-cart-group">
                                <div class="bh-cart-group-head">
                                    <label class="bh-checkbox">
                                        <input type="checkbox" class="check-one check-seller" :value="group.isAdmin ? 'admin' : 'seller-' + group.sellerId" :checked="group.allSelected" @change="toggleGroup(group, $event)">
                                        <span>{{ group.isAdmin ? labels.inhouseProducts : group.sellerName + ' ' + labels.products }} ({{ group.items.length }})</span>
                                    </label>
                                </div>
                                <ul>
                                    <li v-for="item in group.items" :key="item.id" class="bh-cart-item">
                                        <label class="bh-checkbox">
                                            <input type="checkbox" class="check-one" :class="group.isAdmin ? 'check-one-admin' : 'check-one-seller-' + group.sellerId" name="id[]" :value="item.productId" :checked="item.status === 1" @change="updateStatus">
                                        </label>
                                        <img :src="item.imageUrl" :alt="item.name" class="bh-cart-img" @error="$event.target.src = '/assets/img/placeholder.jpg'">
                                        <div class="bh-cart-info">
                                            <span>{{ item.name }}</span>
                                            <small v-if="item.variation" class="bh-muted">{{ labels.variation }}: {{ item.variation }}</small>
                                        </div>
                                        <div class="bh-cart-price">
                                            <small class="bh-muted">{{ labels.price }}</small>
                                            <strong>{{ item.price }}</strong>
                                            <small class="bh-muted">{{ labels.tax }}: {{ item.tax }}</small>
                                        </div>
                                        <div class="bh-cart-qty">
                                            <button v-if="!item.digital && !item.auction" type="button" @click="item.quantity = Math.max(item.minQty, item.quantity - 1); updateQuantity(item.id, { value: item.quantity })">-</button>
                                            <input v-if="!item.digital && !item.auction" type="number" :min="item.minQty" :max="item.maxQty" :value="item.quantity" @change="updateQuantity(item.id, $event.target)">
                                            <span v-else class="bh-fw">1</span>
                                            <button v-if="!item.digital && !item.auction" type="button" @click="item.quantity = Math.min(item.maxQty, item.quantity + 1); updateQuantity(item.id, { value: item.quantity })">+</button>
                                            <strong class="bh-text-primary">{{ item.total }}</strong>
                                        </div>
                                        <button class="bh-btn bh-btn--ghost bh-btn--sm" type="button" :title="labels.remove" @click="removeItem($event, item.id)">&#10005;</button>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="bh-col-lg-4" id="cart_summary">
                    <div class="bh-card bh-sticky">
                        <h2 class="bh-card-head">{{ labels.orderSummary }}</h2>
                        <div class="bh-card-body">
                            <p v-if="summary.minOrderWarning" class="bh-badge bh-badge--warning">{{ summary.minOrderWarning }}</p>
                            <div class="bh-summary-row"><span>{{ labels.totalProducts }}</span><b>{{ String(cartCount).padStart(2, '0') }}</b></div>
                            <div v-if="summary.clubPoint" class="bh-summary-row"><span>{{ labels.totalClubpoint }}</span><b>{{ summary.clubPoint }}</b></div>
                            <table class="bh-table">
                                <tbody>
                                    <tr><td>{{ labels.subtotal }} ({{ String(cartCount).padStart(2, '0') }} {{ labels.products }})</td><td class="bh-text-right">{{ summary.subtotal }}</td></tr>
                                    <tr><td>{{ labels.tax }}</td><td class="bh-text-right">{{ summary.tax }}</td></tr>
                                    <tr><td>{{ labels.totalShipping }}</td><td class="bh-text-right">{{ summary.shipping }}</td></tr>
                                    <tr v-if="summary.couponCode"><td>{{ labels.couponDiscount }} ({{ summary.couponCode }})</td><td class="bh-text-right">-{{ summary.couponDiscount }}</td></tr>
                                    <tr class="bh-total"><td>{{ labels.total }}</td><td class="bh-text-right">{{ summary.total }}</td></tr>
                                </tbody>
                            </table>
                            <div v-if="isCustomer" class="bh-mt">
                                <input id="coupon-code-input" class="bh-input bh-mb" type="text" :placeholder="labels.couponCode">
                                <button class="bh-btn bh-btn--primary bh-btn--sm" type="button" @click="applyCoupon">{{ labels.apply }}</button>
                                <button v-if="summary.couponCode" class="bh-btn bh-btn--ghost bh-btn--sm" type="button" @click="removeCoupon">&#10005;</button>
                            </div>
                            <a :href="routes.checkout" class="bh-btn bh-btn--primary bh-btn--block bh-mt">{{ labels.proceedToCheckout }}</a>
                        </div>
                    </div>
                </div>
            </div>
            <div v-else class="bh-empty-cart bh-text-center">
                <h3>{{ labels.empty }}</h3>
            </div>
        </div>
    </section>
</template>
