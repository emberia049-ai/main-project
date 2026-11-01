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
    email: { type: String, default: '' },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({
    email: props.email || '',
    code: '',
    password: '',
    password_confirmation: '',
})

function submit() {
    form.post(props.routes.passwordUpdate)
}

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <form class="bh-form" @submit.prevent="submit">
        <div class="bh-form__group">
            <input id="email" v-model="form.email" type="email" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.email }" name="email" :placeholder="labels.email" required autofocus />
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

        <div class="bh-form__group">
            <input id="code" v-model="form.code" type="text" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.code }" name="code" :placeholder="labels.code" required />
            <span v-if="form.errors.code" class="bh-form__error" role="alert"><strong>{{ form.errors.code }}</strong></span>
        </div>

        <div class="bh-form__group">
            <input id="password" v-model="form.password" type="password" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.password }" name="password" :placeholder="labels.newPassword" required />
            <span v-if="form.errors.password" class="bh-form__error" role="alert"><strong>{{ form.errors.password }}</strong></span>
        </div>

        <div class="bh-form__group">
            <input id="password-confirm" v-model="form.password_confirmation" type="password" class="bh-form__input" name="password_confirmation" :placeholder="labels.resetPassword" required />
        </div>

        <div class="bh-form__submit">
            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block" :disabled="form.processing">{{ labels.resetPassword }}</button>
        </div>
    </form>

    <a :href="previousUrl()" class="bh-form__back">
        <i class="las la-arrow-left"></i>
        {{ labels.backToPrevious }}
    </a>
</template>

<style scoped>
.bh-form__group { margin-bottom: .75rem; }
.bh-form__input {
    width: 100%;
    height: 50px;
    padding: .875rem 1rem;
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-radius-pill);
    font-size: .875rem;
    background: var(--bh-surface);
    color: var(--bh-text);
}
.bh-form__input:focus { outline: none; box-shadow: var(--bh-focus); border-color: var(--bh-brand); }
.bh-form__input--error { border-color: var(--bh-error); }
.bh-form__error { display: block; color: var(--bh-error); font-size: .8rem; margin-top: .25rem; }
.bh-form__submit { margin: 1rem 0; }
.bh-btn--block { width: 100%; }
.bh-form__back { display: inline-flex; align-items: center; gap: .25rem; margin-top: .75rem; font-size: .875rem; font-weight: 700; color: var(--bh-brand); max-width: fit-content; }
</style>
