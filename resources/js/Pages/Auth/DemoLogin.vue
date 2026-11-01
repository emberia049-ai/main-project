<script setup>
import { Head, useForm } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, default: 'Demo Login' },
    links: { type: Array, default: () => [] },
    appLinks: { type: Array, default: () => [] },
    labels: { type: Object, required: true },
})
</script>

<template>
    <div class="bh-demo">
        <Head :title="pageTitle" />
        <section class="bh-demo__section">
            <div class="bh-demo__container">
                <div class="bh-demo__card">
                    <div class="bh-demo__media">
                        <img :src="'/assets/img/demo/link/link.png'" alt="NSD SOFT eCommerce" />
                    </div>
                    <div class="bh-demo__panel">
                        <div class="bh-demo__logo">
                            <img :src="'/assets/img/demo/link/logo.svg'" alt="NSD SOFT eCommerce" />
                        </div>
                        <a v-for="link in links" :key="link.href" :href="link.href" class="bh-btn bh-btn--secondary bh-btn--block bh-demo__link">{{ link.label }}</a>
                        <small class="bh-demo__note">* {{ labels.demoNote }}</small>
                    </div>
                </div>
                <div class="bh-demo__footer">
                    <small class="bh-demo__apps-title">{{ labels.mobileApps }}</small>
                    <div class="bh-demo__apps">
                        <a v-for="app in appLinks" :key="app.href" :href="app.href" target="_blank" class="bh-demo__app-link">{{ app.label }}</a>
                    </div>
                    <div class="bh-demo__social">
                        <a v-for="s in labels.socialLinks" :key="s.label" :href="s.href" target="_blank" class="bh-demo__social-link">{{ s.label }}</a>
                    </div>
                    <div><a href="https://nsdsoft.com" target="_blank" class="bh-demo__site">www.nsdsoft.com</a></div>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
.bh-demo { min-height: 100vh; display: flex; flex-direction: column; justify-content: center; background: var(--bh-surface); }
.bh-demo__section { padding: 2.5rem 0; }
.bh-demo__container { max-width: 780px; margin: 0 auto; padding: 0 1rem; width: 100%; }
.bh-demo__card { display: grid; grid-template-columns: 1fr; border: 1px solid var(--bh-border); border-radius: var(--bh-radius-lg); overflow: hidden; }
@media (min-width: 768px) { .bh-demo__card { grid-template-columns: 1fr 1fr; } }
.bh-demo__media { display: none; }
@media (min-width: 768px) { .bh-demo__media { display: block; border-right: 1px solid var(--bh-border); } .bh-demo__media img { width: 100%; height: 100%; object-fit: cover; } }
.bh-demo__panel { padding: 2.5rem 2rem; display: flex; flex-direction: column; justify-content: center; }
.bh-demo__logo { margin-bottom: 1rem; text-align: center; }
.bh-demo__logo img { height: 40px; }
.bh-demo__link { margin-bottom: .75rem; }
.bh-demo__note { display: block; font-size: .625rem; text-align: center; color: var(--bh-text-soft); }
.bh-demo__footer { text-align: center; margin-top: 2.5rem; }
.bh-demo__apps-title { display: block; font-size: .75rem; margin-bottom: .75rem; color: var(--bh-text-soft); }
.bh-demo__apps { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; margin-bottom: .75rem; }
.bh-demo__app-link { font-size: .875rem; font-weight: 700; color: var(--bh-brand); margin: 0 .75rem; }
.bh-demo__social { display: flex; flex-wrap: wrap; justify-content: center; margin-bottom: 1.25rem; }
.bh-demo__social-link { font-size: .875rem; font-weight: 700; color: var(--bh-brand); margin: 0 1rem; }
.bh-demo__site { font-size: .75rem; color: var(--bh-text-soft); }
.bh-btn--block { width: 100%; }
</style>
