<script setup>
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    balance: { type: String, required: true },
    rawBalance: { type: Number, default: 0 },
    transactions: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    transferPaymentMethods: { type: Array, default: () => [] },
    manualPaymentMethods: { type: Array, default: () => [] },
    offlinePaymentActive: { type: Boolean, default: false },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const showDepositModal = ref(false)
const depositAmount = ref('')
const selectedMethodSlug = ref('')
const receiptFile = ref(null)
const isSubmitting = ref(false)

const selectedMethod = computed(() => {
    return props.transferPaymentMethods.find(m => m.slug === selectedMethodSlug.value) || null
})

function onFileSelected(event) {
    receiptFile.value = event.target.files?.[0] || null
}

function submitDeposit() {
    if (!depositAmount.value || !receiptFile.value) return
    isSubmitting.value = true

    const data = new FormData()
    data.append('amount', depositAmount.value)
    data.append('payment_method', selectedMethodSlug.value)
    data.append('payment_receipt', receiptFile.value)

    router.post(props.routes.depositStore, data, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false
            showDepositModal.value = false
            depositAmount.value = ''
            selectedMethodSlug.value = ''
            receiptFile.value = null
        },
    })
}
</script>

<template>
    <Head :title="pageTitle" />

    <section class="bh-customer-wallet" aria-labelledby="bh-wallet-title">
        <header class="bh-card bh-wallet-header">
            <div>
                <p class="bh-wallet-eyebrow">{{ labels.customerWorkspace }}</p>
                <h1 id="bh-wallet-title" class="bh-heading">{{ pageTitle }}</h1>
            </div>
            <div class="bh-wallet-actions">
                <Link :href="routes.depositRequests" class="bh-btn bh-btn--outline">
                    {{ labels.depositRequests }}
                </Link>
                <button type="button" class="bh-btn bh-btn--primary" @click="showDepositModal = true">
                    + {{ labels.rechargeWallet }}
                </button>
            </div>
        </header>

        <!-- Balance & Action Cards -->
        <div class="bh-wallet-cards">
            <div class="bh-card bh-balance-card">
                <span class="bh-balance-label">{{ labels.walletBalance }}</span>
                <span class="bh-balance-amount">{{ balance }}</span>
            </div>
            <div class="bh-card bh-action-card" @click="showDepositModal = true">
                <div class="bh-action-icon">+</div>
                <div>
                    <h2 class="bh-action-title">{{ labels.rechargeWallet }}</h2>
                    <p class="bh-action-sub">{{ labels.depositHelp }}</p>
                </div>
            </div>
        </div>

        <!-- History Table -->
        <div class="bh-card bh-table-wrap">
            <h2 class="bh-subheading">{{ labels.walletHistory }}</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ labels.amount }}</th>
                        <th>{{ labels.type }}</th>
                        <th>{{ labels.source }}</th>
                        <th>{{ labels.description }}</th>
                        <th class="bh-text-right">{{ labels.date }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(tx, index) in transactions" :key="tx.id">
                        <td class="bh-muted">{{ String(index + 1).padStart(2, '0') }}</td>
                        <td :class="tx.type === 'credit' ? 'bh-text-success' : 'bh-text-danger'" class="bh-strong">
                            {{ tx.formattedAmount }}
                        </td>
                        <td>
                            <span class="bh-badge" :class="tx.type === 'credit' ? 'bh-badge--success' : 'bh-badge--warning'">
                                {{ tx.type }}
                            </span>
                        </td>
                        <td>{{ tx.source }}</td>
                        <td class="bh-muted">{{ tx.description || '—' }}</td>
                        <td class="bh-text-right bh-muted">{{ tx.date }}</td>
                    </tr>
                    <tr v-if="transactions.length === 0">
                        <td colspan="6" class="bh-empty-cell">{{ labels.empty }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination -->
            <nav v-if="pagination.links && pagination.links.length > 3" class="bh-pagination" :aria-label="labels.pagination">
                <template v-for="(link, i) in pagination.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="bh-pagination__link"
                        :class="{ 'is-active': link.active }"
                        preserve-scroll
                    >
                        {{ link.label }}
                    </Link>
                    <span v-else class="bh-pagination__link is-disabled">{{ link.label }}</span>
                </template>
            </nav>
        </div>

        <!-- Submit Deposit Modal -->
        <div v-if="showDepositModal" class="bh-modal-backdrop" @click.self="showDepositModal = false">
            <div class="bh-modal" role="dialog" aria-modal="true" aria-labelledby="bh-deposit-modal-title">
                <header class="bh-modal__header">
                    <h2 id="bh-deposit-modal-title" class="bh-subheading">{{ labels.submitDeposit }}</h2>
                    <button type="button" class="bh-modal__close" @click="showDepositModal = false">&#10005;</button>
                </header>
                <form @submit.prevent="submitDeposit" class="bh-form">
                    <div class="bh-field">
                        <label for="deposit-amount">{{ labels.amount }} *</label>
                        <input
                            id="deposit-amount"
                            v-model="depositAmount"
                            type="number"
                            step="0.01"
                            min="1"
                            required
                            class="bh-input"
                            placeholder="0.00"
                        />
                    </div>

                    <div v-if="transferPaymentMethods.length > 0" class="bh-field">
                        <label for="deposit-method">{{ labels.paymentMethod }}</label>
                        <select id="deposit-method" v-model="selectedMethodSlug" class="bh-input">
                            <option value="">{{ labels.selectMethod }}</option>
                            <option v-for="m in transferPaymentMethods" :key="m.id" :value="m.slug">
                                {{ m.title }}
                            </option>
                        </select>
                    </div>

                    <div v-if="selectedMethod" class="bh-method-preview">
                        <p v-if="selectedMethod.accountTitle"><strong>Account Title:</strong> {{ selectedMethod.accountTitle }}</p>
                        <p v-if="selectedMethod.accountNo"><strong>Account No:</strong> {{ selectedMethod.accountNo }}</p>
                        <p v-if="selectedMethod.iban"><strong>IBAN:</strong> {{ selectedMethod.iban }}</p>
                    </div>

                    <div class="bh-field">
                        <label for="deposit-receipt">{{ labels.uploadReceipt }} *</label>
                        <input
                            id="deposit-receipt"
                            type="file"
                            accept="image/*,application/pdf"
                            required
                            class="bh-input"
                            @change="onFileSelected"
                        />
                        <span class="bh-field-help">{{ labels.receiptHelp }}</span>
                    </div>

                    <footer class="bh-modal__footer">
                        <button type="button" class="bh-btn bh-btn--outline" @click="showDepositModal = false">
                            {{ labels.cancel }}
                        </button>
                        <button type="submit" class="bh-btn bh-btn--primary" :disabled="isSubmitting">
                            {{ isSubmitting ? '...' : labels.submit }}
                        </button>
                    </footer>
                </form>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-customer-wallet {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.bh-wallet-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding: 1.5rem;
}
.bh-wallet-eyebrow {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-brand-berry, #a91560);
    margin-bottom: 0.25rem;
    text-transform: uppercase;
}
.bh-wallet-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}
.bh-wallet-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 1.25rem;
}
.bh-balance-card {
    background: linear-gradient(135deg, var(--color-brand-navy, #13263c) 0%, #1e3b5e 100%);
    color: #ffffff;
    padding: 1.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    border-radius: 4px;
}
.bh-balance-label {
    font-size: 0.875rem;
    color: rgba(255, 255, 255, 0.75);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.bh-balance-amount {
    font-size: 2rem;
    font-weight: 800;
    line-height: 1.2;
}
.bh-action-card {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 1.75rem;
    cursor: pointer;
    background: #ffffff;
    border: 1px dashed var(--color-slate-light, #d1d8e0);
    transition: all 0.2s ease-in-out;
}
.bh-action-card:hover {
    border-color: var(--color-brand-berry, #a91560);
    background: var(--color-canvas, #f5f7f9);
}
.bh-action-icon {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--color-brand-navy, #13263c);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 700;
    flex-shrink: 0;
}
.bh-action-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 0;
}
.bh-action-sub {
    font-size: 0.8125rem;
    color: var(--color-slate, #627592);
    margin: 0.25rem 0 0;
}
.bh-table-wrap {
    padding: 1.5rem;
    overflow-x: auto;
}
.bh-subheading {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin-bottom: 1rem;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}
th {
    text-align: left;
    padding: 0.75rem 1rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate, #627592);
    border-bottom: 2px solid var(--color-canvas, #f5f7f9);
}
td {
    padding: 1rem;
    border-bottom: 1px solid var(--color-canvas, #f5f7f9);
}
.bh-text-success { color: #10b981; }
.bh-text-danger { color: #ef4444; }
.bh-strong { font-weight: 700; }
.bh-muted { color: var(--color-slate, #627592); }
.bh-text-right { text-align: right; }
.bh-empty-cell {
    text-align: center;
    padding: 2.5rem;
    color: var(--color-slate, #627592);
}
.bh-badge {
    display: inline-block;
    padding: 0.25rem 0.625rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 9999px;
    text-transform: capitalize;
}
.bh-badge--success { background: #d1fae5; color: #065f46; }
.bh-badge--warning { background: #fef3c7; color: #92400e; }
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
.bh-pagination {
    display: flex;
    justify-content: flex-end;
    gap: 0.25rem;
    margin-top: 1.25rem;
}
.bh-pagination__link {
    padding: 0.375rem 0.75rem;
    font-size: 0.8125rem;
    border: 1px solid var(--color-slate-light, #d1d8e0);
    border-radius: 4px;
    color: var(--color-brand-navy, #13263c);
    text-decoration: none;
}
.bh-pagination__link.is-active {
    background: var(--color-brand-berry, #a91560);
    color: #ffffff;
    border-color: var(--color-brand-berry, #a91560);
}
.bh-pagination__link.is-disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.bh-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(19, 38, 60, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 1rem;
}
.bh-modal {
    background: #ffffff;
    border-radius: 6px;
    max-width: 520px;
    width: 100%;
    padding: 1.75rem;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}
.bh-modal__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.25rem;
}
.bh-modal__close {
    background: none;
    border: none;
    font-size: 1.25rem;
    cursor: pointer;
    color: var(--color-slate, #627592);
}
.bh-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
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
.bh-field-help {
    font-size: 0.75rem;
    color: var(--color-slate, #627592);
}
.bh-method-preview {
    background: var(--color-canvas, #f5f7f9);
    padding: 0.75rem 1rem;
    border-radius: 4px;
    font-size: 0.8125rem;
}
.bh-method-preview p { margin: 0.25rem 0; }
.bh-modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    margin-top: 1rem;
}
</style>
