<script setup>
defineProps({
    id: { type: String, required: true },
    open: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    failed: { type: Boolean, default: false },
    results: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
})

defineEmits(['navigate'])
</script>

<template>
    <section v-if="open" :id="id" class="bh-search-suggestions" aria-live="polite" :aria-label="labels.searchSuggestions || 'Search suggestions'">
        <p v-if="loading" class="bh-search-suggestions__message">{{ labels.searchLoading || 'Searching…' }}</p>
        <p v-else-if="failed" class="bh-search-suggestions__message bh-search-suggestions__message--error">{{ labels.searchFailed || 'Suggestions could not be loaded.' }}</p>
        <p v-else-if="!(results.keywords?.length || results.categories?.length || results.products?.length || results.shops?.length)" class="bh-search-suggestions__message">{{ labels.noSuggestions || 'No matching suggestions found.' }}</p>
        <template v-else>
            <section v-if="results.keywords?.length" class="bh-search-suggestions__group">
                <h2>{{ labels.popularMatches || 'Popular Matches' }}</h2>
                <div class="bh-search-suggestions__keywords"><a v-for="keyword in results.keywords" :key="keyword" :href="`${$page.props.routes?.search || '/shop'}?keyword=${encodeURIComponent(keyword)}`" @click="$emit('navigate')">{{ keyword }}</a></div>
            </section>
            <section v-if="results.categories?.length" class="bh-search-suggestions__group">
                <h2>{{ labels.categorySuggestions || 'Category Suggestions' }}</h2>
                <ul><li v-for="category in results.categories" :key="category.id"><a :href="category.href" @click="$emit('navigate')">{{ category.name }}</a></li></ul>
            </section>
            <section v-if="results.products?.length" class="bh-search-suggestions__group">
                <h2>{{ labels.products || 'Products' }}</h2>
                <ul class="bh-search-suggestions__products"><li v-for="product in results.products" :key="product.id"><a :href="product.href" @click="$emit('navigate')"><img :src="product.imageUrl" alt="" loading="lazy"><span class="bh-search-suggestions__product-copy"><strong>{{ product.name }}</strong><span>{{ product.price }}</span><del v-if="product.basePrice !== product.price">{{ product.basePrice }}</del></span></a></li></ul>
            </section>
            <section v-if="results.shops?.length" class="bh-search-suggestions__group">
                <h2>{{ labels.stores || 'Stores' }}</h2>
                <ul><li v-for="shop in results.shops" :key="shop.id"><a :href="shop.href" @click="$emit('navigate')"><img :src="shop.imageUrl" alt="" loading="lazy"><span><strong>{{ shop.name }}</strong><small v-if="shop.address">{{ shop.address }}</small></span></a></li></ul>
            </section>
        </template>
    </section>
</template>
