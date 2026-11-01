<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    filters: { type: Object, default: () => ({}) },
    products: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
const form = reactive({ search: props.filters.search ?? '', rating: props.filters.rating ?? '' })
function apply() { router.get(window.location.pathname, form, { preserveState: true, replace: true }) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-reviews" aria-labelledby="bh-reviews-title">
        <header class="bh-seller-reviews__heading"><div><p class="bh-kicker">SELLER WORKSPACE / FEEDBACK</p><h1 id="bh-reviews-title">{{ pageTitle }}</h1></div></header>
        <form class="bh-card bh-filters" @submit.prevent="apply">
            <input v-model="form.search" class="bh-input" type="search" :placeholder="labels.searchPlaceholder" @keyup.enter="apply">
            <select v-model="form.rating" class="bh-input" :aria-label="labels.sortByRating" @change="apply">
                <option value="">{{ labels.sortByRating }}</option><option value="asc">{{ labels.asc }}</option><option value="desc">{{ labels.desc }}</option>
            </select>
        </form>
        <div class="bh-card bh-seller-reviews__table-wrap">
            <table>
                <thead><tr><th scope="col">{{ labels.product }}</th><th scope="col">{{ labels.rating }}</th></tr></thead>
                <tbody>
                    <tr v-for="product in products" :key="product.id"><td><a :href="product.reviewsUrl"><img v-if="product.thumbnail" :src="product.thumbnail" :alt="product.name" class="bh-thumb"> {{ product.name }}</a></td><td>★ {{ product.rating }}</td></tr>
                    <tr v-if="!products.length"><td colspan="2">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
