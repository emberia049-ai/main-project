<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = defineProps({
    pageTitle: { type: String, required: true },
    product: { type: Object, required: true },
    notice: { type: String, default: null },
    routes: { type: Object, required: true },
})
const page = usePage()
const errorText = computed(() => Object.values(page.props.errors || {}).flat().filter(Boolean).join(' '))
const csrf = computed(() => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-brand">
        <header>
            <a :href="routes.products">Brand products</a>
            <h1>{{ pageTitle }}</h1>
            <p>{{ product.label }}</p>
            <p>{{ product.nameLabel }}</p>
            <p>{{ product.unitLabel }}</p>
            <p>{{ product.descriptionLabel }}</p>
            <p>{{ product.moderationLabel }}</p>
        </header>
        <p v-if="notice" class="bh-brand__ok" role="status">{{ notice }}</p>
        <p v-if="errorText" class="bh-brand__note" role="alert">{{ errorText }}</p>
        <form :action="routes.update" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <label>Product name<input name="name" :value="product.name" required></label>
            <label>Unit<input name="unit" :value="product.unit" required></label>
            <label>Description<textarea name="description">{{ product.description }}</textarea></label>
            <label>Category id<input name="category_id" :value="product.categoryId"></label>
            <button class="bh-btn bh-btn--primary" type="submit">Save canonical attributes</button>
        </form>
    </main>
</template>

<style scoped>
.bh-brand { min-height: 100vh; display: grid; gap: 1rem; align-content: start; padding: 2rem; background: #f8fafc; color: #334155; }
.bh-brand h1 { margin: .35rem 0; color: #0f172a; }
.bh-brand form, .bh-brand header { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-brand form { display: grid; gap: .75rem; }
.bh-brand label { display: grid; gap: .3rem; font-weight: 700; color: #0f172a; }
.bh-brand input, .bh-brand textarea { min-height: 42px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-brand a { color: #6d28d9; font-weight: 700; }
.bh-brand__note { background: #fef2f2; color: #991b1b; }
.bh-brand__ok { background: #f0fdf4; color: #166534; }
</style>
