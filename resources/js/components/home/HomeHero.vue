<script setup>
import { ref } from 'vue'
import { trackHeroCta } from '../../lib/homeAnalytics'
import HomeHeroOrbit from './HomeHeroOrbit.vue'

const props = defineProps({
    hero: { type: Object, required: true },
    routes: { type: Object, required: true },
    /** Drop file at public/assets/img/marketplace/platform-laptop-orbit.png to override SVG */
    platformSrc: { type: String, default: '' },
})

const rasterFailed = ref(!props.platformSrc)

function onPrimary(href, label) {
    trackHeroCta(label, href)
}

function onRasterError() {
    rasterFailed.value = true
}
</script>

<template>
    <section class="bh-marketplace-hero bh-platform-story" aria-labelledby="bh-home-title">
        <div class="bh-marketplace-hero__waves" aria-hidden="true"></div>
        <div class="bh-container bh-platform-story__grid">
            <div class="bh-platform-story__copy">
                <p v-if="hero.eyebrow" class="bh-platform-story__eyebrow">{{ hero.eyebrow }}</p>
                <h1 id="bh-home-title" class="bh-platform-story__title bh-marketplace-hero__title">
                    {{ hero.title }} <span class="bh-platform-story__accent">{{ hero.titleAccent }}</span>
                </h1>
                <p class="bh-platform-story__lead bh-marketplace-hero__lead">{{ hero.lead }}</p>
                <div class="bh-platform-story__ctas">
                    <a
                        :href="routes.search || '/shop'"
                        class="bh-hero-btn bh-hero-btn--magenta"
                        @click="onPrimary(routes.search || '/shop', hero.primaryCta)"
                    >
                        <span>{{ hero.primaryCta }}</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a
                        :href="routes.sellerJoin || routes.becomePartner || '/shops/create'"
                        class="bh-hero-btn bh-hero-btn--magenta-outline"
                        @click="onPrimary(routes.sellerJoin || '/shops/create', hero.secondaryCta)"
                    >
                        <span>{{ hero.secondaryCta }}</span>
                    </a>
                </div>
            </div>
            <div class="bh-platform-story__visual">
                <img
                    v-if="platformSrc && !rasterFailed"
                    class="bh-platform-story__img"
                    :src="platformSrc"
                    width="1024"
                    height="720"
                    alt="Connected commerce platform with brands, sellers, stores, and buyers"
                    loading="eager"
                    fetchpriority="high"
                    decoding="async"
                    @error="onRasterError"
                >
                <HomeHeroOrbit v-else />
            </div>
        </div>
    </section>
</template>
