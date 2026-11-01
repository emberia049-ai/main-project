<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import EmptyState from '../../../components/shared/EmptyState.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: 'All Sellers' },
    pageDescription: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
    sellers: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ currentPage: 1, lastPage: 1, links: [] }) },
})

const visibleSellers = computed(() => props.sellers.filter((seller) => seller.hasUser))
</script>

<template>
    <Head :title="pageTitle"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <section class="bh-seller-directory" aria-labelledby="bh-seller-directory-title">
        <nav class="bh-seller-directory__breadcrumb" aria-label="Breadcrumb">
            <a :href="page.props.routes?.home || '/'">{{ labels.home || 'Home' }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ labels.title || pageTitle }}</span>
        </nav>

        <header class="bh-seller-directory__intro">
            <p class="bh-kicker">{{ labels.eyebrow }}</p>
            <h1 id="bh-seller-directory-title">{{ labels.title || pageTitle }}</h1>
            <p>{{ labels.description || pageDescription }}</p>
        </header>

        <div v-if="visibleSellers.length" class="bh-seller-directory__grid">
            <article v-for="seller in visibleSellers" :key="seller.id" class="bh-seller-directory__card">
                <a class="bh-seller-directory__identity" :href="seller.href">
                    <span class="bh-seller-directory__logo"><img :src="seller.logoUrl" alt="" loading="lazy" decoding="async"></span>
                    <span v-if="seller.verified" class="bh-seller-directory__verified"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="m7 12 3.2 3.2L17.5 8" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ labels.verified }}</span>
                    <h2>{{ seller.name }}</h2>
                </a>
                <div class="bh-seller-directory__rating" :aria-label="labels.rating + ': ' + (seller.rating === null ? '—' : seller.rating.toFixed(1)) + ', ' + seller.reviewCount + ' ' + labels.reviews">
                    <span aria-hidden="true">★</span>
                    <strong>{{ seller.rating === null ? '—' : seller.rating.toFixed(1) }}</strong>
                    <span>({{ seller.reviewCount }} {{ labels.reviews }})</span>
                </div>
                <a class="bh-seller-directory__visit" :href="seller.href">{{ labels.visitStore }} <span aria-hidden="true">→</span></a>
            </article>
        </div>
        <EmptyState v-else :title="labels.emptyTitle" :message="labels.emptyMessage" />

        <nav v-if="pagination.lastPage > 1" class="bh-seller-directory__pagination" :aria-label="labels.pagination">
            <template v-for="(link, index) in pagination.links" :key="link.label + '-' + index">
                <a v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</a>
                <span v-else aria-disabled="true">{{ link.label }}</span>
            </template>
        </nav>
    </section>
</template>
