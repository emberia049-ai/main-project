<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import EmptyState from '../../../components/shared/EmptyState.vue'

defineOptions({ layout: StorefrontLayout })
const page = usePage()

defineProps({
    pageTitle: { type: String, default: 'All Brands' },
    pageDescription: { type: String, default: '' },
    emptyMessage: { type: String, default: 'No brands are available right now.' },
    homeLabel: { type: String, default: 'Home' },
    currentLabel: { type: String, default: 'All Brands' },
    brands: { type: Array, default: () => [] },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-brand-index" aria-labelledby="bh-brand-index-title">
        <nav class="bh-brand-index__breadcrumb" aria-label="Breadcrumb">
            <a :href="page.props.routes?.home || '/'">{{ homeLabel }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ currentLabel }}</span>
        </nav>

        <header class="bh-brand-index__intro">
            <p class="bh-brand-index__eyebrow">BRANDS</p>
            <h1 id="bh-brand-index-title">{{ pageTitle }}</h1>
            <p v-if="pageDescription">{{ pageDescription }}</p>
        </header>

        <ul v-if="brands.length" class="bh-brand-index__grid" :aria-label="pageTitle">
            <li v-for="brand in brands" :key="brand.id" class="bh-brand-index__item">
                <a :href="brand.href" class="bh-brand-index__link">
                    <span class="bh-brand-index__logo">
                        <img v-if="brand.logoUrl" :src="brand.logoUrl" :alt="brand.name" loading="lazy" decoding="async">
                        <span v-else aria-hidden="true">{{ brand.name?.charAt(0) || 'B' }}</span>
                    </span>
                    <span class="bh-brand-index__name">{{ brand.name }}</span>
                </a>
            </li>
        </ul>

        <EmptyState v-else :message="emptyMessage" />
    </section>
</template>
