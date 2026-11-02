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
        <i class="fa-solid fa-circle-exclamation bh-auth-alert__icon"></i>
        <div class="bh-auth-alert__content">
            <span class="bh-auth-alert__title">{{ form.errors.email ? 'Account Verification' : 'Authentication Failed' }}</span>
            <span class="bh-auth-alert__desc">{{ form.errors.email || form.errors.password }}</span>
        </div>
    </div>

    <form class="bh-form" @submit.prevent="submit">
        <!-- Identity Field: Phone or Email -->
        <div v-if="otpEnabled" class="bh-form__group">
            <template v-if="usePhone">
                <label for="phone-code" class="bh-form__label">{{ labels.phone }}</label>
                <input
                    id="phone-code"
                    v-model="form.phone"
                    type="tel"
                    class="bh-form__input"
                    :class="{ 'bh-form__input--error': form.errors.phone }"
                    name="phone"
                    autocomplete="tel"
                />
            </template>
            <template v-else>
                <label for="email" class="bh-form__label">{{ labels.email }}</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="bh-form__input"
                    :class="{ 'bh-form__input--error': form.errors.email }"
                    :placeholder="labels.emailPlaceholder"
                    name="email"
                    autocomplete="email"
                />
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
            <input
                id="email"
                v-model="form.email"
                type="email"
                class="bh-form__input"
                :class="{ 'bh-form__input--error': form.errors.email }"
                :placeholder="labels.emailPlaceholder"
                name="email"
                autocomplete="email"
            />
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

        <!-- Password Field with Toggle & Forgot Password Link -->
        <div class="bh-form__group">
            <div class="bh-form__label-row">
                <label for="password" class="bh-form__label">{{ labels.password }}</label>
                <a :href="routes.passwordRequest" class="bh-form__forgot-link">{{ labels.forgotPassword }}</a>
            </div>
            <div class="bh-form__input-wrapper">
                <input
                    id="password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    class="bh-form__input bh-form__input--with-icon"
                    :class="{ 'bh-form__input--error': form.errors.password }"
                    :placeholder="labels.password"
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
                    <i :class="showPassword ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye'"></i>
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
                <i v-if="form.processing" class="fa-solid fa-circle-notch fa-spin bh-btn__spinner"></i>
                <span>{{ form.processing ? 'Signing in...' : labels.login }}</span>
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

    <!-- Social Authentication with FontAwesome 6 Google Brand Icon -->
    <template v-if="social.google || social.facebook || social.twitter || social.apple">
        <div class="bh-form__divider"><span>{{ labels.orLoginWith }}</span></div>
        <div class="bh-form__social-container">
            <a
                v-if="social.google"
                :href="routes.socialLogin.replace('{provider}', 'google')"
                class="bh-social-btn bh-social-btn--google"
                aria-label="Continue with Google"
            >
                <i class="fa-brands fa-google bh-social-btn__icon"></i>
                <span class="bh-social-btn__text">Continue with Google</span>
            </a>
            <div v-if="social.facebook || social.twitter || social.apple" class="bh-form__social-row">
                <a v-if="social.facebook" :href="routes.socialLogin.replace('{provider}', 'facebook')" class="bh-social-icon-btn facebook" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a v-if="social.twitter" :href="routes.socialLogin.replace('{provider}', 'twitter')" class="bh-social-icon-btn twitter" aria-label="X (Twitter)"><i class="fa-brands fa-x-twitter"></i></a>
                <a v-if="social.apple" :href="routes.socialLogin.replace('{provider}', 'apple')" class="bh-social-icon-btn apple" aria-label="Apple"><i class="fa-brands fa-apple"></i></a>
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
            <i class="fa-solid fa-arrow-left"></i>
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
}

.bh-form__input {
    width: 100%;
    height: 44px;
    padding: 0.65rem 0.875rem;
    border: 1.5px solid #CBD5E1;
    border-radius: 8px;
    font-size: 0.9375rem;
    background: #FFFFFF;
    color: #0F172A;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.bh-form__input:focus {
    outline: none;
    border-color: #081B33;
    box-shadow: 0 0 0 3px rgba(8, 27, 51, 0.08);
}

.bh-form__input--with-icon {
    padding-right: 2.75rem;
}

.bh-form__input--error {
    border-color: #E11D48 !important;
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
    border-radius: 8px;
    font-size: 0.9375rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%));
    color: #FFFFFF;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(184, 23, 104, 0.25);
    transition: transform 0.15s ease, opacity 0.15s ease, box-shadow 0.15s ease;
}

.bh-btn--block:hover:not(:disabled) {
    transform: translateY(-1px);
    opacity: 0.97;
    box-shadow: 0 6px 16px rgba(184, 23, 104, 0.35);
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
    height: 42px;
    background: #FFFFFF;
    border: 1.5px solid #CBD5E1;
    border-radius: 8px;
    color: #1E293B;
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    transition: all 0.15s ease;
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
