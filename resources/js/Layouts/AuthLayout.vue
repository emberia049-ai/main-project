<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'

const props = defineProps({
    layout: { type: String, default: 'focused' },
    pageTitle: { type: String, default: '' },
    siteIcon: { type: String, default: null },
    sideImage: { type: String, default: null },
    sideImageAlt: { type: String, default: '' },
    heading: { type: String, default: '' },
    subheading: { type: String, default: '' },
})

const shellClass = computed(() => `bh-auth bh-auth--${props.layout}`)
</script>

<template>
    <div :class="shellClass">
        <Head :title="pageTitle" />
        <section class="bh-auth__section">
            <div class="bh-auth__grid">
                <div v-if="sideImage" class="bh-auth__media">
                    <img :src="sideImage" :alt="sideImageAlt" class="bh-auth__media-img" />
                </div>
                <div class="bh-auth__panel">
                    <div class="bh-auth__panel-inner">
                        <div v-if="siteIcon" class="bh-auth__icon">
                            <img :src="siteIcon" alt="Site Icon" />
                        </div>
                        <div class="bh-auth__titles">
                            <h1 class="bh-auth__heading">{{ heading }}</h1>
                            <p v-if="subheading" class="bh-auth__subheading">{{ subheading }}</p>
                        </div>
                        <div class="bh-auth__body">
                            <slot />
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
.bh-auth {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: var(--bh-surface);
}
.bh-auth__section { min-height: 100vh; overflow: hidden; }
.bh-auth__grid {
    display: grid;
    grid-template-columns: 1fr;
    min-height: 100vh;
}
@media (min-width: 992px) {
    .bh-auth__grid { grid-template-columns: 9fr 3fr; }
    .bh-auth--boxed .bh-auth__grid { grid-template-columns: 1fr; }
    .bh-auth--free .bh-auth__grid { grid-template-columns: 1fr; }
}
.bh-auth__media { display: none; }
@media (min-width: 992px) {
    .bh-auth__media { display: block; max-height: 100vh; overflow: hidden; }
}
.bh-auth__media-img { width: 100%; height: 100%; object-fit: cover; }
.bh-auth__panel { display: flex; align-items: center; }
.bh-auth__panel-inner { flex: 1; padding: 1rem 1.25rem; }
@media (min-width: 992px) {
    .bh-auth__panel-inner { padding: 2rem 2.5rem; height: 100%; }
}
.bh-auth__icon { width: 48px; height: 48px; margin-bottom: .75rem; margin-inline: auto; }
@media (min-width: 992px) { .bh-auth__icon { margin-inline: 0; } }
.bh-auth__icon img { width: 100%; height: 100%; object-fit: contain; }
.bh-auth__titles { text-align: center; }
@media (min-width: 992px) { .bh-auth__titles { text-align: left; } }
.bh-auth__heading {
    margin: 0;
    color: var(--bh-brand);
    font-family: var(--bh-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    text-transform: uppercase;
}
@media (min-width: 768px) { .bh-auth__heading { font-size: 1.5rem; } }
.bh-auth__subheading { margin: .25rem 0 0; color: var(--bh-text); font-size: .875rem; }
.bh-auth__body { padding-top: 1rem; }
@media (min-width: 992px) { .bh-auth__body { padding-top: 1.5rem; } }
</style>
