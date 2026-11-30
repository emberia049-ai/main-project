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
    <main class="bh-admin-config" data-testid="admin-shipping-configuration">
        <header class="bh-admin-config__header">
            <h1>{{ pageTitle }}</h1>
            <div class="bh-admin-config__actions">
                <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Back to setup hub</Link>
                <a class="bh-btn bh-btn--primary" :href="routes.legacy">Edit shipping method</a>
            </div>
        </header>
        <p class="bh-admin-config__lead">
            Current shipping method and stored rates. Saving a method still uses the legacy form.
        </p>
        <section class="bh-admin-config__card">
            <h2>Method</h2>
            <ul>
                <li>
                    <span>Active method</span>
                    <span>{{ overview.shippingTypeLabel }}</span>
                </li>
                <li>
                    <span>Flat rate cost</span>
                    <span>{{ overview.flatRateCost || '—' }}</span>
                </li>
                <li>
                    <span>Admin product shipping cost</span>
                    <span>{{ overview.adminProductCost || '—' }}</span>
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
</style>
