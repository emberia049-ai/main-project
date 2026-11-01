<script setup>
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import DeliveryLayout from '../../Layouts/DeliveryLayout.vue'

defineOptions({ layout: DeliveryLayout })

const props = defineProps({
    pageTitle: { type: String, default: 'Delivery Partner Profile' },
    user: { type: Object, required: true },
    deliveryBoy: {
        type: Object,
        default: () => ({
            id: null,
            total_collection: '$0.00',
            total_earning: '$0.00',
            vehicle_type: 'Motorcycle',
            vehicle_plate: 'N/A',
            working_area: 'Central District',
        }),
    },
    routes: { type: Object, required: true },
    labels: {
        type: Object,
        default: () => ({
            title: 'Delivery Partner Profile',
            subtitle: 'Manage your delivery partner credentials, contact details, and vehicle information.',
            personalInfo: 'Personal Information',
            operationalInfo: 'Operational & Vehicle Data',
            name: 'Full Name',
            email: 'Email Address',
            phone: 'Contact Number',
            vehicleType: 'Assigned Vehicle',
            vehiclePlate: 'License Plate / ID',
            operatingZone: 'Operating Zone',
            saveChanges: 'Save Profile Changes',
            earningsToDate: 'Earnings to Date',
            totalCashCollected: 'Total Cash Collected',
        }),
    },
})

const form = useForm({
    name: props.user.name || '',
    phone: props.user.phone || '',
})

function submit() {
    if (!props.routes.updateProfile) return
    form.post(props.routes.updateProfile, {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head :title="pageTitle" />

    <div class="bh-delivery-profile">
        <header class="bh-profile-header">
            <div>
                <h1 class="bh-profile-header__title">{{ labels.title }}</h1>
                <p class="bh-profile-header__subtitle">{{ labels.subtitle }}</p>
            </div>
            <Link :href="routes.dashboard" class="bh-btn bh-btn--outline">
                &larr; Return to Dashboard
            </Link>
        </header>

        <!-- Stats Overview -->
        <div class="bh-profile-stats">
            <div class="bh-profile-stat-box bh-profile-stat-box--earned">
                <span class="bh-profile-stat-box__icon">💸</span>
                <div>
                    <span class="bh-profile-stat-box__label">{{ labels.earningsToDate }}</span>
                    <strong class="bh-profile-stat-box__val">{{ deliveryBoy.total_earning }}</strong>
                </div>
            </div>
            <div class="bh-profile-stat-box bh-profile-stat-box--collected">
                <span class="bh-profile-stat-box__icon">📦</span>
                <div>
                    <span class="bh-profile-stat-box__label">{{ labels.totalCashCollected }}</span>
                    <strong class="bh-profile-stat-box__val">{{ deliveryBoy.total_collection }}</strong>
                </div>
            </div>
        </div>

        <div class="bh-profile-grid">
            <!-- Profile Details Form -->
            <section class="bh-profile-card">
                <h2 class="bh-profile-card__title">{{ labels.personalInfo }}</h2>
                <form @submit.prevent="submit" class="bh-profile-form">
                    <div class="bh-form-group">
                        <label for="prof-name" class="bh-form-label">{{ labels.name }}</label>
                        <input
                            id="prof-name"
                            v-model="form.name"
                            type="text"
                            class="bh-form-input"
                            required
                        >
                    </div>

                    <div class="bh-form-group">
                        <label for="prof-email" class="bh-form-label">{{ labels.email }}</label>
                        <input
                            id="prof-email"
                            :value="user.email"
                            type="email"
                            class="bh-form-input"
                            disabled
                        >
                        <span class="bh-form-help">Email cannot be changed directly for verified partners.</span>
                    </div>

                    <div class="bh-form-group">
                        <label for="prof-phone" class="bh-form-label">{{ labels.phone }}</label>
                        <input
                            id="prof-phone"
                            v-model="form.phone"
                            type="text"
                            class="bh-form-input"
                        >
                    </div>

                    <div class="bh-form-actions">
                        <button
                            type="submit"
                            class="bh-btn bh-btn--primary"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Saving...' : labels.saveChanges }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- Operational & Vehicle Info -->
            <section class="bh-profile-card">
                <h2 class="bh-profile-card__title">{{ labels.operationalInfo }}</h2>
                <div class="bh-op-list">
                    <div class="bh-op-item">
                        <span class="bh-op-item__label">{{ labels.vehicleType }}</span>
                        <strong class="bh-op-item__val">{{ deliveryBoy.vehicle_type }}</strong>
                    </div>
                    <div class="bh-op-item">
                        <span class="bh-op-item__label">{{ labels.vehiclePlate }}</span>
                        <strong class="bh-op-item__val">{{ deliveryBoy.vehicle_plate }}</strong>
                    </div>
                    <div class="bh-op-item">
                        <span class="bh-op-item__label">{{ labels.operatingZone }}</span>
                        <strong class="bh-op-item__val">{{ deliveryBoy.working_area }}</strong>
                    </div>
                    <div class="bh-op-item">
                        <span class="bh-op-item__label">Partner Status</span>
                        <span class="bh-badge bh-badge--verified">Verified Active</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.bh-delivery-profile {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.bh-profile-header {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.bh-profile-header__title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 0.25rem 0;
}

.bh-profile-header__subtitle {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
}

.bh-profile-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1rem;
}

.bh-profile-stat-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.bh-profile-stat-box__icon {
    font-size: 2rem;
}

.bh-profile-stat-box__label {
    display: block;
    font-size: 0.8125rem;
    color: #64748b;
    margin-bottom: 0.125rem;
}

.bh-profile-stat-box__val {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
}

.bh-profile-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1.5rem;
}

.bh-profile-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.5rem;
}

.bh-profile-card__title {
    font-size: 1.125rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 1.25rem 0;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid #f1f5f9;
}

.bh-profile-form {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.bh-form-group {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}

.bh-form-label {
    font-size: 0.875rem;
    font-weight: 600;
    color: #334155;
}

.bh-form-input {
    border: 1px solid #cbd5e1;
    border-radius: 0.375rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    color: #0f172a;
}

.bh-form-input:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
}

.bh-form-input:disabled {
    background: #f8fafc;
    color: #64748b;
    cursor: not-allowed;
}

.bh-form-help {
    font-size: 0.75rem;
    color: #64748b;
}

.bh-op-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.bh-op-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f8fafc;
}

.bh-op-item__label {
    font-size: 0.875rem;
    color: #64748b;
}

.bh-op-item__val {
    font-size: 0.875rem;
    color: #0f172a;
}

.bh-badge--verified {
    background: #dcfce7;
    color: #15803d;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.25rem 0.5rem;
    border-radius: 9999px;
}

.bh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    font-weight: 600;
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
}

.bh-btn--primary {
    background: #2563eb;
    color: #ffffff;
}

.bh-btn--primary:hover:not(:disabled) {
    background: #1d4ed8;
}

.bh-btn--primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.bh-btn--outline {
    border-color: #cbd5e1;
    color: #334155;
    background: #ffffff;
}

.bh-btn--outline:hover {
    background: #f8fafc;
    border-color: #94a3b8;
}
</style>

