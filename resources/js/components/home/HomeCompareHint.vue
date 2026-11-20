<script setup>
import { trackCompareHintClick } from '../../lib/homeAnalytics'

const props = defineProps({
    content: { type: Object, default: () => ({}) },
    compareHref: { type: String, default: '/compare' },
})

function onCta() {
    trackCompareHintClick(props.compareHref)
}
</script>

<template>
    <section v-if="content.title" class="bh-compare-hint" aria-labelledby="bh-compare-hint-title">
        <div class="bh-container bh-compare-hint__inner">
            <div class="bh-compare-hint__copy">
                <i class="fa-solid fa-code-compare bh-compare-hint__icon" aria-hidden="true"></i>
                <div>
                    <h2 id="bh-compare-hint-title" class="bh-section-title">{{ content.title }}</h2>
                    <p class="bh-section-lead">{{ content.lead }}</p>
                </div>
            </div>
            <a :href="compareHref" class="bh-hero-btn bh-hero-btn--magenta-outline" @click="onCta">
                {{ content.cta || 'Open compare list' }}
            </a>
        </div>
    </section>
</template>