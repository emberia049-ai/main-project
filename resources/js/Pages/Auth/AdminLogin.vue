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
    registerHref: { type: String, default: '' },
    demoMode: { type: Boolean, default: false },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({
    email: '',
    password: '',
    remember: false,
    user_type: 'admin',
})

const showPassword = ref(false)

function submit() {
    form.post(props.routes.login)
}

function autoFill() {
    form.email = 'admin@bighouz.com'
    form.password = '123456'
}

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <!-- Top Contextual Alert Banner -->
    <div v-if="form.errors.email || form.errors.password" class="bh-auth-alert" role="alert">
        <i class="fa-solid fa-circle-exclamation bh-auth-alert__icon"></i>
        <div class="bh-auth-alert__content">
            <span class="bh-auth-alert__title">{{ form.errors.email ? 'Account Notice' : 'Authentication Failed' }}</span>
            <span class="bh-auth-alert__desc">{{ form.errors.email || form.errors.password }}</span>
        </div>
    </div>

    <!-- Admin Environment Notice -->
    <div class="bh-admin-badge-notice">
        <i class="fa-solid fa-lock bh-admin-badge-notice__icon"></i>
        <span>Authorized Personnel Only &bull; Elevated Operations Desk</span>
    </div>

    <form class="bh-form" @submit.prevent="submit">
        <div class="bh-form__group">
            <label for="email" class="bh-form__label">{{ labels.email }}</label>
            <input
                id="email"
                v-model="form.email"
                type="email"
                class="bh-form__input"
                :class="{ 'bh-form__input--error': form.errors.email }"
                :placeholder="labels.emailPlaceholder || 'admin@bighouz.com'"
                name="email"
                autocomplete="email"
            />
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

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

        <div class="bh-form__row">
            <label class="bh-form__check">
                <input v-model="form.remember" type="checkbox" name="remember" class="bh-form__checkbox" />
                <span class="bh-form__check-label">{{ labels.rememberMe }}</span>
            </label>
        </div>

        <div class="bh-form__submit">
            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block" :disabled="form.processing">
                <i v-if="form.processing" class="fa-solid fa-circle-notch fa-spin bh-btn__spinner"></i>
                <span>{{ form.processing ? 'Verifying...' : labels.login }}</span>
            </button>
        </div>
    </form>

    <div v-if="demoMode" class="bh-form__demo">
        <button type="button" class="bh-btn bh-btn--secondary bh-btn--demo" @click="autoFill">
            <i class="fa-solid fa-key"></i>
            <span>{{ labels.copy || 'Fill Demo Credentials' }}</span>
        </button>
    </div>

    <div class="bh-form__footer-links">
        <a :href="previousUrl()" class="bh-form__back">
            <i class="fa-solid fa-arrow-left"></i>
            <span>{{ labels.backToPrevious }}</span>
        </a>
    </div>
</template>

<style scoped>
/* Notice Banner */
.bh-admin-badge-notice {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: #081B33;
    color: #94A3B8;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-bottom: 1.125rem;
}

.bh-admin-badge-notice__icon {
    color: #F59E0B;
    font-size: 0.8rem;
}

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

/* Remember Me */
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

/* Demo Credentials Action */
.bh-form__demo {
    margin-bottom: 1rem;
    text-align: center;
}

.bh-btn--demo {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    font-size: 0.8125rem;
    font-weight: 600;
    border-radius: 6px;
    background: #F1F5F9;
    color: #334155;
    border: 1px solid #CBD5E1;
    cursor: pointer;
    transition: all 0.15s ease;
}

.bh-btn--demo:hover {
    background: #081B33;
    color: #FFFFFF;
    border-color: #081B33;
}

/* Footer Links */
.bh-form__footer-links {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #F1F5F9;
    text-align: center;
}

.bh-form__back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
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
