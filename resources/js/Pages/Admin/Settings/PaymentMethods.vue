<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    overview: { type: Object, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-config" data-testid="admin-payment-methods">
        <header class="bh-admin-config__header">
            <h1>{{ pageTitle }}</h1>
            <div class="bh-admin-config__actions">
                <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Back to setup hub</Link>
                <a class="bh-btn bh-btn--primary" :href="routes.legacy">Configure credentials</a>
            </div>
        </header>
        <p class="bh-admin-config__lead">
            Read-only status of built-in payment methods. API keys and sandbox flags stay on the legacy screen.
        </p>
        <section class="bh-admin-config__card">
            <h2>Checkout</h2>
            <ul>
                <li>
                    <span>Cash payment</span>
                    <span class="bh-admin-config__badge" :data-active="overview.cashPayment ? '1' : '0'">
                        {{ overview.cashPayment ? 'On' : 'Off' }}
                    </span>
                </li>
            </ul>
        </section>
        <section class="bh-admin-config__card">
            <h2>Gateways</h2>
            <p v-if="overview.methods.length === 0">No built-in payment methods are stored.</p>
            <ul v-else>
                <li v-for="method in overview.methods" :key="method.name">
                    <span>{{ method.label }}</span>
                    <span class="bh-admin-config__badge" :data-active="method.active ? '1' : '0'">
                        {{ method.active ? 'On' : 'Off' }}
                    </span>
                </li>
            </ul>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-config { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-config__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-config__actions { display: flex; flex-wrap: wrap; gap: .5rem; }
.bh-admin-config__lead { margin: 0; color: #64748b; font-size: .95rem; }
.bh-admin-config__card { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; display: grid; gap: .75rem; }
.bh-admin-config__card ul { margin: 0; padding: 0; list-style: none; display: grid; gap: .5rem; }
.bh-admin-config__card li { display: flex; justify-content: space-between; gap: 1rem; align-items: center; font-weight: 600; }
.bh-admin-config__badge { font-size: .8rem; font-weight: 700; padding: .2rem .55rem; border-radius: 999px; background: #f1f5f9; color: #64748b; }
.bh-admin-config__badge[data-active="1"] { background: #dcfce7; color: #166534; }
</style>
