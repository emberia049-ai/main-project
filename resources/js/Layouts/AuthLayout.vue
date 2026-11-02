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
                                <!-- Precision Brand Header -->
                                <div class="bh-auth__brand-header">
                                    <a href="/" class="bh-auth__brand-link" aria-label="BIGHOUZ">
                                        <span class="bh-brand-mark">
                                            <span class="bh-brand-amp">&amp;</span>
                                            <span class="bh-brand-text">
                                                <strong>BIGHOUZ</strong>
                                                <small>PRECISION INDUSTRIAL</small>
                                            </span>
                                        </span>
                                    </a>
                                    <div class="bh-auth__security-badge">
                                        <svg class="bh-auth__shield-icon" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                        </svg>
                                        <span>SECURE ACCESS</span>
                                    </div>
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
    min-height: calc(100vh - 360px);
    display: flex;
    align-items: center;
    justify-content: center;
    background: #F8FAFC;
    padding: 2.25rem 1rem;
}

.bh-auth__section {
    width: 100%;
    max-width: 100%;
    display: flex;
    justify-content: center;
}

.bh-auth__container {
    width: 100%;
    max-width: 440px;
    margin: 0 auto;
}

.bh-auth--focused:has(.bh-auth__media),
.bh-auth:has(.bh-auth__card--split) .bh-auth__container {
    max-width: 920px;
}

.bh-auth__card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 14px;
    box-shadow: 0 10px 30px -4px rgba(8, 27, 51, 0.06), 0 4px 6px -2px rgba(8, 27, 51, 0.02);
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
    padding: 2rem 2rem;
}

@media (max-width: 480px) {
    .bh-auth {
        padding: 1.5rem 0.75rem;
    }
    .bh-auth__panel-inner {
        padding: 1.75rem 1.25rem;
    }
}

/* Precision Brand Header */
.bh-auth__brand-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
    padding-bottom: 0.875rem;
    border-bottom: 1px solid #F1F5F9;
}

.bh-auth__brand-link {
    text-decoration: none;
    display: inline-flex;
}

.bh-brand-mark {
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.bh-brand-amp {
    font-size: 26px;
    font-weight: 900;
    color: var(--bh-brand, #b81768);
    line-height: 1;
}

.bh-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
}

.bh-brand-text strong {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: #081B33;
}

.bh-brand-text small {
    font-family: var(--bh-font-interface, 'Inter', sans-serif);
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: #64748B;
}

.bh-auth__security-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 8px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 9999px;
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: #475569;
}

.bh-auth__security-badge .bh-auth__shield-icon {
    color: #0EA5E9;
    width: 12px;
    height: 12px;
    display: inline-block;
}

.bh-auth__titles {
    text-align: left;
    margin-bottom: 1.25rem;
}

.bh-auth__heading {
    margin: 0;
    color: #081B33;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 1.375rem;
    font-weight: 800;
    letter-spacing: -0.025em;
    line-height: 1.25;
}

.bh-auth__subheading {
    margin: 0.25rem 0 0;
    color: #64748B;
    font-size: 0.84rem;
    font-weight: 400;
    line-height: 1.4;
}

.bh-auth__body {
    width: 100%;
}
</style>
