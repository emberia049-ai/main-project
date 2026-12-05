<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    sellers: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const page = usePage()
const csrf = page.props.csrf_token || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-moderation bh-admin-moderation">
        <h1>{{ labels.sellers }}</h1>
        <p v-if="page.props.errors?.decision || page.props.errors?.reason" role="alert">
            {{ page.props.errors.decision || page.props.errors.reason }}
        </p>
        <p v-if="!sellers.data?.length">{{ labels.empty }}</p>
        <table v-else>
            <thead>
                <tr>
                    <th>Seller</th>
                    <th>Status</th>
                    <th>Decision</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="seller in sellers.data" :key="seller.id">
                    <td>
                        <strong>{{ seller.name }}</strong>
                        <div>{{ seller.owner }} · {{ seller.email }}</div>
                        <p v-if="seller.rejectionReason">{{ seller.rejectionReason }}</p>
                    </td>
                    <td>{{ labels[seller.state] || seller.state }}</td>
                    <td>
                        <form :action="seller.decideUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit">{{ labels.approve }}</button>
                        </form>
                        <form :action="seller.decideUrl" method="POST">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="action" value="reject">
                            <label>
                                {{ labels.reason }}
                                <textarea :name="'reason'" required maxlength="2000" :placeholder="labels.reasonRequired"></textarea>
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
