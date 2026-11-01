<script setup>
import AuthLayout from '../../Layouts/AuthLayout.vue'

defineOptions({ layout: AuthLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    layout: { type: String, default: 'focused' },
    siteIcon: { type: String, default: null },
    sideImage: { type: String, default: null },
    sideImageAlt: { type: String, default: '' },
    heading: { type: String, required: true },
    subheading: { type: String, default: '' },
    resent: { type: Boolean, default: false },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <div class="bh-verify">
        <a :href="routes.verificationResend" class="bh-btn bh-btn--primary bh-btn--block">{{ labels.requestAnother }}</a>
        <div v-if="resent" class="bh-verify__alert" role="alert">
            {{ labels.resentMessage }}
        </div>
    </div>

    <a :href="previousUrl()" class="bh-verify__back">
        <i class="las la-arrow-left"></i>
        {{ labels.backToPrevious }}
    </a>
</template>

<style scoped>
.bh-verify__alert { margin-top: .5rem; padding: .5rem .75rem; background: var(--bh-brand-soft); color: var(--bh-brand-hover); border-radius: var(--bh-radius-sm); font-size: .8rem; }
.bh-btn--block { width: 100%; }
.bh-verify__back { display: inline-flex; align-items: center; gap: .25rem; margin-top: .75rem; font-size: .875rem; font-weight: 700; color: var(--bh-brand); max-width: fit-content; }
</style>
