<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    notice: { type: String, default: '' },
    search: { type: String, default: '' },
    products: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    importPolicy: {
        type: Object,
        default: () => ({
            commissionLabel: '',
            kycSummary: '',
            kycRoute: '',
            importBlocked: false,
            importBlockReason: null,
        }),
    },
})

const page = usePage()
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-market" aria-labelledby="bh-market-title">
        <header class="bh-seller-market__heading bh-card">
            <h1 id="bh-market-title">{{ pageTitle }}</h1>
            <p v-if="importPolicy.commissionLabel" class="bh-seller-market__policy">{{ importPolicy.commissionLabel }}</p>
            <p v-if="importPolicy.kycSummary" class="bh-seller-market__policy">
                KYC: {{ importPolicy.kycSummary }}
                <a v-if="importPolicy.kycRoute" :href="importPolicy.kycRoute">Manage KYC</a>
            </p>
            <p v-if="importPolicy.importBlockReason" class="bh-seller-market__blocked" role="alert">{{ importPolicy.importBlockReason }}</p>
            <p>{{ labels.readOnly }}</p>
            <p v-if="notice" role="status">{{ notice }}</p>
            <p v-if="errorText" role="alert">{{ errorText }}</p>
            <form :action="routes.marketplace" method="GET" role="search">
                <label class="bh-visually-hidden" for="market-search">{{ labels.searchPlaceholder }}</label>
                <input id="market-search" class="bh-input" type="search" name="search" :value="search" :placeholder="labels.searchPlaceholder">
                <button class="bh-btn bh-btn--secondary" type="submit">Search</button>
            </form>
        </header>

        <form class="bh-card" :action="routes.importSkin" method="POST" :inert="importPolicy.importBlocked">
            <h2>Direct SKIN import</h2>
            <input type="hidden" name="_token" :value="csrf">
            <label>SKIN or D-SKIN<input name="token" autocomplete="off" spellcheck="false"></label>
            <label>Commercial price<input name="commercial_price" inputmode="decimal" autocomplete="off"></label>
            <label>Margin amount<input name="margin_amount" inputmode="decimal" autocomplete="off"></label>
            <label>Margin type
                <select name="margin_type">
                    <option value="flat">Flat</option>
                    <option value="percentage">Percentage</option>
                </select>
            </label>
            <label>Stock<input name="commercial_stock" inputmode="numeric" autocomplete="off"></label>
            <label>Est. shipping days<input name="est_shipping_days" inputmode="numeric" autocomplete="off"></label>
            <label>Discount (%)<input name="discount" inputmode="decimal" autocomplete="off"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Import SKIN</button>
        </form>

        <div v-if="!products.length" class="bh-card">{{ labels.empty }}</div>
        <div v-else class="bh-market-grid">
            <article v-for="product in products" :key="product.id" class="bh-market-card bh-card">
                <h2>{{ product.name }}</h2>
                <p>Canonical price {{ product.unitPrice }}</p>
                <p v-if="product.imported">Already imported</p>
                <form v-else :action="routes.import" method="POST" :inert="importPolicy.importBlocked">
                    <input type="hidden" name="_token" :value="csrf">
                    <input type="hidden" name="product_id" :value="product.id">
                    <label>Commercial price<input :name="`commercial_price`" inputmode="decimal" autocomplete="off"></label>
                    <label>Margin amount<input name="margin_amount" inputmode="decimal" autocomplete="off"></label>
                    <label>Margin type
                        <select name="margin_type">
                            <option value="flat">Flat</option>
                            <option value="percentage">Percentage</option>
                        </select>
                    </label>
                    <label>Stock<input name="commercial_stock" inputmode="numeric" autocomplete="off"></label>
                    <label>Est. shipping days<input name="est_shipping_days" inputmode="numeric" autocomplete="off"></label>
                    <label>Discount (%)<input name="discount" inputmode="decimal" autocomplete="off"></label>
                    <button class="bh-btn bh-btn--primary" type="submit">Import</button>
                </form>
            </article>
        </div>

        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label" :href="link.url">{{ link.label }}</a>
        </nav>
    </section>
</template>

<style scoped>
.bh-seller-market__policy {
    margin: 0.35rem 0;
    font-size: 0.9rem;
    color: #475569;
}
.bh-seller-market__blocked {
    margin: 0.5rem 0;
    padding: 0.65rem 0.85rem;
    border-left: 4px solid #d97706;
    background: #fffbeb;
    border-radius: 0.5rem;
    font-weight: 600;
}
</style>
