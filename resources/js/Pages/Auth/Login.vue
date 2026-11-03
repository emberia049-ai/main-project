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
    user_type: '',
})

const showPassword = ref(false)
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
    <!-- Top Contextual Alert Banner -->
    <div v-if="form.errors.email || form.errors.password" class="bh-auth-alert" role="alert">
        <svg class="bh-auth-alert__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" x2="12" y1="8" y2="12" />
            <line x1="12" x2="12.01" y1="16" y2="16" />
        </svg>
        <div class="bh-auth-alert__content">
            <span class="bh-auth-alert__title">{{ form.errors.email ? 'Account Notice' : 'Authentication Failed' }}</span>
            <span class="bh-auth-alert__desc">{{ form.errors.email || form.errors.password }}</span>
        </div>
    </div>

    <form class="bh-form" @submit.prevent="submit">
        <!-- Identity Field: Phone or Email/Username -->
        <div v-if="otpEnabled" class="bh-form__group">
            <template v-if="usePhone">
                <label for="phone-code" class="bh-form__label">{{ labels.phone }}</label>
                <div class="bh-form__input-wrapper">
                    <svg class="bh-form__leading-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    <input
                        id="phone-code"
                        v-model="form.phone"
                        type="tel"
                        class="bh-form__input bh-form__input--leading"
                        :class="{ 'bh-form__input--error': form.errors.phone }"
                        name="phone"
                        autocomplete="tel"
                        :placeholder="labels.phone"
                    />
                </div>
            </template>
            <template v-else>
                <label for="email" class="bh-form__label">{{ labels.email }}</label>
                <div class="bh-form__input-wrapper">
                    <svg class="bh-form__leading-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <input
                        id="email"
                        v-model="form.email"
                        type="text"
                        class="bh-form__input bh-form__input--leading"
                        :class="{ 'bh-form__input--error': form.errors.email }"
                        :placeholder="labels.emailPlaceholder || 'admin@bighouz.com or username'"
                        name="email"
                        autocomplete="username"
                        spellcheck="false"
                        autocapitalize="none"
                    />
                </div>
            </template>
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
            <span v-if="form.errors.phone" class="bh-form__error" role="alert"><strong>{{ form.errors.phone }}</strong></span>
            <div class="bh-form__row-end">
                <button type="button" class="bh-form__toggle-link" @click="toggleEmailPhone">
                    {{ usePhone ? labels.useEmailInstead : labels.usePhoneInstead }}
                </button>
            </div>
        </div>

        <div v-else class="bh-form__group">
            <label for="email" class="bh-form__label">{{ labels.email }}</label>
            <div class="bh-form__input-wrapper">
                <svg class="bh-form__leading-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <input
                    id="email"
                    v-model="form.email"
                    type="text"
                    class="bh-form__input bh-form__input--leading"
                    :class="{ 'bh-form__input--error': form.errors.email }"
                    :placeholder="labels.emailPlaceholder || 'admin@bighouz.com or username'"
                    name="email"
                    autocomplete="username"
                    spellcheck="false"
                    autocapitalize="none"
                />
            </div>
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

        <!-- Password Field with Toggle & Forgot Password Link -->
        <div class="bh-form__group">
            <div class="bh-form__label-row">
                <label for="password" class="bh-form__label">{{ labels.password }}</label>
                <a :href="routes.passwordRequest" class="bh-form__forgot-link">{{ labels.forgotPassword }}</a>
            </div>
            <div class="bh-form__input-wrapper">
                <svg class="bh-form__leading-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <input
                    id="password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    class="bh-form__input bh-form__input--leading bh-form__input--with-icon"
                    :class="{ 'bh-form__input--error': form.errors.password }"
                    :placeholder="labels.password || 'Enter password'"
                    name="password"
                    autocomplete="current-password"
                />
                <button
                    type="button"
                    class="bh-form__eye-btn"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    tabindex="-1"
                    @click="showPassword = !showPassword"
                >
                    <svg v-if="!showPassword" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                        <line x1="2" x2="22" y1="2" y2="22" />
                    </svg>
                </button>
            </div>
            <span v-if="form.errors.password" class="bh-form__error" role="alert"><strong>{{ form.errors.password }}</strong></span>
        </div>

        <!-- Remember Me Checkbox -->
        <div class="bh-form__row">
            <label class="bh-form__check">
                <input v-model="form.remember" type="checkbox" name="remember" class="bh-form__checkbox" />
                <span class="bh-form__check-label">{{ labels.rememberMe }}</span>
            </label>
            <a v-if="loginWithOtp" href="javascript:void(0);" class="bh-form__link bh-form__otp-link">{{ labels.loginWithOtp }}</a>
        </div>

        <!-- Submit Button -->
        <div class="bh-form__submit">
            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block" :disabled="form.processing">
                <span v-if="form.processing">{{ labels.login ? 'Signing in...' : 'Please wait...' }}</span>
                <span v-else>{{ labels.login }}</span>
            </button>
        </div>
    </form>

    <!-- Demo Mode Autofill Box -->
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

    <!-- Social Authentication with Crisp 4-Color Google SVG -->
    <template v-if="social.google || social.facebook || social.twitter || social.apple">
        <div class="bh-form__divider"><span>{{ labels.orLoginWith }}</span></div>
        <div class="bh-form__social-container">
            <a
                v-if="social.google"
                :href="routes.socialLogin.replace('{provider}', 'google')"
                class="bh-social-btn bh-social-btn--google"
                aria-label="Continue with Google"
            >
                <svg class="bh-social-btn__google-icon" viewBox="0 0 24 24" width="18" height="18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                </svg>
                <span class="bh-social-btn__text">Continue with Google</span>
            </a>
            <div v-if="social.facebook || social.twitter || social.apple" class="bh-form__social-row">
                <a v-if="social.facebook" :href="routes.socialLogin.replace('{provider}', 'facebook')" class="bh-social-icon-btn facebook" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </a>
                <a v-if="social.apple" :href="routes.socialLogin.replace('{provider}', 'apple')" class="bh-social-icon-btn apple" aria-label="Apple">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.36c.64-.78 1.08-1.86.96-2.95-1 .04-2.14.65-2.8 1.42-.58.66-1.1 1.76-.96 2.82 1.11.09 2.16-.54 2.8-1.29z"/></svg>
                </a>
            </div>
        </div>
    </template>

    <!-- Register & Navigation Links -->
    <div class="bh-form__footer-links">
        <p class="bh-form__alt">
            {{ labels.dontHaveAccount }}
            <a :href="routes.register" class="bh-form__alt-link">{{ labels.registerNow }}</a>
        </p>
        <a :href="previousUrl()" class="bh-form__back">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" x2="5" y1="12" y2="12" />
                <polyline points="12 19 5 12 12 5" />
            </svg>
            <span>{{ labels.backToPrevious }}</span>
        </a>
    </div>
