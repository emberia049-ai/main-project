<script setup>
import ProductCard from '../catalog/ProductCard.vue'

defineProps({
    products: { type: Array, default: () => [] },
    section: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true },
    labels: { type: Object, default: () => ({}) },
    user: { type: Object, default: null },
    csrfToken: { type: String, default: '' },
    variant: { type: String, default: 'default' },
})

defineEmits(['quick-view', 'notice'])
</script>

<template>
    <section
        v-if="products.length"
        class="bh-catalog-section bh-product-rail"
        :class="{ 'bh-product-rail--soft': variant === 'soft' }"
        :aria-labelledby="`bh-rail-${variant}-title`"
    >
        <div class="bh-container">
            <div class="bh-section-head">
                <div>
                    <p v-if="section.eyebrow" class="bh-kicker">{{ section.eyebrow }}</p>
                    <h2 :id="`bh-rail-${variant}-title`" class="bh-section-title">
                        {{ section.title || 'Products' }}
                    </h2>
                    <p v-if="section.lead" class="bh-section-lead">{{ section.lead }}</p>
                </div>
                <a :href="routes.search || '/shop'" class="bh-section-link">
                    <span>View all</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="bh-catalog-grid" role="list">
                <ProductCard
                    v-for="product in products"
                    :key="product.id"
                    :product="product"
                    :routes="routes"
                    :labels="labels"
                    :user="user"
                    :csrf-token="csrfToken"
                    role="listitem"
                    @quick-view="$emit('quick-view', $event)"
                    @notice="$emit('notice', $event)"
                />
            </div>
        </div>
    </section>
</template>