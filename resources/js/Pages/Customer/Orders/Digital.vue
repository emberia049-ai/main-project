<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    orders: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-digital" aria-labelledby="bh-digital-title">
        <header class="bh-card"><h1 id="bh-digital-title" class="bh-heading">{{ pageTitle }}</h1></header>
        <div class="bh-card bh-table-wrap">
            <table>
                <thead><tr><th>{{ labels.product }}</th><th class="bh-text-right">{{ labels.option }}</th></tr></thead>
                <tbody>
                    <tr v-for="row in orders" :key="row.id">
                        <td>
                            <Link :href="`/product/${row.productSlug}`" class="bh-product-link">
                                <img class="bh-thumb" :src="row.thumbnail" :alt="row.productName" @error="$event.target.src = '/assets/img/placeholder.jpg'">
                                <span>{{ row.productName }}</span>
                            </Link>
                        </td>
                        <td class="bh-text-right"><a :href="row.downloadUrl" class="bh-icon-btn" :title="labels.download">&#11015;</a></td>
                    </tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
