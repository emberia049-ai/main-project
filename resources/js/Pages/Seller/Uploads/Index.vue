<script setup>
import { reactive, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    search: { type: String, default: '' },
    sortBy: { type: String, default: '' },
    uploads: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const form = reactive({ search: props.search, sort: props.sortBy || 'newest' })
function apply() { router.get(props.routes.index, form, { preserveState: true, replace: true }) }
function formatSize(bytes) { return !bytes ? '-' : bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB' }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-uploads" aria-labelledby="bh-uploads-title">
        <header class="bh-seller-uploads__heading bh-card">
            <div><p class="bh-kicker">SELLER WORKSPACE / MEDIA</p><h1 id="bh-uploads-title">{{ pageTitle }}</h1></div>
            <Link class="bh-btn bh-btn--primary" :href="routes.create">{{ labels.uploadNew }}</Link>
        </header>
        <form class="bh-card bh-filters" @submit.prevent="apply">
            <input v-model="form.search" class="bh-input" type="search" :placeholder="labels.searchPlaceholder" @keyup.enter="apply">
            <select v-model="form.sort" class="bh-input" :aria-label="labels.sort" @change="apply">
                <option value="newest">{{ labels.newest }}</option><option value="oldest">{{ labels.oldest }}</option>
                <option value="smallest">{{ labels.smallest }}</option><option value="largest">{{ labels.largest }}</option>
            </select>
        </form>
        <div class="bh-card bh-upload-grid">
            <figure v-for="upload in uploads" :key="upload.id" class="bh-upload-item">
                <img v-if="upload.type === 'image'" :src="upload.url" :alt="upload.name" loading="lazy">
                <span v-else class="bh-upload-file">📄</span>
                <figcaption>{{ upload.name }}</figcaption><small>{{ upload.type }} · {{ formatSize(upload.size) }} · {{ upload.createdAt }}</small>
            </figure>
            <p v-if="!uploads.length">{{ labels.empty }}</p>
        </div>
        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
        </nav>
    </section>
</template>
