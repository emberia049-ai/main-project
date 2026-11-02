<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import StorefrontLayout from './StorefrontLayout.vue'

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
    <StorefrontLayout>
        <Head :title="pageTitle" />
        <div :class="shellClass">
            <section class="bh-auth__section">
                <div class="bh-auth__container">
                    <div class="bh-auth__card" :class="{ 'bh-auth__card--split': !!sideImage }">
                        <div v-if="sideImage" class="bh-auth__media">
                            <img :src="sideImage" :alt="sideImageAlt" class="bh-auth__media-img" loading="lazy" />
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
                </div>
            </section>
        </div>
    </StorefrontLayout>
</template>

<style scoped>
.bh-auth {
    min-height: calc(100vh - 420px);
    display: flex;
    align-items: center;
    justify-content: center;
    background: #F8FAFC;
    padding: 3.5rem 1rem;
}

.bh-auth__section {
    width: 100%;
    max-width: 100%;
    display: flex;
    justify-content: center;
}

.bh-auth__container {
    width: 100%;
    max-width: 460px;
    margin: 0 auto;
}

.bh-auth--focused:has(.bh-auth__media),
.bh-auth:has(.bh-auth__card--split) .bh-auth__container {
    max-width: 960px;
}

.bh-auth__card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 16px;
    box-shadow: 0 10px 25px -5px rgba(8, 27, 51, 0.05), 0 8px 10px -6px rgba(8, 27, 51, 0.03);
    overflow: hidden;
    width: 100%;
}

.bh-auth__card--split {
    display: grid;
    grid-template-columns: 1fr;
}

@media (min-width: 768px) {
    .bh-auth__card--split {
        grid-template-columns: 1fr 1fr;
    }
}

.bh-auth__media {
    display: none;
    background: #081B33;
    position: relative;
    overflow: hidden;
}

@media (min-width: 768px) {
    .bh-auth__media {
        display: block;
        min-height: 100%;
    }
}

.bh-auth__media-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.bh-auth__panel {
    display: flex;
    align-items: center;
    width: 100%;
}

.bh-auth__panel-inner {
    flex: 1;
    padding: 2.5rem 2rem;
}

@media (min-width: 576px) {
    .bh-auth__panel-inner {
        padding: 3rem 2.5rem;
    }
}

.bh-auth__icon {
    width: 44px;
    height: 44px;
    margin-bottom: 1rem;
}

.bh-auth__icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.bh-auth__titles {
    text-align: left;
    margin-bottom: 1.75rem;
}

.bh-auth__heading {
    margin: 0;
    color: #081B33;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 1.625rem;
    font-weight: 800;
    letter-spacing: -0.025em;
    line-height: 1.25;
}

.bh-auth__subheading {
    margin: 0.375rem 0 0;
    color: #64748B;
    font-size: 0.875rem;
    font-weight: 400;
    line-height: 1.4;
}

.bh-auth__body {
    width: 100%;
}
</style>
