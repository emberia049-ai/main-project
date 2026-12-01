<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, required: true },
    routes: { type: Object, required: true },
    products: { type: Array, default: () => [] },
    cart: { type: Array, default: () => [] },
    totals: { type: Object, required: true },
    customers: { type: Array, default: () => [] },
    session: { type: Object, required: true },
    checkoutNotice: { type: String, default: '' },
})

const searchForm = useForm({ search: props.filters.search || '' })

const checkoutForm = useForm({
    payment_option: 'cash',
    customer_name: '',
    customer_phone: '',
})

function submitSearch() {
    searchForm.get(props.routes.index, { preserveState: true, preserveScroll: true })
}

function addProduct(stockId) {
    router.post(props.routes.add, { stock_id: stockId }, { preserveScroll: true })
}

function updateQty(cartId, quantity) {
    if (quantity < 1) return
    router.post(props.routes.update, { cart_id: cartId, quantity }, { preserveScroll: true })
}

function removeLine(cartId) {
    router.post(props.routes.remove, { cart_id: cartId }, { preserveScroll: true })
}

function pickCustomer(customerId) {
    router.post(props.routes.customer, { customer_id: customerId || '' }, { preserveScroll: true })
}

function checkout() {
    checkoutForm.post(props.routes.checkout, { preserveScroll: true })
}
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-pos-cashier" data-testid="seller-pos-cashier">
        <header class="bh-pos-cashier__header">
            <h1>{{ pageTitle }}</h1>
            <div class="bh-pos-cashier__header-actions">
                <Link class="bh-btn bh-btn--secondary" :href="routes.dashboard">Back to dashboard</Link>
            </div>
        </header>
        <p v-if="checkoutNotice" class="bh-pos-cashier__flash">{{ checkoutNotice }}</p>

        <div class="bh-pos-cashier__layout">
            <section class="bh-pos-cashier__catalog" aria-label="Product catalog">
                <form class="bh-pos-cashier__search" @submit.prevent="submitSearch">
                    <label>
                        Search your listed products
                        <input v-model="searchForm.search" type="search" name="search" placeholder="Name or SKU">
                    </label>
                    <button class="bh-btn bh-btn--primary" type="submit">Search</button>
                </form>
                <ul v-if="products.length" class="bh-pos-cashier__products">
                    <li v-for="row in products" :key="row.stockId">
                        <div>
                            <strong>{{ row.name }}</strong>
                            <span v-if="row.variant"> — {{ row.variant }}</span>
                            <p>{{ row.price }} · Stock {{ row.qty }}</p>
                        </div>
                        <button class="bh-btn bh-btn--primary" type="button" @click="addProduct(row.stockId)">Add</button>
                    </li>
                </ul>
                <p v-else>No published products match this search.</p>
            </section>

            <aside class="bh-pos-cashier__cart" aria-label="Cart and checkout">
                <h2>Cart</h2>
                <label>
                    Registered customer (optional)
                    <select :value="session.customerId || ''" @change="pickCustomer($event.target.value || null)">
                        <option value="">Walk-in</option>
                        <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.label }}</option>
                    </select>
                </label>
                <ul v-if="cart.length" class="bh-pos-cashier__lines">
                    <li v-for="line in cart" :key="line.id">
                        <div>
                            <strong>{{ line.name }}</strong>
                            <p>{{ line.unitPrice }} × {{ line.quantity }} = {{ line.lineTotal }}</p>
                        </div>
                        <div class="bh-pos-cashier__line-actions">
                            <button type="button" @click="updateQty(line.id, line.quantity - 1)">−</button>
                            <span>{{ line.quantity }}</span>
                            <button type="button" @click="updateQty(line.id, line.quantity + 1)">+</button>
                            <button type="button" class="bh-pos-cashier__remove" @click="removeLine(line.id)">Remove</button>
                        </div>
                    </li>
                </ul>
                <p v-else>Cart is empty — add a product to begin.</p>

                <dl class="bh-pos-cashier__totals">
                    <div><dt>Subtotal</dt><dd>{{ totals.subtotal }}</dd></div>
                    <div><dt>Tax</dt><dd>{{ totals.tax }}</dd></div>
                    <div><dt>Total</dt><dd><strong>{{ totals.grandTotal }}</strong></dd></div>
                </dl>

                <form class="bh-pos-cashier__checkout" @submit.prevent="checkout">
                    <h3>Checkout</h3>
                    <label v-if="!session.customerId">
                        Walk-in name
                        <input v-model="checkoutForm.customer_name" type="text" autocomplete="name">
                    </label>
                    <label v-if="!session.customerId">
                        Phone
                        <input v-model="checkoutForm.customer_phone" type="tel" autocomplete="tel">
                    </label>
                    <fieldset>
                        <legend>Payment</legend>
                        <label><input v-model="checkoutForm.payment_option" type="radio" value="cash"> Cash paid (mark order paid)</label>
                        <label><input v-model="checkoutForm.payment_option" type="radio" value="cash_on_delivery"> Cash on delivery (unpaid)</label>
                    </fieldset>
                    <button class="bh-btn bh-btn--primary" type="submit" :disabled="!cart.length || checkoutForm.processing">Complete sale</button>
                    <p v-if="checkoutForm.errors.checkout" class="bh-pos-cashier__error">{{ checkoutForm.errors.checkout }}</p>
                </form>
            </aside>
        </div>
    </main>
</template>

<style scoped>
.bh-pos-cashier { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-pos-cashier__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-pos-cashier__layout { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1.2fr) minmax(280px, .8fr); }
.bh-pos-cashier__catalog, .bh-pos-cashier__cart { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; display: grid; gap: .75rem; }
.bh-pos-cashier__search { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-pos-cashier__products { list-style: none; margin: 0; padding: 0; display: grid; gap: .5rem; }
.bh-pos-cashier__products li { display: flex; justify-content: space-between; gap: .75rem; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: .5rem; }
.bh-pos-cashier__lines { list-style: none; margin: 0; padding: 0; display: grid; gap: .65rem; }
.bh-pos-cashier__line-actions { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; }
.bh-pos-cashier__totals { margin: 0; display: grid; gap: .35rem; }
.bh-pos-cashier__totals div { display: flex; justify-content: space-between; }
.bh-pos-cashier__checkout { display: grid; gap: .65rem; border-top: 1px solid #e2e8f0; padding-top: .75rem; }
.bh-pos-cashier__flash { margin: 0; padding: .65rem .85rem; background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: .5rem; }
.bh-pos-cashier__error { color: #b91c1c; margin: 0; }
.bh-pos-cashier__remove { color: #b91c1c; }
@media (max-width: 900px) { .bh-pos-cashier__layout { grid-template-columns: 1fr; } }
</style>