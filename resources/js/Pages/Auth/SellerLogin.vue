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
    demoMode: { type: Boolean, default: false },
    demoAccount: { type: String, default: '' },
    demoCredentials: { type: Object, default: () => ({ email: '', password: '' }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

function submit() {
    form.post(props.routes.login)
}

function autoFill() {
    form.email = props.demoCredentials.email
    form.password = props.demoCredentials.password
}

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <form class="bh-form" @submit.prevent="submit">
        <div class="bh-form__group">
            <label for="email" class="bh-form__label">{{ labels.email }}</label>
            <input id="email" v-model="form.email" type="email" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.email }" :placeholder="labels.emailPlaceholder" name="email" autocomplete="off" />
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label for="password" class="bh-form__label">{{ labels.password }}</label>
            <input id="password" v-model="form.password" type="password" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.password }" :placeholder="labels.password" name="password" />
            <span v-if="form.errors.password" class="bh-form__error" role="alert"><strong>{{ form.errors.password }}</strong></span>
        </div>

        <div class="bh-form__row">
            <label class="bh-form__check">
                <input v-model="form.remember" type="checkbox" name="remember" />
                <span>{{ labels.rememberMe }}</span>
            </label>
            <div class="bh-form__row-end">
                <a :href="routes.passwordRequest" class="bh-form__link"><u>{{ labels.forgotPassword }}</u></a>
            </div>
        </div>

        <div class="bh-form__submit">
            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block" :disabled="form.processing">{{ labels.login }}</button>
        </div>
    </form>

    <div v-if="demoMode && demoAccount" class="bh-form__demo">
        <table class="bh-form__demo-table">
            <tbody>
                <tr>
                    <td>{{ demoAccount }}</td>
                    <td><button type="button" class="bh-btn bh-btn--secondary bh-btn--sm" @click="autoFill">{{ labels.copyCredentials }}</button></td>
                </tr>
            </tbody>
        </table>
    </div>

    <p class="bh-form__alt">
        {{ labels.dontHaveAccount }}
        <a :href="routes.sellerJoin" class="bh-form__alt-link">{{ labels.registerNow }}</a>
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
.bh-form__row { display: flex; justify-content: space-between; align-items: center; margin-bottom: .5rem; flex-wrap: wrap; gap: .5rem; }
.bh-form__row-end { text-align: right; }
.bh-form__check { display: inline-flex; align-items: center; gap: .35rem; font-size: .75rem; color: var(--bh-text-soft); cursor: pointer; }
.bh-form__link { background: none; border: none; padding: 0; font-size: .75rem; color: var(--bh-text-soft); }
.bh-form__link:hover { color: var(--bh-brand); }
.bh-form__submit { margin: 1rem 0; }
.bh-btn--block { width: 100%; }
.bh-form__demo { margin-bottom: 1rem; }
.bh-form__demo-table { width: 100%; border-collapse: collapse; border: 1px solid var(--bh-border); }
.bh-form__demo-table td { padding: .5rem .75rem; font-size: .8rem; border: 1px solid var(--bh-border); }
.bh-btn--sm { min-block-size: 32px; padding-inline: .75rem; font-size: .8rem; }
.bh-form__alt { font-size: .75rem; color: var(--bh-text-soft); margin: 0; }
.bh-form__alt-link { margin-left: .5rem; font-size: .875rem; font-weight: 700; color: var(--bh-text); text-decoration: underline; }
.bh-form__back { display: inline-flex; align-items: center; gap: .25rem; margin-top: .75rem; font-size: .875rem; font-weight: 700; color: var(--bh-brand); max-width: fit-content; }
</style>
