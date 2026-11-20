<script setup>
import { computed } from 'vue'
import { trackCategoryTile } from '../../lib/homeAnalytics'

const props = defineProps({
    categories: { type: Array, default: () => [] },
    routes: { type: Object, default: () => ({}) },
    maxVisible: { type: Number, default: 6 },
})

const visibleCategories = computed(() => props.categories.slice(0, props.maxVisible))
const moreHref = computed(() => props.routes.categories || '/categories')
const showMoreTile = computed(() => props.categories.length > props.maxVisible)

function onTile(cat) {
    trackCategoryTile(cat.name, cat.href)
}
</script>

<template>
    <section v-if="categories.length" class="bh-category-grid" aria-labelledby="bh-category-grid-title">
        <div class="bh-container">
            <div class="bh-category-grid__head">
                <h2 id="bh-category-grid-title" class="bh-category-grid__title">Shop by Category</h2>
                <a :href="moreHref" class="bh-category-grid__more">
                    View all
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="bh-category-grid__tiles" role="list">
                <a
                    v-for="cat in visibleCategories"
                    :key="cat.id"
                    :href="cat.href"
                    class="bh-category-grid__tile"
                    role="listitem"
                    @click="onTile(cat)"
                >
                    <div class="bh-category-grid__media">
                        <img
                            v-if="cat.imageUrl || cat.iconUrl"
                            :src="cat.imageUrl || cat.iconUrl"
                            :alt="cat.name"
                            loading="lazy"
                            decoding="async"
                            class="bh-category-grid__img"
                        >
                        <span v-else class="bh-category-grid__fallback" aria-hidden="true"><i class="fa-solid fa-shapes"></i></span>
                    </div>
                    <span class="bh-category-grid__name">{{ cat.name }}</span>
                    <span v-if="cat.productCount != null" class="bh-category-grid__count">{{ cat.productCount }} products</span>
                </a>
                <a
                    v-if="showMoreTile"
                    :href="moreHref"
                    class="bh-category-grid__tile bh-category-grid__tile--more"
                    role="listitem"
                >
                    <div class="bh-category-grid__media">
                        <span>{{ maxVisible }}+ More categories</span>
                    </div>
                    <span class="bh-category-grid__name">Explore all</span>
                </a>
            </div>
        </div>
    </section>
</template>