</template>

<style scoped>
/* Contextual Error Alert */
.bh-auth-alert {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 0.875rem;
    background: #FFF1F2;
    border: 1px solid #FECDD3;
    border-radius: 8px;
    margin-bottom: 1.25rem;
    animation: bh-fade-in 0.2s ease-out;
}

.bh-auth-alert__icon {
    color: #E11D48;
    font-size: 1rem;
    margin-top: 0.125rem;
    flex-shrink: 0;
}

.bh-auth-alert__content {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}

.bh-auth-alert__title {
    font-size: 0.8125rem;
    font-weight: 700;
    color: #9F1239;
}

.bh-auth-alert__desc {
    font-size: 0.8125rem;
    color: #BE123C;
    line-height: 1.35;
}

/* Form Groups & Inputs */
.bh-form__group {
    margin-bottom: 1rem;
}

.bh-form__label {
    display: block;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #334155;
    margin-bottom: 0.35rem;
}

.bh-form__label-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.35rem;
}

.bh-form__label-row .bh-form__label {
    margin-bottom: 0;
}

.bh-form__forgot-link {
    font-size: 0.775rem;
    font-weight: 600;
    color: #b81768;
    text-decoration: none;
    transition: color 0.15s ease;
}

.bh-form__forgot-link:hover {
    color: #820d44;
    text-decoration: underline;
}

.bh-form__input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}

.bh-form__leading-icon {
    position: absolute;
    left: 0.95rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    pointer-events: none;
    transition: color 0.15s ease;
    z-index: 2;
}

.bh-form__input-wrapper:focus-within .bh-form__leading-icon {
    color: #b81768;
}

.bh-form__input {
    width: 100%;
    height: 46px;
    padding: 0.7rem 1rem;
    border: 1.5px solid #CBD5E1;
    border-radius: 10px;
    font-size: 0.9375rem;
    background: #FFFFFF;
    color: #0F172A;
    transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
}

.bh-form__input::placeholder {
    color: #94A3B8;
    font-weight: 400;
    opacity: 0.85;
}

.bh-form__input--leading {
    padding-left: 2.65rem;
}

.bh-form__input--with-icon {
    padding-right: 2.75rem;
}

.bh-form__input:focus {
    outline: none;
    border-color: #b81768;
    box-shadow: 0 0 0 3.5px rgba(184, 23, 104, 0.12);
    background: #FFFFFF;
}

.bh-form__input--error {
    border-color: #E11D48 !important;
    background-color: #FFF1F2;
}

