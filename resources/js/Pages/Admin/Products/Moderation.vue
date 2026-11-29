<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    commissionMode: { type: String, required: true },
    pending: { type: Array, default: () => [] },
    approved: { type: Array, default: () => [] },
    labels: { type: Object, required: true },
})
const csrf = usePage().props.csrf_token || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-moderation bh-admin-moderation">
        <h1>{{ labels.products }}</h1>
        <p>{{ commissionMode === 'product_wise' ? 'Product-wise commission' : 'Category and seller commission' }}</p>

        <h2>Pending review</h2>
        <p v-if="!pending.length">{{ labels.empty }}</p>
        <table v-else>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Status</th>
                    <th>Decision</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="product in pending" :key="product.id">
                    <td>
                        <strong>{{ product.name }}</strong>
                        <p v-if="product.rejectionReason">{{ product.rejectionReason }}</p>
                        <p v-if="product.commissionRequired">{{ labels.commissionRequired }}</p>
                    </td>
                    <td>{{ labels[product.state] || product.state }}</td>
                    <td>
                        <form :action="product.decideUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" :disabled="!product.canApprove">{{ labels.approve }}</button>
                        </form>
                        <form :action="product.decideUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="action" value="reject">
                            <label>
                                {{ labels.reason }}
                                <textarea name="reason" required maxlength="2000" :placeholder="labels.reasonRequired"></textarea>
                            </label>
                            <button type="submit">{{ labels.reject }}</button>
                        </form>
                    </td>
                </tr>
            </tbody>
        </table>

        <h2>Approved catalog</h2>
        <p v-if="!approved.length">{{ labels.empty }}</p>
        <table v-else>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Status</th>
                    <th>Visibility</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="product in approved" :key="product.id">
                    <td><strong>{{ product.name }}</strong></td>
                    <td>{{ labels[product.state] || product.state }}</td>
                    <td>
                        <form :action="product.visibilityUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="published" :value="product.published ? '0' : '1'">
                            <button type="submit">{{ product.published ? labels.unpublish : labels.publish }}</button>
                        </form>
                        <form :action="product.decideUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="action" value="reject">
                            <label>
                                {{ labels.reason }}
                                <textarea name="reason" required maxlength="2000" :placeholder="labels.reasonRequired"></textarea>
                            </label>
                            <button type="submit">{{ labels.reject }}</button>
                        </form>
                    </td>
                </tr>
            </tbody>
        </table>
    </main>
</template>

<style scoped>
.bh-admin-moderation {
    padding: 1.25rem 1.5rem;
}
</style>
