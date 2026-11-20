<script setup>
import ProductCard from '../catalog/ProductCard.vue'

defineProps({
    products: { type: Array, default: () => [] },
    section: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true },
    labels: { type: Object, default: () => ({}) },
    user: { type: Object, default: null },
    csrfToken: { type: String, default: '' },
})

defineEmits(['quick-view', 'notice'])
</script>

<template>
    <section v-if="products.length" class="bh-catalog-section bh-featured-products" aria-labelledby="bh-catalog-title">
        <div class="bh-container">
            <div class="bh-section-head">
                <div>
                    <p v-if="section.eyebrow" class="bh-kicker">{{ section.eyebrow }}</p>
                    <h2 id="bh-catalog-title" class="bh-section-title">{{ section.title || 'Featured products' }}</h2>
                    <p class="bh-section-lead">{{ section.lead || 'A focused selection from across the marketplace.' }}</p>
                </div>
                <a :href="routes.search || '/shop'" class="bh-section-link">
                    <span>Explore products</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="bh-catalog-grid bh-featured-products__track" role="list">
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
