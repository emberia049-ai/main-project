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
    user_type: 'seller',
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
.bh-form__group { margin-bottom: 1.125rem; }
.bh-form__label { display: block; font-size: 0.8125rem; font-weight: 600; color: #334155; margin-bottom: 0.375rem; }
.bh-form__input {
    width: 100%;
    height: 46px;
    padding: 0.75rem 1rem;
    border: 1.5px solid #CBD5E1;
    border-radius: 8px;
    font-size: 0.9375rem;
    background: #FFFFFF;
    color: #0F172A;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.bh-form__input:focus { outline: none; border-color: #081B33; box-shadow: 0 0 0 3px rgba(8, 27, 51, 0.08); }
.bh-form__input--error { border-color: #E11D48; }
.bh-form__error { display: block; color: #E11D48; font-size: 0.8125rem; font-weight: 500; margin-top: 0.375rem; }
.bh-form__row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem; }
.bh-form__row-end { text-align: right; }
.bh-form__check { display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.8125rem; color: #475569; cursor: pointer; }
.bh-form__link { background: none; border: none; padding: 0; font-size: 0.8125rem; font-weight: 600; color: #b81768; text-decoration: none; }
.bh-form__link:hover { text-decoration: underline; }
.bh-form__submit { margin: 1.25rem 0 0.75rem; }
.bh-btn--block {
    width: 100%;
    height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%));
    color: #FFFFFF;
    border: none;
    cursor: pointer;
    transition: transform 0.15s ease, opacity 0.15s ease;
}
.bh-btn--block:hover:not(:disabled) {
    transform: translateY(-1px);
    opacity: 0.96;
}
.bh-btn--block:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.bh-form__demo { margin-bottom: 1rem; }
.bh-form__demo-table { width: 100%; border-collapse: collapse; border: 1px solid #E2E8F0; border-radius: 8px; }
.bh-form__demo-table td { padding: 0.5rem 0.75rem; font-size: 0.8125rem; border: 1px solid #E2E8F0; }
.bh-btn--sm { min-block-size: 32px; padding-inline: 0.75rem; font-size: 0.8125rem; border-radius: 6px; }
.bh-form__alt { font-size: 0.8125rem; color: #64748B; margin: 0; text-align: center; }
.bh-form__alt-link { margin-left: 0.35rem; font-size: 0.8125rem; font-weight: 700; color: #b81768; text-decoration: underline; }
.bh-form__back { display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; margin-top: 1rem; font-size: 0.8125rem; font-weight: 700; color: #64748B; width: 100%; text-decoration: none; }
.bh-form__back:hover { color: #081B33; }
</style>
