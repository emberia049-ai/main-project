<script setup>
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' }, mode: { type: String, required: true },
    record: { type: Object, default: null }, cities: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] }, brands: { type: Array, default: () => [] },
    businessTypes: { type: Array, default: () => [] }, ownershipTypes: { type: Array, default: () => [] },
    sellerContext: { type: Object, default: () => ({}) }, routes: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
})

const editing = computed(() => props.mode === 'edit')
const action = computed(() => editing.value ? `${props.routes.updateBase}/${props.record.id}` : props.routes.store)
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errors = computed(() => page.props.errors || {})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-directory-form-page" aria-labelledby="bh-directory-form-title">
        <header class="bh-directory-page__heading"><div><p class="bh-kicker">{{ labels.businessDirectory }}</p><h1 id="bh-directory-form-title">{{ pageTitle }}</h1></div><Link class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.businessDirectory }}</Link></header>
        <div v-if="Object.keys(errors).length" class="bh-directory-form__errors" role="alert"><p>{{ labels.reviewErrors }}</p><ul><li v-for="(message, key) in errors" :key="key">{{ message }}</li></ul></div>
        <form class="bh-directory-form" :action="action" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="_token" :value="csrfToken"><input v-if="editing" type="hidden" name="_method" value="PUT">
            <div class="bh-directory-form__grid">
                <label><span>{{ labels.name }} <b aria-hidden="true">*</b></span><input name="name" type="text" :value="record?.name || ''" required maxlength="255" autocomplete="organization-title"></label>
                <label><span>{{ labels.phone }} <b aria-hidden="true">*</b></span><input name="phone" type="tel" :value="record?.phone || ''" required maxlength="255" autocomplete="tel"></label>
                <label><span>{{ labels.company }}<b v-if="!editing" aria-hidden="true"> *</b></span><input name="company" type="text" :value="record?.company || ''" :required="!editing" maxlength="255" autocomplete="organization"></label>
                <label><span>{{ labels.city }}<b v-if="!editing" aria-hidden="true"> *</b></span><select name="city_id" :required="!editing"><option v-if="!editing" value="">{{ labels.selectCity }}</option><option v-for="city in cities" :key="city.id" :value="city.id" :selected="Number(record?.city_id) === Number(city.id)">{{ city.name }}</option></select></label>
                <label><span>{{ labels.area }}<b v-if="!editing" aria-hidden="true"> *</b></span><input name="area" type="text" :value="record?.area || ''" :required="!editing" maxlength="255"></label>
                <label><span>{{ labels.category }}<b v-if="!editing" aria-hidden="true"> *</b></span><select name="category_id" :required="!editing"><option v-if="!editing" value="">{{ labels.selectCategory }}</option><option v-for="category in categories" :key="category.id" :value="category.id" :selected="Number(record?.category_id) === Number(category.id)">{{ category.name }}</option></select></label>
                <label><span>{{ labels.brand }}<b v-if="!editing" aria-hidden="true"> *</b></span><select name="brand_id" :required="!editing"><option v-if="!editing" value="">{{ labels.selectBrand }}</option><option v-for="brand in brands" :key="brand.id" :value="brand.id" :selected="Number(record?.brand_id) === Number(brand.id)">{{ brand.name }}</option></select></label>
                <label><span>{{ labels.businessType }} <b aria-hidden="true">*</b></span><select name="business_type" :required="!editing"><option value="">{{ labels.selectBusinessType }}</option><option v-for="type in businessTypes" :key="type" :value="type" :selected="record?.business_type === type">{{ type }}</option></select></label>
                <label v-if="!editing"><span>{{ labels.ownershipType }} <b aria-hidden="true">*</b></span><select name="ownership_type" required><option value="">{{ labels.selectOwnershipType }}</option><option v-for="type in ownershipTypes" :key="type" :value="type">{{ type }}</option></select></label>
                <label><span>{{ labels.whatsapp }}</span><input name="whatsapp_no" type="tel" :value="record?.whatsapp_no || ''" maxlength="255"></label>
                <label><span>{{ labels.designation }}</span><input name="designation" type="text" :value="record?.designation || ''" maxlength="255"></label>
                <label><span>{{ labels.googleSheet }}</span><input name="google_sheet_url" type="url" :value="record?.google_sheet_url || ''" autocomplete="url"></label>
                <label><span>{{ labels.trustLevel }} <b aria-hidden="true">*</b></span><select name="trust_level" required><option v-for="level in [1, 2, 3, 4, 5]" :key="level" :value="level" :selected="Number(record?.trust_level || 1) === level">{{ '★'.repeat(level) }}</option></select></label>
                <label class="bh-directory-form__file"><span>{{ labels.uploadNotes }}</span><input type="file" name="notes" accept=".pdf,.doc,.docx,.txt"><small>{{ labels.fileLimit }}</small><a v-if="editing && record?.notes" :href="`/storage/${record.notes.replace(/^\/+/, '')}`" target="_blank" rel="noopener noreferrer">{{ labels.currentFile }} — {{ labels.viewFile }}</a></label>
            </div>
            <footer class="bh-directory-form__actions"><Link class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.cancel }}</Link><button type="submit" class="bh-btn bh-btn--primary">{{ editing ? labels.update : labels.save }}</button></footer>
        </form>
    </section>
</template>
