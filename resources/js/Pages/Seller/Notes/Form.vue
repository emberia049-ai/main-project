<script setup>
import { computed, reactive } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    mode: { type: String, default: 'create' }, pageTitle: { type: String, required: true }, types: { type: Array, default: () => [] },
    lang: { type: String, default: '' }, languages: { type: Array, default: () => [] }, record: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true }, labels: { type: Object, required: true },
})
const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errors = computed(() => page.props.errors || {})
const form = reactive({ type: props.record.type || 'refund', description: props.record.description || '' })
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-note-form" aria-labelledby="bh-seller-note-title">
        <header><p class="bh-kicker">SELLER WORKSPACE / NOTE LIBRARY</p><h1 id="bh-seller-note-title">{{ pageTitle }}</h1><p>Write a reusable note for product refund or warranty details.</p></header>
        <form :action="mode === 'edit' ? routes.update : routes.store" method="POST" class="bh-seller-note-form__card">
            <input type="hidden" name="_token" :value="csrf">
            <template v-if="mode === 'edit'"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="lang" :value="lang"></template>
            <nav v-if="mode === 'edit'" class="bh-seller-note-form__languages" aria-label="Note language"><a v-for="language in languages" :key="language.code" :href="`${routes.edit}?lang=${encodeURIComponent(language.code)}`" :aria-current="language.code === lang ? 'page' : undefined">{{ language.name }}</a></nav>
            <p v-if="Object.keys(errors).length" class="bh-seller-note-form__error" role="alert">{{ Object.values(errors).flat()[0] }}</p>
            <label><span>{{ labels.type }}</span><select v-model="form.type" name="note_type" required><option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option></select></label>
            <label><span>{{ labels.description }} <small>({{ labels.max }})</small><em v-if="mode === 'edit'"> · {{ labels.translatable }}</em></span><textarea v-model="form.description" name="description" rows="8" maxlength="900" required></textarea><small class="bh-seller-note-form__counter" :aria-live="form.description.length > 850 ? 'polite' : undefined">{{ form.description.length }}/900</small><small v-if="errors.description" class="bh-seller-note-form__field-error">{{ errors.description }}</small></label>
            <footer><a class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.cancel }}</a><button class="bh-btn bh-btn--primary" type="submit">{{ labels.save }}</button></footer>
        </form>
    </section>
</template>
