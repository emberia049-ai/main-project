<script setup>
import { ref } from 'vue'
import { trackSkinLearn } from '../../lib/homeAnalytics'
import HomeSkinVisual from './HomeSkinVisual.vue'

const props = defineProps({
    skin: { type: Object, required: true },
    skinSrc: { type: String, required: true },
    skinMissing: { type: Boolean, default: false },
    learnHref: { type: String, required: true },
    showTrademark: { type: Boolean, default: false },
})

const emit = defineEmits(['asset-error'])
const rasterFailed = ref(!props.skinSrc)

function onLearn() {
    trackSkinLearn(props.learnHref)
}
</script>

<template>
    <section class="bh-skin-spotlight" aria-labelledby="bh-skin-spotlight-title">
        <div class="bh-container bh-skin-spotlight__grid">
            <div class="bh-skin-spotlight__visual">
                <img
                    v-if="skinSrc && !skinMissing && !rasterFailed"
                    class="bh-skin-spotlight__img"
                    :src="skinSrc"
                    width="640"
                    height="480"
                    alt="SKIN structured product identity"
                    loading="lazy"
                    decoding="async"
                    @error="rasterFailed = true; emit('asset-error', 'skin')"
                >
                <HomeSkinVisual v-else />
            </div>
            <div class="bh-skin-spotlight__copy">
                <span class="bh-kicker bh-kicker--skin">
                    <i class="fa-solid fa-fingerprint" aria-hidden="true"></i>
                    <span>Structured Product Identity</span>
                </span>
                <h2 id="bh-skin-spotlight-title" class="bh-skin-spotlight__title">
                    {{ skin.title }}<span v-if="showTrademark">™</span>
                </h2>
                <p class="bh-skin-spotlight__lead">{{ skin.lead }}</p>
                <ul class="bh-skin-spotlight__list">
                    <li v-for="(line, sIdx) in skin.bullets || []" :key="sIdx">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>{{ line }}</span>
                    </li>
                </ul>
                <a :href="learnHref" class="bh-skin-spotlight__learn" @click="onLearn">Understand SKIN</a>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-skin-spotlight {
    background: var(--bh-skin-canvas);
    color: var(--bh-surface);
}
.bh-skin-spotlight__learn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    margin-top: 1rem;
    font-weight: 600;
    color: var(--bh-hero-accent, #00c6e8);
}
@media (prefers-reduced-motion: reduce) {
    .bh-skin-spotlight__img {
        animation: none !important;
    }
}
</style>
