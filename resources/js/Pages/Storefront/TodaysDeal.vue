<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    products: { type: Array, default: () => [] },
    banners: { type: Object, default: () => ({ desktop: null, mobile: null }) },
    appName: { type: String, default: '' },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-todays-deal bh-mb">
        <div class="bh-container">
            <div v-if="banners.desktop" class="bh-banner bh-banner--desktop"><img :src="banners.desktop" :alt="appName + ' promo'"></div>
            <div v-if="banners.mobile" class="bh-banner bh-banner--mobile"><img :src="banners.mobile" :alt="appName + ' promo'"></div>
            <div class="bh-product-grid">
                <article v-for="p in products" :key="p.id" class="bh-product-card">
                    <Link :href="p.href"><img :src="p.imageUrl" :alt="p.name" @error="$event.target.src = '/assets/img/placeholder.jpg'"></Link>
                    <h2><Link :href="p.href">{{ p.name }}</Link></h2>
                    <p class="bh-price">{{ p.price }} <s v-if="p.basePrice" class="bh-muted">{{ p.basePrice }}</s></p>
                    <span v-if="p.discountPercent" class="bh-badge bh-badge--danger">-{{ p.discountPercent }}%</span>
                </article>
            </div>
        </div>
    </section>
</template>
