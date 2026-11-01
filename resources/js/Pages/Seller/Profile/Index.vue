<script setup>
import { reactive } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    profile: { type: Object, required: true },
    addresses: { type: Array, default: () => [] },
    preferredCategories: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({ name: props.profile.name, phone: props.profile.phone, new_password: '', confirm_password: '', photo: null, cash_on_delivery_status: props.profile.cashOnDeliveryStatus, bank_payment_status: props.profile.bankPaymentStatus, bank_name: props.profile.bankName, bank_acc_name: props.profile.bankAccName, bank_acc_no: props.profile.bankAccNo, bank_routing_no: props.profile.bankRoutingNo })
const prefs = reactive({ categories: [...props.preferredCategories] })
function submit() { form.post(props.routes.update, { preserveScroll: true }) }
function savePrefs() { form.transform(() => ({ categories: prefs.categories })).post(props.routes.savePreferences, { preserveScroll: true }) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-profile" aria-labelledby="bh-profile-title">
        <header class="bh-seller-profile__heading"><div><p class="bh-kicker">SELLER WORKSPACE / ACCOUNT</p><h1 id="bh-profile-title">{{ pageTitle }}</h1></div></header>
        <form class="bh-card bh-form" @submit.prevent="submit">
            <img v-if="profile.avatar" :src="profile.avatar" alt="" class="bh-avatar">
            <label>{{ labels.name }}<input v-model="form.name" class="bh-input" required></label>
            <label>{{ labels.email }}<input :value="profile.email" class="bh-input" disabled></label>
            <label>{{ labels.phone }}<input v-model="form.phone" class="bh-input"></label>
            <label>{{ labels.shopName }}<input :value="profile.shopName" class="bh-input" disabled></label>
            <label>{{ labels.photo }}<input class="bh-input" type="file" accept="image/*" @input="form.photo = $event.target.files[0]"></label>
            <label>{{ labels.password }}<input v-model="form.new_password" class="bh-input" type="password"></label>
            <label>{{ labels.confirmPassword }}<input v-model="form.confirm_password" class="bh-input" type="password"></label>
            <h2>{{ labels.bankDetails }}</h2>
            <label>{{ labels.cashOnDelivery }}<select v-model="form.cash_on_delivery_status" class="bh-input"><option :value="1">{{ labels.enabled }}</option><option :value="0">{{ labels.disabled }}</option></select></label>
            <label>{{ labels.bankPayment }}<select v-model="form.bank_payment_status" class="bh-input"><option :value="1">{{ labels.enabled }}</option><option :value="0">{{ labels.disabled }}</option></select></label>
            <label>{{ labels.bankName }}<input v-model="form.bank_name" class="bh-input"></label>
            <label>{{ labels.accountName }}<input v-model="form.bank_acc_name" class="bh-input"></label>
            <label>{{ labels.accountNumber }}<input v-model="form.bank_acc_no" class="bh-input"></label>
            <label>{{ labels.routingNumber }}<input v-model="form.bank_routing_no" class="bh-input"></label>
            <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.update }}</button>
        </form>
        <section class="bh-card"><h2>{{ labels.addresses }}</h2>
            <ul><li v-for="address in addresses" :key="address.id">{{ address.address }}, {{ address.city }}, {{ address.state }}, {{ address.country }} {{ address.postalCode }} ({{ address.phone }})</li></ul>
        </section>
        <form class="bh-card bh-form" @submit.prevent="savePrefs">
            <h2>{{ labels.categoryPreferences }}</h2><p>{{ labels.selectCategories }}</p>
            <input v-model="prefs.categories" class="bh-input" type="hidden">
            <button class="bh-btn bh-btn--secondary" type="submit">{{ labels.savePreferences }}</button>
        </form>
    </section>
</template>
