<script setup>
import { reactive } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    shopSlug: { type: String, default: '' },
    visitUrl: { type: String, default: '#' },
    elements: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const form = useForm({})
elementsInit()
function elementsInit() { props.elements.forEach((element) => { form[`element_${element.key}`] = element.type === 'multi_select' ? [] : '' }) }
function submit() { form.post(props.routes.store, { forceFormData: true }) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-verify" aria-labelledby="bh-verify-title">
        <header class="bh-seller-verify__heading"><div><h1 id="bh-verify-title">{{ pageTitle }} <a :href="visitUrl" target="_blank" class="bh-link">({{ labels.visitShop }})</a></h1></div></header>
        <form class="bh-card bh-form" enctype="multipart/form-data" @submit.prevent="submit">
            <h2>{{ labels.verificationInfo }}</h2>
            <template v-for="element in elements" :key="element.key">
                <label v-if="element.type === 'text'">{{ element.label }} *<input v-model="form[`element_${element.key}`]" class="bh-input" :placeholder="element.label" required></label>
                <label v-else-if="element.type === 'file'">{{ element.label }}<input class="bh-input" type="file" :name="`element_${element.key}`" @input="form[`element_${element.key}`] = $event.target.files[0]" required><span>{{ labels.chooseFile }}</span></label>
                <label v-else-if="element.type === 'select'">{{ element.label }}<select v-model="form[`element_${element.key}`]" class="bh-input" required><option v-for="option in element.options" :key="option" :value="option">{{ option }}</option></select></label>
                <fieldset v-else-if="element.type === 'multi_select'"><legend>{{ element.label }}</legend><label v-for="option in element.options" :key="option"><input v-model="form[`element_${element.key}`]" type="checkbox" :value="option"> {{ option }}</label></fieldset>
                <fieldset v-else-if="element.type === 'radio'"><legend>{{ element.label }}</legend><label v-for="option in element.options" :key="option"><input v-model="form[`element_${element.key}`]" type="radio" :value="option" required> {{ option }}</label></fieldset>
            </template>
            <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.apply }}</button>
        </form>
    </section>
</template>
