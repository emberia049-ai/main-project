<script setup>
import { Head } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    addresses: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

function deleteAddress(id) {
    if (!window.confirm(`${props.labels.confirmDelete} ${props.labels.confirmDeleteText}`)) return
    window.axios.post(`${props.routes.destroy}/${id}`, { address_type: '' }).then(() => {
        window.location.reload()
    }).catch(() => window.alert(props.labels.deleteFailed))
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-addresses" aria-labelledby="bh-addresses-title">
        <header class="bh-card bh-card--row">
            <h1 id="bh-addresses-title" class="bh-heading">{{ pageTitle }}</h1>
            <button class="bh-btn bh-btn--primary" type="button">{{ labels.addAddress }}</button>
        </header>
        <div class="bh-card bh-table-wrap">
            <table>
                <thead><tr>
                    <th>{{ labels.sr }}</th><th>{{ labels.label }}</th><th>{{ labels.type }}</th><th>{{ labels.street }}</th>
                    <th>{{ labels.landmark }}</th><th>{{ labels.area }}</th><th>{{ labels.city }}</th><th>{{ labels.state }}</th>
                    <th>{{ labels.country }}</th><th class="bh-text-right">{{ labels.options }}</th>
                </tr></thead>
                <tbody>
                    <tr v-for="(a, i) in addresses" :key="a.id">
                        <td class="bh-muted">{{ i + 1 }}</td>
                        <td>{{ a.label }}</td>
                        <td><span class="bh-badge bh-badge--success bh-uppercase">{{ a.type }}</span></td>
                        <td>{{ a.address }}</td>
                        <td>{{ a.landmark }}</td>
                        <td>{{ a.area }}</td>
                        <td>{{ a.city }}</td>
                        <td>{{ a.state }}</td>
                        <td>{{ a.country }}</td>
                        <td class="bh-text-right"><button class="bh-icon-btn bh-icon-btn--danger" type="button" @click="deleteAddress(a.id)"><i class="fa fa-trash"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
