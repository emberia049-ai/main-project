<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    sellers: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
const stars = (rating) => Array.from({ length: 5 }, (_, i) => i < Math.round(rating))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-followed-sellers" aria-labelledby="bh-followed-title">
        <header class="bh-titlebar"><h1 id="bh-followed-title" class="bh-heading">{{ pageTitle }}</h1></header>
        <div v-if="sellers.length" class="bh-seller-grid">
            <article v-for="s in sellers" :key="s.id" class="bh-seller-card">
                <Link :href="s.visitUrl" class="bh-seller-logo">
                    <img :src="s.logo" :alt="s.name" @error="$event.target.src = '/assets/img/placeholder-rect.jpg'">
                </Link>
                <h2 class="bh-seller-name"><Link :href="s.visitUrl">{{ s.name }}</Link></h2>
                <div class="bh-rating">
                    <span v-for="(full, i) in stars(s.rating)" :key="i" :style="{ color: full ? '#f5b301' : '#ddd' }">&#9733;</span>
                    <span class="bh-muted">({{ s.numOfReviews }} {{ labels.reviews }})</span>
                </div>
                <a :href="s.removeUrl" class="bh-unfollow">{{ labels.unfollow }}</a>
                <Link :href="s.visitUrl" class="bh-btn bh-btn--secondary bh-btn--block">{{ labels.visitStore }}</Link>
            </article>
        </div>
        <div v-else class="bh-empty">
            <img :src="'/assets/img/nothing.svg'" alt="" class="bh-empty-img" onerror="this.style.display='none'">
            <h5>{{ labels.empty }}</h5>
        </div>
        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
        </nav>
    </section>
</template>
