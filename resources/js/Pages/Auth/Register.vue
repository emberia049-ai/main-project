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
    recaptchaEnabled: { type: Boolean, default: false },
    recaptchaSiteKey: { type: String, default: '' },
    social: { type: Object, default: () => ({ facebook: false, google: false, twitter: false, apple: false }) },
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
    'g-recaptcha-response': '',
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
    if (props.recaptchaEnabled && window.grecaptcha) {
        form['g-recaptcha-response'] = window.grecaptcha.getResponse()
        if (!form['g-recaptcha-response']) {
            alert(props.labels.recaptchaRequired)
            return
        }
    }
    form.post(props.routes.register)
}

const previousUrl = () => document.referrer || props.routes.home
</script>

<template>
    <form id="reg-form" class="bh-form" @submit.prevent="submit">
        <div class="bh-form__group">
            <label for="name" class="bh-form__label">{{ labels.fullName }}</label>
            <input id="name" v-model="form.name" type="text" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.name }" :placeholder="labels.fullName" name="name" />
            <span v-if="form.errors.name" class="bh-form__error" role="alert"><strong>{{ form.errors.name }}</strong></span>
        </div>

        <div v-if="otpEnabled" class="bh-form__group">
            <template v-if="usePhone">
                <label for="phone-code" class="bh-form__label">{{ labels.phone }}</label>
                <input id="phone-code" v-model="form.phone" type="tel" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.phone }" name="phone" autocomplete="off" />
            </template>
            <template v-else>
                <label for="email" class="bh-form__label">{{ labels.email }}</label>
                <input id="email" v-model="form.email" type="email" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.email }" :placeholder="labels.email" name="email" autocomplete="off" />
            </template>
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
            <span v-if="form.errors.phone" class="bh-form__error" role="alert"><strong>{{ form.errors.phone }}</strong></span>
            <div class="bh-form__row-end">
                <button type="button" class="bh-form__link" @click="toggleEmailPhone"><i>*{{ usePhone ? labels.useEmailInstead : labels.usePhoneInstead }}</i></button>
            </div>
        </div>
        <div v-else class="bh-form__group">
            <label for="email" class="bh-form__label">{{ labels.email }}</label>
            <input id="email" v-model="form.email" type="email" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.email }" :placeholder="labels.email" name="email" />
            <span v-if="form.errors.email" class="bh-form__error" role="alert"><strong>{{ form.errors.email }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label for="password" class="bh-form__label">{{ labels.password }}</label>
            <input id="password" v-model="form.password" type="password" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.password }" :placeholder="labels.password" name="password" />
            <div class="bh-form__hint">{{ labels.passwordHint }}</div>
            <span v-if="form.errors.password" class="bh-form__error" role="alert"><strong>{{ form.errors.password }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label for="password_confirmation" class="bh-form__label">{{ labels.confirmPassword }}</label>
            <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="bh-form__input" :placeholder="labels.confirmPassword" name="password_confirmation" />
        </div>

        <div v-if="recaptchaEnabled" class="bh-form__group">
            <div class="g-recaptcha" :data-sitekey="recaptchaSiteKey"></div>
            <span v-if="form.errors['g-recaptcha-response']" class="bh-form__error" role="alert" style="display:block;"><strong>{{ form.errors['g-recaptcha-response'] }}</strong></span>
        </div>

        <div class="bh-form__group">
            <label class="bh-form__check">
                <input type="checkbox" name="checkbox_example_1" required />
                <span>{{ labels.agreePrefix }} <a :href="routes.terms" class="bh-form__link">{{ labels.termsLink }}</a></span>
            </label>
        </div>

        <div class="bh-form__submit">
            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block" :disabled="form.processing">{{ labels.createAccount }}</button>
        </div>
    </form>

    <template v-if="social.facebook || social.google || social.twitter || social.apple">
        <div class="bh-form__divider"><span>{{ labels.orJoinWith }}</span></div>
        <ul class="bh-form__social">
            <li v-if="social.facebook"><a :href="routes.socialLogin.replace('{provider}', 'facebook')" class="facebook" aria-label="Facebook"><i class="lab la-facebook-f"></i></a></li>
            <li v-if="social.google"><a :href="routes.socialLogin.replace('{provider}', 'google')" class="google" aria-label="Google"><i class="lab la-google"></i></a></li>
            <li v-if="social.twitter"><a :href="routes.socialLogin.replace('{provider}', 'twitter')" class="twitter" aria-label="Twitter"><i class="lab la-twitter"></i></a></li>
            <li v-if="social.apple"><a :href="routes.socialLogin.replace('{provider}', 'apple')" class="apple" aria-label="Apple"><i class="lab la-apple"></i></a></li>
        </ul>
    </template>

    <p class="bh-form__alt">
        {{ labels.alreadyHaveAccount }}
        <a :href="routes.login" class="bh-form__alt-link">{{ labels.logIn }}</a>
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
.bh-form__hint { text-align: right; font-size: .75rem; color: var(--bh-text-soft); margin-top: .25rem; }
.bh-form__row-end { text-align: right; }
.bh-form__check { display: inline-flex; align-items: center; gap: .35rem; font-size: .8rem; color: var(--bh-text); cursor: pointer; }
.bh-form__link { background: none; border: none; padding: 0; font-size: .75rem; color: var(--bh-text-soft); font-weight: 500; }
.bh-form__link:hover { color: var(--bh-brand); }
.bh-form__submit { margin: 1rem 0; }
.bh-btn--block { width: 100%; }
.bh-form__divider { text-align: center; margin-bottom: .75rem; }
.bh-form__divider span { background: var(--bh-surface); font-size: .75rem; color: var(--bh-text-soft); padding: 0 .5rem; }
.bh-form__social { list-style: none; display: flex; justify-content: center; gap: 1rem; padding: 0; margin: 0 0 1rem; }
.bh-form__social a { display: inline-flex; width: 36px; height: 36px; align-items: center; justify-content: center; border-radius: 50%; background: var(--bh-muted); color: var(--bh-text); font-size: 1rem; }
.bh-form__social a:hover { background: var(--bh-brand-soft); color: var(--bh-brand); }
.bh-form__alt { font-size: .75rem; color: var(--bh-text-soft); margin: 0; }
.bh-form__alt-link { margin-left: .5rem; font-size: .875rem; font-weight: 700; color: var(--bh-text); text-decoration: underline; }
.bh-form__back { display: inline-flex; align-items: center; gap: .25rem; margin-top: .75rem; font-size: .875rem; font-weight: 700; color: var(--bh-brand); max-width: fit-content; }
</style>
