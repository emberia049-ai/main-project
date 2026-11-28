<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    user: { type: Object, required: true },
    addresses: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const name = ref(props.user.name || '')
const phone = ref(props.user.phone || '')
const newPassword = ref('')
const confirmPassword = ref('')
const isSubmitting = ref(false)
const message = ref('')
const errorMessage = ref('')

function updateProfile() {
    if (newPassword.value && newPassword.value !== confirmPassword.value) {
        errorMessage.value = props.labels.passwordMismatch
        return
    }
    errorMessage.value = ''
    isSubmitting.value = true

    router.post(props.routes.updateProfile, {
        name: name.value,
        phone: phone.value,
        new_password: newPassword.value || null,
        confirm_password: confirmPassword.value || null,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            message.value = props.labels.updateSuccess
            newPassword.value = ''
            confirmPassword.value = ''
            setTimeout(() => { message.value = '' }, 4000)
        },
        onError: () => {
            errorMessage.value = props.labels.updateError
        },
        onFinish: () => {
            isSubmitting.value = false
        },
    })
}
</script>

<template>
    <Head :title="pageTitle" />

    <section class="bh-customer-profile bh-page-shell" aria-labelledby="bh-profile-title">
        <header class="bh-card bh-header">
            <div>
                <p class="bh-eyebrow">{{ labels.customerWorkspace }}</p>
                <h1 id="bh-profile-title" class="bh-heading">{{ pageTitle }}</h1>
            </div>
            <div class="bh-header-actions">
                <Link :href="routes.dashboard" class="bh-btn bh-btn--outline">
                    &larr; {{ labels.backToDashboard }}
                </Link>
            </div>
        </header>

        <div v-if="message" class="bh-alert bh-alert--success">
            {{ message }}
        </div>
        <div v-if="errorMessage" class="bh-alert bh-alert--danger">
            {{ errorMessage }}
        </div>

        <!-- Basic Info Form -->
        <div class="bh-card bh-form-card">
            <h2 class="bh-subheading">{{ labels.basicInfo }}</h2>
            <form @submit.prevent="updateProfile" class="bh-form">
                <div class="bh-form-grid">
                    <div class="bh-field">
                        <label for="profile-name">{{ labels.yourName }} *</label>
                        <input
                            id="profile-name"
                            v-model="name"
                            type="text"
                            required
                            class="bh-input"
                            :placeholder="labels.yourName"
                        />
                    </div>

                    <div class="bh-field">
                        <label for="profile-phone">{{ labels.yourPhone }}</label>
                        <input
                            id="profile-phone"
                            v-model="phone"
                            type="tel"
                            class="bh-input"
                            :placeholder="labels.yourPhone"
                        />
                    </div>

                    <div class="bh-field">
                        <label for="profile-email">{{ labels.emailAddress }}</label>
                        <input
                            id="profile-email"
                            :value="user.email"
                            type="email"
                            disabled
                            class="bh-input is-disabled"
                        />
                    </div>
                </div>

                <hr class="bh-divider" />

                <h3 class="bh-section-title">{{ labels.changePassword }}</h3>
                <div class="bh-form-grid">
                    <div class="bh-field">
                        <label for="profile-password">{{ labels.newPassword }}</label>
                        <input
                            id="profile-password"
                            v-model="newPassword"
                            type="password"
                            class="bh-input"
                            :placeholder="labels.newPassword"
                        />
                    </div>

                    <div class="bh-field">
                        <label for="profile-confirm-password">{{ labels.confirmPassword }}</label>
                        <input
                            id="profile-confirm-password"
                            v-model="confirmPassword"
                            type="password"
                            class="bh-input"
                            :placeholder="labels.confirmPassword"
                        />
                    </div>
                </div>

                <div class="bh-form-footer">
                    <button type="submit" class="bh-btn bh-btn--primary" :disabled="isSubmitting">
                        {{ isSubmitting ? '...' : labels.saveChanges }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Addresses Overview -->
        <div class="bh-card bh-address-card">
            <div class="bh-address-header">
                <div>
                    <h2 class="bh-subheading">{{ labels.savedAddresses }}</h2>
                    <p class="bh-subtext">{{ labels.manageDeliveryAddresses }}</p>
                </div>
                <Link :href="routes.addresses" class="bh-btn bh-btn--outline">
                    {{ labels.manageAddresses }} &rarr;
                </Link>
            </div>

            <div v-if="addresses.length > 0" class="bh-addresses-grid">
                <div v-for="addr in addresses" :key="addr.id" class="bh-address-item">
                    <div class="bh-address-badge">
                        <span class="bh-badge bh-badge--info">{{ addr.type || 'Home' }}</span>
                        <span v-if="addr.set_default" class="bh-badge bh-badge--success">{{ labels.default }}</span>
                    </div>
                    <p class="bh-address-text">{{ addr.address }}</p>
                    <p class="bh-address-sub">
                        {{ [addr.city, addr.state, addr.country].filter(Boolean).join(', ') }}
                    </p>
                    <p v-if="addr.phone" class="bh-address-phone">&#128222; {{ addr.phone }}</p>
                </div>
            </div>
            <div v-else class="bh-empty-cell">
                <p>{{ labels.noAddressesFound }}</p>
                <Link :href="routes.addresses" class="bh-btn bh-btn--primary bh-btn--sm mt-2">
                    + {{ labels.addAddress }}
                </Link>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-customer-profile {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.bh-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding: 1.5rem;
}
.bh-eyebrow {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-brand-berry, #a91560);
    margin-bottom: 0.25rem;
    text-transform: uppercase;
}
.bh-subtext {
    font-size: 0.8125rem;
    color: var(--color-slate, #627592);
    margin: 0.25rem 0 0;
}
.bh-alert {
    padding: 1rem 1.25rem;
    border-radius: 4px;
    font-size: 0.875rem;
    font-weight: 500;
}
.bh-alert--success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.bh-alert--danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.bh-form-card,
.bh-address-card {
    padding: 1.5rem;
}
.bh-subheading {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 0 0 1rem;
}
.bh-section-title {
    font-size: 0.9375rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 1rem 0;
}
.bh-divider {
    border: 0;
    border-top: 1px solid var(--color-slate-light, #e2e8f0);
    margin: 1.5rem 0;
}
.bh-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.25rem;
}
.bh-field {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}
.bh-field label {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--color-brand-navy, #13263c);
}
.bh-input {
    width: 100%;
    padding: 0.625rem 0.75rem;
    border: 1px solid var(--color-slate-light, #d1d8e0);
    border-radius: 4px;
    font-size: 0.875rem;
}
.bh-input:focus {
    outline: none;
    border-color: var(--color-brand-berry, #a91560);
}
.bh-input.is-disabled {
    background: var(--color-canvas, #f5f7f9);
    cursor: not-allowed;
    color: var(--color-slate, #627592);
}
.bh-form-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 1.5rem;
}
.bh-address-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.25rem;
}
.bh-addresses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1rem;
}
.bh-address-item {
    border: 1px solid var(--color-slate-light, #e2e8f0);
    border-radius: 4px;
    padding: 1rem;
    background: var(--color-canvas, #f5f7f9);
}
.bh-address-badge {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}
.bh-address-text {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-brand-navy, #13263c);
    margin: 0 0 0.25rem;
}
.bh-address-sub {
    font-size: 0.8125rem;
    color: var(--color-slate, #627592);
    margin: 0 0 0.25rem;
}
.bh-address-phone {
    font-size: 0.75rem;
    color: var(--color-slate, #627592);
    margin: 0;
}
.bh-empty-cell {
    text-align: center;
    padding: 2rem;
    color: var(--color-slate, #627592);
}
.bh-badge {
    display: inline-block;
    padding: 0.2rem 0.5rem;
    font-size: 0.7rem;
    font-weight: 600;
    border-radius: 9999px;
    text-transform: capitalize;
}
.bh-badge--info { background: #e0f2fe; color: #0369a1; }
.bh-badge--success { background: #d1fae5; color: #065f46; }
.bh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    border: 1px solid transparent;
    transition: background 0.15s ease-in-out;
}
.bh-btn--primary {
    background: var(--color-brand-berry, #a91560);
    color: #ffffff;
}
.bh-btn--primary:hover {
    background: #8e1251;
}
.bh-btn--outline {
    background: transparent;
    border-color: var(--color-slate-light, #d1d8e0);
    color: var(--color-brand-navy, #13263c);
}
.bh-btn--outline:hover {
    background: var(--color-canvas, #f5f7f9);
}
.bh-btn--sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}
</style>
