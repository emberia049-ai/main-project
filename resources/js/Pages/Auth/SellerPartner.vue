<script setup>
import { useForm } from '@inertiajs/vue3'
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
    partnerType: { type: String, default: 'brand' },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({
    name: '',
    email: '',
    phone: '',
    country_code: '',
    password: '',
    password_confirmation: '',
    shop_name: '',
    address: '',
})

function submit() {
    form.post(props.routes.shopsStore)
}

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <form class="bh-form" @submit.prevent="submit">
        <div class="bh-form__group">
            <label for="name" class="bh-form__label">{{ labels.fullName }}</label>
            <input id="name" v-model="form.name" type="text" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.name }" :placeholder="labels.fullName" name="name" />
            <span v-if="form.errors.name" class="bh-form__error" role="alert"><strong>{{ form.errors.name }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label for="email" class="bh-form__label">{{ labels.email }}</label>
            <input id="email" v-model="form.email" type="email" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.email }" :placeholder="labels.emailPlaceholder" name="email" />
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label for="password" class="bh-form__label">{{ labels.password }}</label>
            <input id="password" v-model="form.password" type="password" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.password }" :placeholder="labels.password" name="password" />
            <span v-if="form.errors.password" class="bh-form__error" role="alert"><strong>{{ form.errors.password }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label for="password_confirmation" class="bh-form__label">{{ labels.confirmPassword }}</label>
            <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="bh-form__input" :placeholder="labels.confirmPassword" name="password_confirmation" />
        </div>

        <div class="bh-form__submit">
            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block" :disabled="form.processing">{{ labels.registerAs }} {{ partnerType }}</button>
        </div>
    </form>

    <p class="bh-form__alt">
        {{ labels.alreadyHaveAccount }}
        <a :href="routes.sellerLogin" class="bh-form__alt-link">{{ labels.logIn }}</a>
    </p>
    <a :href="previousUrl()" class="bh-form__back">
        <i class="las la-arrow-left"></i>
        {{ labels.backToPrevious }}
    </a>
</template>

<style scoped>
.bh-form__group { margin-bottom: .75rem; }
.bh-form__label { display: block; font-size: .75rem; font-weight: 700; color: var(--bh-ink-secondary); margin-bottom: .25rem; }
.bh-form__input {
    width: 100%;
    height: 48px;
    padding: .75rem 1rem;
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-radius-sm);
    font-size: .875rem;
    background: var(--bh-surface);
    color: var(--bh-text);
}
.bh-form__input:focus { outline: none; box-shadow: var(--bh-focus); border-color: var(--bh-brand); }
.bh-form__input--error { border-color: var(--bh-error); }
.bh-form__error { display: block; color: var(--bh-error); font-size: .8rem; margin-top: .25rem; }
.bh-form__submit { margin: 1rem 0; }
.bh-btn--block { width: 100%; }
.bh-form__alt { font-size: .75rem; color: var(--bh-text-soft); margin: 0; }
.bh-form__alt-link { margin-left: .5rem; font-size: .875rem; font-weight: 700; color: var(--bh-text); text-decoration: underline; }
.bh-form__back { display: inline-flex; align-items: center; gap: .25rem; margin-top: .75rem; font-size: .875rem; font-weight: 700; color: var(--bh-brand); max-width: fit-content; }
</style>
