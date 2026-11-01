<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    deals: { type: Array, default: () => [] },
    banners: { type: Object, default: () => ({ desktop: null, mobile: null }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <div class="bh-flash-list">
        <div class="bh-container">
            <section class="bh-breadcrumb-row">
                <h1 class="bh-heading">{{ pageTitle }}</h1>
                <nav aria-label="breadcrumb"><Link :href="'/'">{{ labels.home }}</Link> / {{ pageTitle }}</nav>
            </section>
            <div v-if="banners.desktop" class="bh-banner bh-banner--desktop"><img :src="banners.desktop" :alt="pageTitle"></div>
            <div v-if="banners.mobile" class="bh-banner bh-banner--mobile"><img :src="banners.mobile" :alt="pageTitle"></div>
            <section class="bh-flash-grid">
                <a v-for="d in deals" :key="d.slug" :href="d.href" class="bh-flash-card">
                    <img :src="d.banner" :alt="d.title" @error="$event.target.src = '/assets/img/placeholder.jpg'">
                    <div class="bh-countdown" :data-end-date="d.endDate"></div>
                </a>
            </section>
        </div>
    </div>
</template>
