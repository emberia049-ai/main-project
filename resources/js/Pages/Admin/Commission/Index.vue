<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    mode: { type: Object, required: true },
    settings: { type: Object, required: true },
    routes: { type: Object, required: true },
})

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-commission" data-testid="admin-commission-settings">
        <h1>{{ pageTitle }}</h1>
        <p class="bh-admin-commission__mode" :class="mode.productWise ? 'bh-admin-commission__mode--warn' : 'bh-admin-commission__mode--ok'">
            Active mode: <strong>{{ mode.label }}</strong>
        </p>
        <p v-if="settings.retiredStrategy" class="bh-admin-commission__note">
            The saved strategy is retired. Choose category plus seller or product-wise below.
        </p>

        <section>
            <h2>Commission strategy</h2>
            <form :action="routes.update" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="types[]" value="seller_commission_type">
                <label>
                    <input type="radio" name="seller_commission_type" value="category_based" :checked="settings.strategy === 'category_based' || settings.strategy === null">
                    Category &amp; seller profile additive
                </label>
                <label>
                    <input type="radio" name="seller_commission_type" value="product_based" :checked="settings.strategy === 'product_based'">
                    Product-wise manual commission
                </label>
                <button class="bh-btn bh-btn--primary" type="submit">Save strategy</button>
            </form>
        </section>

        <section>
            <h2>Fallback commission percentage</h2>
            <p>Used when category and seller rates are zero and the product has no saved rate (0–100).</p>
            <form :action="routes.update" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="types[]" value="vendor_commission">
                <label>Fallback %<input name="vendor_commission" type="number" min="0" max="100" step="0.01" :value="settings.fallback"></label>
                <button class="bh-btn bh-btn--primary" type="submit">Save fallback</button>
            </form>
        </section>

        <section>
            <h2>Minimum seller withdraw</h2>
            <p>Lower bound for legacy seller withdraw requests (marketplace config only).</p>
            <form :action="routes.update" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="types[]" value="minimum_seller_amount_withdraw">
                <label>Minimum amount<input name="minimum_seller_amount_withdraw" type="number" min="0" step="0.01" required :value="settings.minimumWithdraw"></label>
                <button class="bh-btn bh-btn--primary" type="submit">Save minimum withdraw</button>
            </form>
        </section>

        <section>
            <h2>Deep links</h2>
            <p>
                <a :href="routes.categories">Manage category commissions</a>
                ·
                <a :href="routes.sellers">Manage seller profile rates</a>
            </p>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-commission { display: grid; gap: 1rem; align-content: start; padding: 0 0 1.5rem; color: #334155; }
.bh-admin-commission h1, .bh-admin-commission h2 { margin: 0 0 .5rem; color: #0f172a; }
.bh-admin-commission section, .bh-admin-commission__mode { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-admin-commission section { display: grid; gap: .65rem; }
.bh-admin-commission form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-commission label { display: flex; gap: .4rem; align-items: center; font-weight: 600; }
.bh-admin-commission input[type='number'] { min-width: 120px; min-height: 42px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-admin-commission__mode--warn { background: #fffbeb; border-color: #fcd34d; }
.bh-admin-commission__mode--ok { background: #ecfdf3; border-color: #86efac; }
.bh-admin-commission__note { background: #fff7ed; color: #9a3412; padding: .75rem 1rem; border-radius: .5rem; }
.bh-admin-commission__muted { font-size: .9rem; color: #64748b; margin: 0; }
</style>