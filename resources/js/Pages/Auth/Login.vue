<script setup>
import { ref } from 'vue'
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
    otpEnabled: { type: Boolean, default: false },
    loginWithOtp: { type: Boolean, default: false },
    social: { type: Object, default: () => ({ facebook: false, google: false, twitter: false, apple: false }) },
    demoMode: { type: Boolean, default: false },
    demoAccount: { type: String, default: '' },
    demoCredentials: { type: Object, default: () => ({ email: '', password: '' }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({
    email: '',
    phone: '',
    country_code: '',
    password: '',
    remember: false,
    user_type: props.demoAccount?.toLowerCase()?.includes('admin') ? 'admin' : (props.demoAccount?.toLowerCase()?.includes('seller') ? 'seller' : 'customer'),
})

const usePhone = ref(props.otpEnabled)

function toggleEmailPhone() {
    usePhone.value = !usePhone.value
}

function submit() {
    if (usePhone.value) {
        form.email = ''
    } else {
        form.phone = ''
        form.country_code = ''
    }
    form.post(props.routes.login)
}

function autoFill() {
    form.email = props.demoCredentials.email
    form.password = props.demoCredentials.password
    usePhone.value = false
}

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <form class="bh-form" @submit.prevent="submit">
        <div v-if="otpEnabled" class="bh-form__group">
            <template v-if="usePhone">
                <label for="phone-code" class="bh-form__label">{{ labels.phone }}</label>
                <input id="phone-code" v-model="form.phone" type="tel" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.phone }" name="phone" autocomplete="off" />
            </template>
            <template v-else>
                <label for="email" class="bh-form__label">{{ labels.email }}</label>
                <input id="email" v-model="form.email" type="email" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.email }" :placeholder="labels.emailPlaceholder" name="email" autocomplete="off" />
            </template>
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
            <span v-if="form.errors.phone" class="bh-form__error" role="alert"><strong>{{ form.errors.phone }}</strong></span>
            <div class="bh-form__row-end">
                <button type="button" class="bh-form__link" @click="toggleEmailPhone"><i>*{{ usePhone ? labels.useEmailInstead : labels.usePhoneInstead }}</i></button>
            </div>
        </div>
        <div v-else class="bh-form__group">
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
                <a v-if="loginWithOtp" href="javascript:void(0);" class="bh-form__link">{{ labels.loginWithOtp }} / </a>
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

    <template v-if="social.facebook || social.google || social.twitter || social.apple">
        <div class="bh-form__divider"><span>{{ labels.orLoginWith }}</span></div>
        <ul class="bh-form__social">
            <li v-if="social.facebook"><a :href="routes.socialLogin.replace('{provider}', 'facebook')" class="facebook" aria-label="Facebook"><i class="lab la-facebook-f"></i></a></li>
            <li v-if="social.google"><a :href="routes.socialLogin.replace('{provider}', 'google')" class="google" aria-label="Google"><i class="lab la-google"></i></a></li>
            <li v-if="social.twitter"><a :href="routes.socialLogin.replace('{provider}', 'twitter')" class="twitter" aria-label="Twitter"><i class="lab la-twitter"></i></a></li>
            <li v-if="social.apple"><a :href="routes.socialLogin.replace('{provider}', 'apple')" class="apple" aria-label="Apple"><i class="lab la-apple"></i></a></li>
        </ul>
    </template>

    <p class="bh-form__alt">
        {{ labels.dontHaveAccount }}
        <a :href="routes.register" class="bh-form__alt-link">{{ labels.registerNow }}</a>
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
.bh-form__link { background: none; border: none; padding: 0; font-size: 0.8125rem; font-weight: 600; color: #b81768; cursor: pointer; text-decoration: none; }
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
.bh-form__divider { text-align: center; margin: 1.25rem 0 1rem; position: relative; }
.bh-form__divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: #E2E8F0;
    z-index: 1;
}
.bh-form__divider span { background: #FFFFFF; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94A3B8; padding: 0 0.75rem; position: relative; z-index: 2; }
.bh-form__social { list-style: none; display: flex; justify-content: center; gap: 0.75rem; padding: 0; margin: 0 0 1.25rem; }
.bh-form__social a { display: inline-flex; width: 40px; height: 40px; align-items: center; justify-content: center; border-radius: 8px; background: #F1F5F9; color: #334155; font-size: 1.125rem; border: 1px solid #E2E8F0; transition: all 0.15s ease; }
.bh-form__social a:hover { background: #081B33; color: #FFFFFF; border-color: #081B33; }
.bh-form__alt { font-size: 0.8125rem; color: #64748B; margin: 0; text-align: center; }
.bh-form__alt-link { margin-left: 0.35rem; font-size: 0.8125rem; font-weight: 700; color: #b81768; text-decoration: underline; }
.bh-form__back { display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; margin-top: 1rem; font-size: 0.8125rem; font-weight: 700; color: #64748B; width: 100%; text-decoration: none; }
.bh-form__back:hover { color: #081B33; }
</style>
