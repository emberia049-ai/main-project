<script setup>
import { useForm } from '@inertiajs/vue3'
import AuthLayout from '../../Layouts/AuthLayout.vue'

defineOptions({ layout: AuthLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = useForm({
    otp: '',
})

function submit() {
    form.post(props.routes.verifyOtpSubmit)
}
</script>

<template>
    <div class="bh-otp">
        <h3 class="bh-otp__title">{{ labels.enterOtp }}</h3>
        <p class="bh-otp__hint">{{ labels.otpHint }}</p>
        <form class="bh-form" @submit.prevent="submit">
            <div class="bh-form__group">
                <input id="otp" v-model="form.otp" type="text" class="bh-form__input" :class="{ 'bh-form__input--error': form.errors.otp }" name="otp" :placeholder="labels.enterOtpInput" required />
                <span v-if="form.errors.otp" class="bh-form__error"><strong>{{ form.errors.otp }}</strong></span>
            </div>
            <button type="submit" class="bh-btn bh-btn--primary" :disabled="form.processing">{{ labels.verify }}</button>
        </form>
    </div>
</template>

<style scoped>
.bh-otp { max-width: 480px; margin: 2.5rem auto; padding: 2rem; border: 1px solid var(--bh-border); border-radius: var(--bh-radius-lg); background: var(--bh-surface); }
.bh-otp__title { font-family: var(--bh-font-heading); color: var(--bh-ink); }
.bh-otp__hint { color: var(--bh-text-soft); font-size: .875rem; }
.bh-form__group { margin-bottom: .75rem; }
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
</style>
