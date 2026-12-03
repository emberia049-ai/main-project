<script setup>
import SellerLayout from '../../../Layouts/SellerLayout.vue'
import CashierPanel from '../../../Components/Pos/CashierPanel.vue'

defineOptions({ layout: SellerLayout })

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
        test-id="seller-pos-cashier"
        :page-title="pageTitle"
        :header-link="{ href: routes.dashboard, label: 'Back to dashboard' }"
        catalog-search-label="Search your listed products"
        catalog-empty-label="No published products match this search."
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