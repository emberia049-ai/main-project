<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    requests: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

function statusBadgeClass(status) {
    if (status === 'approved') return 'bh-badge--success'
    if (status === 'rejected') return 'bh-badge--danger'
    return 'bh-badge--warning'
}
</script>

<template>
    <Head :title="pageTitle" />

    <section class="bh-customer-deposit-requests" aria-labelledby="bh-deposit-requests-title">
        <header class="bh-card bh-header">
            <div>
                <p class="bh-eyebrow">{{ labels.customerWorkspace }}</p>
                <h1 id="bh-deposit-requests-title" class="bh-heading">{{ pageTitle }}</h1>
            </div>
            <div class="bh-header-actions">
                <Link :href="routes.walletIndex" class="bh-btn bh-btn--outline">
                    &larr; {{ labels.backToWallet }}
                </Link>
            </div>
        </header>

        <div class="bh-card bh-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ labels.sr }}</th>
                        <th>{{ labels.amount }}</th>
                        <th>{{ labels.paymentMethod }}</th>
                        <th>{{ labels.receipt }}</th>
                        <th>{{ labels.status }}</th>
                        <th class="bh-text-right">{{ labels.date }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(req, index) in requests" :key="req.id">
                        <td class="bh-muted">{{ String(index + 1).padStart(2, '0') }}</td>
                        <td class="bh-strong">{{ req.formattedAmount }}</td>
                        <td>{{ req.paymentMethod }}</td>
                        <td>
                            <a
                                v-if="req.paymentReceiptUrl"
                                :href="req.paymentReceiptUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="bh-btn bh-btn--sm bh-btn--outline"
                            >
                                {{ labels.viewReceipt }}
                            </a>
                            <span v-else class="bh-muted">—</span>
                        </td>
                        <td>
                            <span class="bh-badge" :class="statusBadgeClass(req.status)">
                                {{ req.status }}
                            </span>
                        </td>
                        <td class="bh-text-right bh-muted">{{ req.date }}</td>
                    </tr>
                    <tr v-if="requests.length === 0">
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
    </section>
</template>

<style scoped>
.bh-customer-deposit-requests {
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
.bh-header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}
.bh-table-wrap {
    padding: 1.5rem;
    overflow-x: auto;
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
.bh-badge--danger { background: #fee2e2; color: #991b1b; }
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
.bh-btn--sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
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
</style>
