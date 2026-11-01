<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    deal: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-flash-detail">
        <div class="bh-container">
            <h1 class="bh-heading bh-mb">{{ deal.title }}</h1>
            <div class="bh-flash-layout">
                <div class="bh-flash-banner" :style="{ backgroundImage: `url('${deal.banner}')` }">
                    <div class="bh-countdown" :data-end-date="deal.endDate"></div>
                </div>
                <div v-if="deal.active" class="bh-product-grid">
                    <article v-for="p in deal.products" :key="p.id" class="bh-product-card">
                        <Link :href="p.href"><img :src="p.imageUrl" :alt="p.name" @error="$event.target.src = '/assets/img/placeholder.jpg'"></Link>
                        <h2><Link :href="p.href">{{ p.name }}</Link></h2>
                        <p class="bh-price">{{ p.price }} <s v-if="p.basePrice" class="bh-muted">{{ p.basePrice }}</s></p>
                        <span v-if="p.discountPercent" class="bh-badge bh-badge--danger">-{{ p.discountPercent }}%</span>
                    </article>
                </div>
                <div v-else class="bh-empty">
                    <h2>{{ deal.title }}</h2>
                    <p>{{ labels.expired }}</p>
                </div>
            </div>
        </div>
    </section>
</template>
