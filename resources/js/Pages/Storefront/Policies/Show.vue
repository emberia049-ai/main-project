<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    metaTitle: String,
    metaDescription: String,
    metaKeywords: String,
    metaImage: String,
    title: { type: String, required: true },
    content: { type: String, default: '' },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="metaTitle || pageTitle">
        <meta v-if="metaDescription" name="description" :content="metaDescription">
        <meta v-if="metaKeywords" name="keywords" :content="metaKeywords">
        <meta v-if="metaImage" property="og:image" :content="metaImage">
    </Head>
    <section class="bh-policy">
        <div class="bh-container">
            <div class="bh-breadcrumb-row">
                <h1 class="bh-heading">{{ title }}</h1>
                <nav aria-label="breadcrumb"><Link :href="'/'">{{ labels.home }}</Link> / {{ pageTitle }}</nav>
            </div>
            <div class="bh-card bh-policy-content" v-html="content"></div>
        </div>
    </section>
</template>
