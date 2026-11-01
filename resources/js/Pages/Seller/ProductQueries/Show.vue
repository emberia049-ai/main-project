<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    query: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const form = useForm({ reply: props.query.reply ?? '' })
function submit() { form.post(props.routes.reply, { preserveScroll: true }) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-query-show" aria-labelledby="bh-query-title">
        <header class="bh-seller-query-show__heading bh-card"><div><Link :href="routes.index">← {{ labels.back }}</Link><h1 id="bh-query-title">{{ pageTitle }}</h1></div></header>
        <article class="bh-card"><h2>{{ labels.product }}</h2><p>{{ query.product }}</p><h2>{{ labels.customer }}</h2><p>{{ query.customer }} <small>{{ query.createdAt }}</small></p><h2>{{ labels.question }}</h2><p>{{ query.question }}</p></article>
        <form class="bh-card bh-form" @submit.prevent="submit">
            <h2>{{ labels.reply }}</h2>
            <span v-if="query.reply" class="bh-badge bh-badge--success">{{ labels.answered }}</span>
            <textarea v-model="form.reply" class="bh-input" :placeholder="labels.replyPlaceholder" required></textarea>
            <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.submit }}</button>
        </form>
    </section>
</template>
