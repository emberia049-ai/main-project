<script setup>
import { trackBrandTile } from '../../lib/homeAnalytics'

defineProps({
    brands: { type: Array, default: () => [] },
    routes: { type: Object, default: () => ({}) },
})

function onBrand(brand) {
    trackBrandTile(brand.name, brand.href)
}
</script>

<template>
    <section v-if="brands.length" class="bh-brand-rail" aria-labelledby="bh-brand-rail-title">
        <div class="bh-container">
            <div class="bh-brand-rail__head">
                <h2 id="bh-brand-rail-title" class="bh-section-title">Featured Brands</h2>
                <a :href="routes.brands || '/brands'" class="bh-section-link">Explore Brands</a>
            </div>
            <div class="bh-brand-rail__track" role="list">
                <a
                    v-for="brand in brands"
                    :key="brand.id"
                    :href="brand.href"
                    class="bh-brand-rail__tile"
                    role="listitem"
                    @click="onBrand(brand)"
                >
                    <img v-if="brand.imageUrl" :src="brand.imageUrl" :alt="brand.name" loading="lazy" decoding="async">
                    <span v-else class="bh-brand-rail__fallback">{{ brand.name }}</span>
                </a>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-brand-rail {
    padding: 2.5rem 0;
}
.bh-brand-rail__head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 1.25rem;
}
.bh-brand-rail__track {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(7.5rem, 1fr));
    gap: 1rem;
}
.bh-brand-rail__tile {
    display: grid;
    place-items: center;
    min-height: 5.5rem;
    padding: 1rem;
    background: var(--bh-surface);
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-radius-md);
}
.bh-brand-rail__tile img {
    max-width: 100%;
    max-height: 3.25rem;
    object-fit: contain;
}
.bh-brand-rail__fallback {
    font-weight: 600;
    text-align: center;
    font-size: 0.875rem;
}
</style>
