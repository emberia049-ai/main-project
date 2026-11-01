<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
    orders: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    sellerType: { type: String, default: '' },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const form = reactive({ category_id: props.filters.category ?? '', payment_status: props.filters.paymentStatus ?? '', delivery_status: props.filters.deliveryStatus ?? '', search: props.filters.search ?? '' })
const selected = ref([])
const allChecked = computed({
    get: () => props.orders.length > 0 && selected.value.length === props.orders.length,
    set: (value) => { selected.value = value ? props.orders.map((order) => order.id) : [] },
})

function applyFilters() { router.get(window.location.pathname, form, { preserveState: true, replace: true }) }
function bulkExport() {
    const data = new FormData()
    Object.entries(form).forEach(([key, value]) => data.append(key, value))
    selected.value.forEach((id) => data.append('id[]', id))
    window.location.href = `${props.routes.bulkExport}?${new URLSearchParams(Object.fromEntries(data)).toString()}`
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-orders" aria-labelledby="bh-seller-orders-title">
        <header class="bh-seller-orders__heading bh-card">
            <div><p class="bh-kicker">SELLER WORKSPACE / SALES</p><h1 id="bh-seller-orders-title">{{ pageTitle }}</h1></div>
            <div class="bh-actions">
                <button class="bh-btn bh-btn--secondary" type="button" @click="bulkExport">{{ labels.export }}</button>
            </div>
        </header>

        <form class="bh-card bh-filters" @submit.prevent="applyFilters">
            <select v-model="form.category_id" class="bh-input" :aria-label="labels.category" @change="applyFilters">
                <option value="">{{ labels.category }}</option>
                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
            </select>
            <select v-model="form.payment_status" class="bh-input" :aria-label="labels.paymentStatus" @change="applyFilters">
                <option value="">{{ labels.paymentStatus }}</option>
                <option value="paid">{{ labels.paid }}</option>
                <option value="unpaid">{{ labels.unpaid }}</option>
            </select>
            <select v-model="form.delivery_status" class="bh-input" :aria-label="labels.deliveryStatus" @change="applyFilters">
                <option value="">{{ labels.deliveryStatus }}</option>
                <option value="pending">{{ labels.pending }}</option>
                <option value="confirmed">{{ labels.confirmed }}</option>
                <option value="on_the_way">{{ labels.onTheWay }}</option>
                <option value="delivered">{{ labels.delivered }}</option>
            </select>
            <input v-model="form.search" class="bh-input" type="search" :placeholder="labels.searchPlaceholder" @keyup.enter="applyFilters">
        </form>

        <div class="bh-card bh-seller-orders__table-wrap">
            <table>
                <caption class="bh-visually-hidden">{{ pageTitle }}</caption>
                <thead>
                    <tr>
                        <th scope="col"><label class="bh-check"><input v-model="allChecked" type="checkbox" :aria-label="labels.bulkAction"></label></th>
                        <th scope="col">{{ labels.orderNo }}</th><th scope="col">{{ labels.product }}</th><th scope="col">{{ labels.quantity }}</th>
                        <th scope="col">{{ labels.customer }}</th><th scope="col">{{ labels.price }}</th><th scope="col">{{ labels.yourSale }}</th>
                        <th scope="col">{{ labels.profit }}</th><th v-if="sellerType !== 'store_partner'" scope="col">{{ labels.platformFee }}</th>
                        <th scope="col">{{ labels.deliveryStatus }}</th><th scope="col" class="bh-text-right">{{ labels.options }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="order in orders" :key="order.id">
                        <td><label class="bh-check"><input v-model="selected" type="checkbox" :value="order.id"></label></td>
                        <td><Link :href="order.showUrl">{{ order.code }}</Link> <span v-if="order.isPos" class="bh-badge bh-badge--danger">{{ labels.pos }}</span></td>
                        <td><div class="bh-product-cell"><img v-if="order.productImage" :src="order.productImage" :alt="order.productName" class="bh-thumb"><div><span v-if="order.category" class="bh-badge bh-badge--primary">{{ order.category }}</span><p>{{ order.productName }}</p><p v-if="order.skin"><b>SKIN:</b> {{ order.skin }}</p></div></div></td>
                        <td>{{ order.quantity }}</td><td>{{ order.customer }}</td><td>{{ order.price }}</td>
                        <td>{{ order.sale?.amount }}<template v-if="order.sale?.quantity"> x {{ order.sale.quantity }}<br><span class="bh-text-success">+ {{ order.sale.total }}</span></template></td>
                        <td>{{ order.profit?.amount }}<template v-if="order.profit?.percent"><br>({{ order.profit.percent }}%)</template></td>
                        <td v-if="sellerType !== 'store_partner'">{{ order.platformFee?.amount }}<template v-if="order.platformFee?.quantity"> x {{ order.platformFee.quantity }}<br><span class="bh-text-danger">- {{ order.platformFee.total }}</span></template><template v-if="order.platformFee?.percent"><br>({{ order.platformFee.percent }}%)</template></td>
                        <td><span class="bh-badge bh-badge--warning">{{ order.deliveryStatusLabel }}</span></td>
                        <td class="bh-text-right"><a v-if="order.thermalUrl" :href="order.thermalUrl" target="_blank" :title="labels.thermalPrinter">🖨</a> <Link :href="order.showUrl" :title="labels.orderDetails">👁</Link> <a :href="order.invoiceUrl" :title="labels.downloadInvoice">⬇</a></td>
                    </tr>
                    <tr v-if="!orders.length"><td :colspan="sellerType !== 'store_partner' ? 11 : 10">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'" :aria-disabled="!link.url">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
