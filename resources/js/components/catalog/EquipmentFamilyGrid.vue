<script setup>
import { computed } from 'vue'

const props = defineProps({
    title: { type: String, default: 'Explore equipment families' },
    description: { type: String, default: 'Start with the equipment category that fits your project.' },
    viewAllHref: { type: String, default: '' },
    items: { type: Array, default: () => [] },
})

const hasCategories = computed(() => props.items.length > 0)
</script>

<template>
    <section class="bh-equipment-families" aria-labelledby="equipment-families-title">
        <header class="bh-equipment-families__header">
            <div>
                <p class="bh-equipment-families__eyebrow">DISCOVER BY FAMILY</p>
                <h2 id="equipment-families-title">{{ title }}</h2>
                <p class="bh-equipment-families__description">{{ description }}</p>
            </div>
            <a v-if="viewAllHref" class="bh-btn bh-btn--secondary bh-equipment-families__all" :href="viewAllHref">
                View all categories
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                    <path d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        </header>

        <ul v-if="hasCategories" class="bh-equipment-families__grid">
            <li v-for="(item, index) in items" :key="item.id ?? item.href ?? index">
                <a class="bh-card bh-card--interactive bh-family-card" :href="item.href">
                    <span class="bh-family-card__art" :class="{ 'bh-family-card__art--image': item.imageUrl }">
                        <img v-if="item.imageUrl" :src="item.imageUrl" :alt="item.imageAlt || ''" loading="lazy" decoding="async" />
                        <svg v-else aria-hidden="true" viewBox="0 0 48 48" fill="none">
                            <path d="M8 18.5 24 10l16 8.5v18a2 2 0 0 1-2 2H10a2 2 0 0 1-2-2v-18Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            <path d="M17 38V25h14v13M18 18h.01M24 18h.01M30 18h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </span>
                    <span class="bh-family-card__label">{{ item.name }}</span>
                    <svg class="bh-family-card__arrow" aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <path d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            </li>
        </ul>

        <div v-else class="bh-equipment-families__empty" role="status">
            <span class="bh-equipment-families__empty-mark" aria-hidden="true">—</span>
            <div>
                <strong>Categories are not available right now</strong>
                <p>Try browsing all products or come back shortly.</p>
            </div>
            <a v-if="viewAllHref" class="bh-btn bh-btn--secondary" :href="viewAllHref">Browse categories</a>
        </div>
    </section>
</template>
