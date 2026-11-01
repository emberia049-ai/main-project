<script setup>
import { computed, reactive } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    mode: { type: String, default: 'create' }, pageTitle: { type: String, required: true },
    record: { type: Object, default: () => ({}) }, products: { type: Array, default: () => [] },
    routes: { type: Object, required: true }, labels: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errors = computed(() => page.props.errors || {})
const form = reactive({ type: props.record.type || '', code: props.record.code || '', dateRange: props.record.dateRange || '',
    discount: props.record.discount || '', discountType: props.record.discountType || 'amount', minBuy: props.record.minBuy || '',
    maxDiscount: props.record.maxDiscount || '', selectedProducts: props.record.selectedProducts || [],
})
function firstError(field) {
    const error = errors.value[field]
    return Array.isArray(error) ? error[0] : error
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-coupon-form" aria-labelledby="bh-seller-coupon-form-title">
        <header><p class="bh-kicker">SELLER WORKSPACE / PROMOTIONS</p><h1 id="bh-seller-coupon-form-title">{{ pageTitle }}</h1><p>{{ labels.information }}</p></header>
        <form :action="mode === 'edit' ? routes.update : routes.store" method="POST" class="bh-seller-coupon-form__card">
            <input type="hidden" name="_token" :value="csrf">
            <input v-if="mode === 'edit'" type="hidden" name="_method" value="PATCH">
            <p v-if="Object.keys(errors).length" class="bh-seller-coupon-form__error" role="alert"><span v-for="(messages,key) in errors" :key="key">{{ Array.isArray(messages) ? messages[0] : messages }}</span></p>
            <label><span>{{ labels.type }}</span><select v-model="form.type" name="type" required><option value="">{{ labels.selectOne }}</option><option value="product_base">{{ labels.products }}</option><option value="cart_base">{{ labels.cart }}</option></select><small v-if="errors.type">{{ firstError('type') }}</small></label>
            <label><span>{{ labels.code }}</span><input v-model="form.code" name="code" type="text" maxlength="255" required><small v-if="errors.code">{{ firstError('code') }}</small></label>
            <label v-if="form.type === 'product_base'"><span>{{ labels.product }}</span><select v-model="form.selectedProducts" name="product_ids[]" multiple required><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }}</option></select><small v-if="errors.product_ids">{{ firstError('product_ids') }}</small></label>
            <label v-if="form.type === 'cart_base'"><span>{{ labels.minimum }}</span><input v-model="form.minBuy" name="min_buy" type="number" min="0" step="0.01" required><small v-if="errors.min_buy">{{ firstError('min_buy') }}</small></label>
            <label><span>{{ labels.discount }}</span><div class="bh-seller-coupon-form__discount"><input v-model="form.discount" name="discount" type="number" min="1" step="0.01" required><select v-model="form.discountType" name="discount_type" required><option value="amount">{{ labels.amount }}</option><option value="percent">{{ labels.percent }}</option></select></div><small v-if="errors.discount">{{ firstError('discount') }}</small></label>
            <label v-if="form.type === 'cart_base'"><span>{{ labels.maximum }}</span><input v-model="form.maxDiscount" name="max_discount" type="number" min="1" step="0.01" required><small v-if="errors.max_discount">{{ firstError('max_discount') }}</small></label>
            <label v-if="form.type === 'product_base' || form.type === 'cart_base'"><span>{{ labels.date }}</span><input v-model="form.dateRange" name="date_range" type="text" placeholder="MM/DD/YYYY - MM/DD/YYYY" autocomplete="off" required><small v-if="errors.date_range">{{ firstError('date_range') }}</small></label>
            <footer><a class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.cancel }}</a><button class="bh-btn bh-btn--primary" type="submit">{{ labels.save }}</button></footer>
        </form>
    </section>
</template>
