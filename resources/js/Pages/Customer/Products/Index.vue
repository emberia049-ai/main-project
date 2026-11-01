<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    remainingUploads: { type: Number, default: 0 },
    currentPackage: { type: Object, default: null },
    products: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

function toggleStatus(product) {
    const nextStatus = product.status === 1 ? 0 : 1
    router.post(props.routes.updateStatus, {
        id: product.id,
        status: nextStatus,
    }, {
        preserveScroll: true,
    })
}

function confirmDelete(url) {
    if (window.confirm(props.labels.confirmDelete || 'Are you sure you want to delete this product?')) {
        router.get(url, {}, { preserveScroll: true })
    }
}
</script>

<template>
    <Head :title="pageTitle" />

    <section class="bh-customer-products" aria-labelledby="bh-products-title">
        <!-- Header -->
        <header class="bh-card bh-header">
            <div>
                <p class="bh-eyebrow">{{ labels.customerWorkspace }}</p>
                <h1 id="bh-products-title" class="bh-heading">{{ pageTitle }}</h1>
            </div>
            <div class="bh-header-actions">
                <Link :href="routes.packages" class="bh-btn bh-btn--outline">
                    {{ labels.upgradePackage }}
                </Link>
                <Link :href="routes.create" class="bh-btn bh-btn--primary">
                    + {{ labels.addNewProduct }}
                </Link>
            </div>
        </header>

        <!-- Metrics row -->
        <div class="bh-metrics-grid">
            <!-- Remaining uploads -->
            <div class="bh-card bh-metric-card bh-metric-card--navy">
                <span class="bh-metric-label">{{ labels.remainingUploads }}</span>
                <span class="bh-metric-value">{{ remainingUploads }}</span>
            </div>

            <!-- Current Package -->
            <div class="bh-card bh-metric-card">
                <span class="bh-metric-label">{{ labels.currentPackage }}</span>
                <span class="bh-metric-sub">
                    {{ currentPackage ? currentPackage.name : labels.noPackageFound }}
                </span>
                <Link :href="routes.packages" class="bh-metric-link">
                    {{ labels.upgradePackage }} &rarr;
                </Link>
            </div>

            <!-- Action card -->
            <Link :href="routes.create" class="bh-card bh-metric-card bh-action-card">
                <span class="bh-action-icon">+</span>
                <div>
                    <h2 class="bh-action-title">{{ labels.addNewProduct }}</h2>
                    <p class="bh-action-sub">{{ labels.listYourItems }}</p>
                </div>
            </Link>
        </div>

        <!-- Products table -->
        <div class="bh-card bh-table-wrap">
            <h2 class="bh-subheading">{{ labels.allProducts }}</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ labels.product }}</th>
                        <th>{{ labels.price }}</th>
                        <th>{{ labels.availableStatus }}</th>
                        <th>{{ labels.adminStatus }}</th>
                        <th class="bh-text-right">{{ labels.options }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(prod, index) in products" :key="prod.id">
                        <td class="bh-muted">{{ String(index + 1).padStart(2, '0') }}</td>
                        <td>
                            <div class="bh-prod-cell">
                                <img
                                    v-if="prod.thumbnail"
                                    :src="prod.thumbnail"
                                    :alt="prod.name"
                                    class="bh-prod-thumb"
                                />
                                <div v-else class="bh-prod-thumb bh-prod-thumb--placeholder">&#128230;</div>
                                <span class="bh-strong">{{ prod.name }}</span>
                            </div>
                        </td>
                        <td class="bh-strong">{{ prod.formattedPrice }}</td>
                        <td>
                            <button
                                type="button"
                                class="bh-toggle-btn"
                                :class="{ 'is-active': prod.status === 1 }"
                                @click="toggleStatus(prod)"
                            >
                                <span class="bh-toggle-indicator"></span>
                                <span class="bh-toggle-text">
                                    {{ prod.status === 1 ? labels.available : labels.hidden }}
                                </span>
                            </button>
                        </td>
                        <td>
                            <span
                                class="bh-badge"
                                :class="prod.published === 1 ? 'bh-badge--success' : 'bh-badge--warning'"
                            >
                                {{ prod.published === 1 ? labels.published : labels.pending }}
                            </span>
                        </td>
                        <td class="bh-text-right">
                            <div class="bh-row-actions">
                                <Link :href="prod.editUrl" class="bh-icon-btn" :title="labels.edit">
                                    &#9998;
                                </Link>
                                <button
                                    type="button"
                                    class="bh-icon-btn bh-icon-btn--danger"
                                    :title="labels.delete"
                                    @click="confirmDelete(prod.destroyUrl)"
                                >
                                    &#128465;
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="products.length === 0">
                        <td colspan="6" class="bh-empty-cell">{{ labels.noProductsFound }}</td>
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
.bh-customer-products {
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
.bh-metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.25rem;
}
.bh-metric-card {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.5rem;
}
.bh-metric-card--navy {
    background: linear-gradient(135deg, var(--color-brand-navy, #13263c) 0%, #1e3b5e 100%);
    color: #ffffff;
}
.bh-metric-card--navy .bh-metric-label {
    color: rgba(255, 255, 255, 0.75);
}
.bh-metric-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate, #627592);
    letter-spacing: 0.04em;
}
.bh-metric-value {
    font-size: 2rem;
    font-weight: 800;
    line-height: 1.2;
}
.bh-metric-sub {
    font-size: 1rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
}
.bh-metric-link {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--color-brand-berry, #a91560);
    text-decoration: none;
    margin-top: 0.25rem;
}
.bh-action-card {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 1rem;
    cursor: pointer;
    text-decoration: none;
    border: 1px dashed var(--color-slate-light, #d1d8e0);
    transition: all 0.15s ease-in-out;
}
.bh-action-card:hover {
    border-color: var(--color-brand-berry, #a91560);
    background: var(--color-canvas, #f5f7f9);
}
.bh-action-icon {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--color-brand-navy, #13263c);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    font-weight: 700;
    flex-shrink: 0;
}
.bh-action-title {
    font-size: 0.9375rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 0;
}
.bh-action-sub {
    font-size: 0.75rem;
    color: var(--color-slate, #627592);
    margin: 0.2rem 0 0;
}
.bh-table-wrap {
    padding: 1.5rem;
    overflow-x: auto;
}
.bh-subheading {
    font-size: 1.125rem;
    font-weight: 700;
    color: var(--color-brand-navy, #13263c);
    margin: 0 0 1rem;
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
    vertical-align: middle;
}
.bh-prod-cell {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.bh-prod-thumb {
    width: 48px;
    height: 48px;
    border-radius: 4px;
    object-fit: cover;
    background: var(--color-canvas, #f5f7f9);
}
.bh-prod-thumb--placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}
.bh-strong { font-weight: 700; }
.bh-muted { color: var(--color-slate, #627592); }
.bh-text-right { text-align: right; }
.bh-empty-cell {
    text-align: center;
    padding: 2.5rem;
    color: var(--color-slate, #627592);
}
.bh-toggle-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.25rem 0.625rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-light, #d1d8e0);
    background: var(--color-canvas, #f5f7f9);
    cursor: pointer;
    font-size: 0.75rem;
    font-weight: 600;
}
.bh-toggle-btn.is-active {
    background: #ecfdf5;
    border-color: #a7f3d0;
    color: #065f46;
}
.bh-toggle-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
}
.bh-toggle-btn.is-active .bh-toggle-indicator {
    background: #10b981;
}
.bh-badge {
    display: inline-block;
    padding: 0.2rem 0.5rem;
    font-size: 0.7rem;
    font-weight: 600;
    border-radius: 9999px;
    text-transform: uppercase;
}
.bh-badge--success { background: #d1fae5; color: #065f46; }
.bh-badge--warning { background: #fef3c7; color: #92400e; }
.bh-row-actions {
    display: inline-flex;
    gap: 0.5rem;
}
.bh-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 4px;
    border: 1px solid var(--color-slate-light, #d1d8e0);
    background: #ffffff;
    color: var(--color-brand-navy, #13263c);
    cursor: pointer;
    text-decoration: none;
    font-size: 0.875rem;
}
.bh-icon-btn:hover {
    background: var(--color-canvas, #f5f7f9);
}
.bh-icon-btn--danger:hover {
    background: #fee2e2;
    color: #991b1b;
    border-color: #fecaca;
}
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
</style>