.bh-form__input--error:focus {
    box-shadow: 0 0 0 3.5px rgba(225, 29, 72, 0.15);
}

.bh-form__eye-btn {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    padding: 0.25rem;
    color: #94A3B8;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    transition: color 0.15s ease;
}

.bh-form__eye-btn:hover {
    color: #334155;
}

.bh-form__error {
    display: block;
    color: #E11D48;
    font-size: 0.785rem;
    font-weight: 500;
    margin-top: 0.35rem;
}

.bh-form__row-end {
    text-align: right;
    margin-top: 0.35rem;
}

.bh-form__toggle-link {
    background: none;
    border: none;
    padding: 0;
    font-size: 0.785rem;
    font-weight: 600;
    color: #b81768;
    cursor: pointer;
    text-decoration: underline;
}

/* Remember Me & Options Row */
.bh-form__row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.125rem;
}

.bh-form__check {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    color: #475569;
    cursor: pointer;
    user-select: none;
}

.bh-form__checkbox {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    accent-color: #b81768;
    cursor: pointer;
}

.bh-form__otp-link {
    font-size: 0.785rem;
    font-weight: 600;
    color: #b81768;
    text-decoration: none;
}

.bh-form__otp-link:hover {
    text-decoration: underline;
}

/* Submit Button */
.bh-form__submit {
    margin: 0.5rem 0 1rem;
}

.bh-btn--block {
    width: 100%;
    height: 46px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    border-radius: 10px;
    font-size: 0.9375rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%));
    color: #FFFFFF;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(184, 23, 104, 0.28);
    transition: transform 0.15s ease, opacity 0.15s ease, box-shadow 0.15s ease;
}

.bh-btn--block:hover:not(:disabled) {
    transform: translateY(-1px);
    opacity: 0.97;
    box-shadow: 0 6px 18px rgba(184, 23, 104, 0.36);
}

.bh-btn--block:disabled {
    opacity: 0.65;
    cursor: not-allowed;
    transform: none;
}

.bh-btn__spinner {
    font-size: 0.9rem;
}

/* Demo Credentials Table */
.bh-form__demo {
    margin-bottom: 1rem;
}

.bh-form__demo-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    overflow: hidden;
}

.bh-form__demo-table td {
    padding: 0.5rem 0.75rem;
    font-size: 0.8125rem;
    border: 1px solid #E2E8F0;
}

.bh-btn--sm {
    min-block-size: 30px;
    padding-inline: 0.75rem;
    font-size: 0.785rem;
    border-radius: 6px;
    background: #081B33;
    color: #FFFFFF;
    border: none;
    cursor: pointer;
    font-weight: 600;
}

/* Or Divider */
.bh-form__divider {
    text-align: center;
    margin: 1.125rem 0 1rem;
    position: relative;
}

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

.bh-form__divider span {
    background: #FFFFFF;
    font-size: 0.725rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #94A3B8;
    padding: 0 0.75rem;
    position: relative;
    z-index: 2;
}

/* Social Login Options */
.bh-form__social-container {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
}

.bh-social-btn--google {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.625rem;
    width: 100%;
    height: 44px;
    background: #FFFFFF;
    border: 1.5px solid #CBD5E1;
    border-radius: 10px;
    color: #1E293B;
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
}

.bh-social-btn--google:hover {
    background: #F8FAFC;
    border-color: #94A3B8;
    color: #0F172A;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.06);
}

.bh-social-btn__icon {
    font-size: 1.05rem;
    color: #EA4335;
}

.bh-form__social-row {
    display: flex;
    justify-content: center;
    gap: 0.625rem;
}

.bh-social-icon-btn {
    display: inline-flex;
    width: 38px;
    height: 38px;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: #F1F5F9;
    color: #334155;
    font-size: 1rem;
    border: 1px solid #E2E8F0;
    text-decoration: none;
    transition: all 0.15s ease;
}

.bh-social-icon-btn:hover {
    background: #081B33;
    color: #FFFFFF;
    border-color: #081B33;
}

/* Footer Alt Links */
.bh-form__footer-links {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #F1F5F9;
    text-align: center;
}

.bh-form__alt {
    font-size: 0.8125rem;
    color: #64748B;
    margin: 0;
}

.bh-form__alt-link {
    margin-left: 0.35rem;
    font-size: 0.8125rem;
    font-weight: 700;
    color: #b81768;
    text-decoration: underline;
}

.bh-form__back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    margin-top: 0.75rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #64748B;
    text-decoration: none;
    transition: color 0.15s ease;
}

.bh-form__back:hover {
    color: #081B33;
}

.bh-form__back i {
    font-size: 0.75rem;
}

@keyframes bh-fade-in {
    from {
        opacity: 0;
        transform: translateY(-4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
