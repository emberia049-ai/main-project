<script setup>
import AdminLayout from '../../../Layouts/AdminLayout.vue'
import CashierPanel from '../../../Components/Pos/CashierPanel.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    routes: { type: Object, required: true },
    products: { type: Array, default: () => [] },
    cart: { type: Array, default: () => [] },
    totals: { type: Object, required: true },
    customers: { type: Array, default: () => [] },
    session: { type: Object, required: true },
    selectedAddress: { type: Object, default: null },
    checkoutNotice: { type: String, default: '' },
})
</script>

<template>
    <CashierPanel
        test-id="admin-pos-cashier"
        :page-title="pageTitle"
        :header-link="{ href: routes.configuration, label: 'POS configuration' }"
        catalog-search-label="Search in-house products"
        catalog-empty-label="No in-house products match this search."
        :filters="filters"
        :routes="routes"
        :products="products"
        :cart="cart"
        :totals="totals"
        :customers="customers"
        :session="session"
        :selected-address="selectedAddress"
        :checkout-notice="checkoutNotice"
    />
</template>