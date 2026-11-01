<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    packages: { type: Array, default: () => [] },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-packages">
        <div class="bh-container">
            <nav aria-label="breadcrumb"><Link :href="'/'">{{ labels.home }}</Link> / {{ pageTitle }}</nav>
            <h1 class="bh-heading bh-my">{{ pageTitle }}</h1>
            <div class="bh-coupon-grid">
                <article v-for="p in packages" :key="p.id" class="bh-coupon-card">
                    <img v-if="p.logo" :src="p.logo" :alt="p.name" class="bh-package-logo">
                    <h2>{{ p.name }}</h2>
                    <p class="bh-price">{{ p.amount }}</p>
                </article>
            </div>
        </div>
    </section>
</template>
