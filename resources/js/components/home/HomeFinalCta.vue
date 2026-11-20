<script setup>
defineProps({
    routes: { type: Object, default: () => ({}) },
    pillars: { type: Array, default: () => [] },
})
</script>

<template>
    <section class="bh-ecosystem-cta" aria-labelledby="bh-ecosystem-cta-title">
        <div class="bh-ecosystem-cta__wave" aria-hidden="true"></div>
        <div class="bh-container bh-ecosystem-cta__inner">
            <div class="bh-ecosystem-cta__copy">
                <h2 id="bh-ecosystem-cta-title" class="bh-ecosystem-cta__title">Be Part of a Connected Commerce Ecosystem</h2>
                <ul class="bh-ecosystem-cta__pillars">
                    <li v-for="(item, idx) in pillars" :key="idx">
                        <i :class="item.icon" aria-hidden="true"></i>
                        <div class="bh-ecosystem-cta__pillar-text">
                            <strong>{{ item.title }}</strong>
                            <span>{{ item.sub }}</span>
                        </div>
                    </li>
                </ul>
                <div class="bh-ecosystem-cta__actions">
                    <a :href="routes.search || '/shop'" class="bh-hero-btn bh-hero-btn--magenta">Explore Marketplace</a>
                    <a :href="routes.sellerJoin || '/shops/create'" class="bh-hero-btn bh-hero-btn--magenta-outline">Become a Partner</a>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-ecosystem-cta__wave {
    height: 3rem;
    background: linear-gradient(180deg, transparent, color-mix(in srgb, var(--bh-brand) 12%, var(--bh-spec-lavender)));
}
.bh-ecosystem-cta__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-top: 1.5rem;
}
</style>
