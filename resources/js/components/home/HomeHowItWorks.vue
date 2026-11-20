<script setup>
import { onMounted } from 'vue'
import { trackHowItWorksView } from '../../lib/homeAnalytics'

const props = defineProps({
    content: { type: Object, default: () => ({}) },
})

onMounted(() => {
    trackHowItWorksView()
})
</script>

<template>
    <section v-if="content.steps?.length" class="bh-how-it-works" aria-labelledby="bh-how-title">
        <div class="bh-container">
            <div class="bh-section-head bh-section-head--center">
                <div>
                    <h2 id="bh-how-title" class="bh-section-title">{{ content.title }}</h2>
                    <p v-if="content.lead" class="bh-section-lead">{{ content.lead }}</p>
                </div>
            </div>
            <ol class="bh-how-it-works__steps">
                <li v-for="(step, index) in content.steps" :key="step.title" class="bh-how-it-works__step">
                    <span class="bh-how-it-works__index" aria-hidden="true">{{ index + 1 }}</span>
                    <i v-if="step.icon" :class="step.icon" class="bh-how-it-works__icon" aria-hidden="true"></i>
                    <h3 class="bh-how-it-works__title">{{ step.title }}</h3>
                    <p class="bh-how-it-works__sub">{{ step.sub }}</p>
                </li>
            </ol>
        </div>
    </section>
</template>