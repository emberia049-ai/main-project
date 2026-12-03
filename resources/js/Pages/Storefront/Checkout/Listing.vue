<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    notice: { type: String, default: '' },
    items: { type: Array, default: () => [] },
    total: { type: String, default: '0.00' },
    totalLabel: { type: String, default: '' },
    paymentMethods: { type: Array, default: () => [] },
    checkoutKey: { type: String, required: true },
    routes: { type: Object, required: true },
})

const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-checkout" aria-labelledby="checkout-title">
        <header class="bh-checkout__header">
            <div>
                <p class="bh-checkout__kicker">Checkout</p>
                <h1 id="checkout-title">{{ pageTitle }}</h1>
            </div>
            <a class="bh-checkout__history" :href="routes.orders">Order history</a>
        </header>
        <p v-if="notice" class="bh-checkout__note bh-checkout__note--ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-checkout__note bh-checkout__note--bad" role="alert">{{ errorText }}</p>
        <div class="bh-checkout__grid">
            <div class="bh-checkout__card">
                <h2>Cart</h2>
                <p v-if="!items.length" class="bh-checkout__empty">Your cart is empty.</p>
                <article v-for="item in items" :key="item.id" class="bh-checkout__item">
                    <h3>{{ item.name }}</h3>
                    <p>Quantity {{ item.quantity }}</p>
                    <p>Unit price {{ item.unitPrice }}</p>
                    <p>Line total {{ item.lineTotal }}</p>
                    <div class="bh-checkout__item-actions">
                        <form :action="routes.update" method="POST" novalidate>
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="id" :value="item.id">
                            <label>Quantity<input name="quantity" type="number" min="1" :value="item.quantity"></label>
                            <button type="submit">Update quantity</button>
                        </form>
                        <form :action="routes.remove" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="id" :value="item.id">
                            <button type="submit">Remove</button>
                        </form>
                    </div>
                </article>
                <p class="bh-checkout__total">{{ totalLabel }}</p>
            </div>
            <form class="bh-checkout__card" :action="routes.place" method="POST">
                <h2>Checkout</h2>
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="checkout_key" :value="checkoutKey">
                <p v-if="!paymentMethods.length" class="bh-checkout__note" role="status">
                    Checkout is unavailable until an approved payment method is configured.
                </p>
                <label>Recipient name<input name="name" autocomplete="name"></label>
                <label>Phone<input name="phone" autocomplete="tel"></label>
                <label>Delivery address<textarea name="address"></textarea></label>
                <label>Payment method
                    <select name="payment_method" required :disabled="!paymentMethods.length">
                        <option v-for="method in paymentMethods" :key="method.value" :value="method.value">{{ method.label }}</option>
                    </select>
                </label>
                <button type="submit" class="bh-checkout__submit bh-btn bh-btn--primary" :disabled="!paymentMethods.length || !items.length">Place order</button>
            </form>
        </div>
    </section>
</template>
