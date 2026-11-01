<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import EmptyState from '../../../components/shared/EmptyState.vue'

defineOptions({ layout: StorefrontLayout })
const page = usePage()

defineProps({
    pageTitle: { type: String, default: 'All Categories' },
    pageDescription: { type: String, default: '' },
    emptyMessage: { type: String, default: 'No product categories are available right now.' },
    homeLabel: { type: String, default: 'Home' },
    currentLabel: { type: String, default: 'All Categories' },
    moreLabel: { type: String, default: 'More subcategories' },
    categories: { type: Array, default: () => [] },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-category-index" aria-labelledby="bh-category-index-title">
        <nav class="bh-category-index__breadcrumb" aria-label="Breadcrumb">
            <a :href="page.props.routes?.home || '/'">{{ homeLabel }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ currentLabel }}</span>
        </nav>

        <header class="bh-category-index__intro">
            <p class="bh-category-index__eyebrow">CATALOG</p>
            <h1 id="bh-category-index-title">{{ pageTitle }}</h1>
            <p v-if="pageDescription">{{ pageDescription }}</p>
        </header>

        <div v-if="categories.length" class="bh-category-index__list">
            <article v-for="category in categories" :key="category.id" class="bh-category-index__family">
                <header class="bh-category-index__family-head">
                    <a class="bh-category-index__family-link" :href="category.href">
                        <span class="bh-category-index__image">
                            <img v-if="category.imageUrl" :src="category.imageUrl" alt="" loading="lazy" decoding="async">
                            <svg v-else aria-hidden="true" viewBox="0 0 48 48" fill="none">
                                <path d="M7 20 24 10l17 10v17a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V20Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                                <path d="M17 39V26h14v13M18 19h.01M24 19h.01M30 19h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                        <span class="bh-category-index__family-name">{{ category.name }}</span>
                        <svg class="bh-category-index__arrow" aria-hidden="true" viewBox="0 0 20 20" fill="none">
                            <path d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                </header>

                <div v-if="category.children?.length" class="bh-category-index__groups">
                    <section v-for="child in category.children" :key="child.id" class="bh-category-index__group" :aria-labelledby="`bh-category-${category.id}-${child.id}`">
                        <h2 :id="`bh-category-${category.id}-${child.id}`"><a :href="child.href">{{ child.name }}</a></h2>
                        <ul v-if="child.children?.length" class="bh-category-index__links">
                            <li v-for="grandchild in child.children.slice(0, 5)" :key="grandchild.id"><a :href="grandchild.href">{{ grandchild.name }}</a></li>
                        </ul>
                        <details v-if="child.children?.length > 5" class="bh-category-index__more">
                            <summary>{{ moreLabel }} ({{ child.children.length - 5 }})</summary>
                            <ul class="bh-category-index__links">
                                <li v-for="grandchild in child.children.slice(5)" :key="grandchild.id"><a :href="grandchild.href">{{ grandchild.name }}</a></li>
                            </ul>
                        </details>
                    </section>
                </div>
            </article>
        </div>

        <EmptyState v-else :message="emptyMessage" />
    </section>
</template>
