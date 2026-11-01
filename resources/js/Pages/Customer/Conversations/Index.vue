<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    conversations: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-conversations" aria-labelledby="bh-conv-title">
        <header class="bh-titlebar">
            <h1 id="bh-conv-title" class="bh-heading">{{ pageTitle }}</h1>
            <p class="bh-muted">{{ labels.hint }}</p>
        </header>
        <ul v-if="conversations.length" class="bh-conv-list">
            <li v-for="c in conversations" :key="c.id" class="bh-conv-item">
                <img class="bh-avatar" :src="c.avatar" alt="" @error="$event.target.src = '/assets/img/avatar-place.png'">
                <div class="bh-conv-meta">
                    <h2 class="bh-conv-name">
                        <Link v-if="c.shopSlug" :href="`/shop/${c.shopSlug}`">{{ c.otherName }}</Link>
                        <template v-else>{{ c.otherName }}</template>
                    </h2>
                    <small class="bh-muted">{{ c.lastMessageAt }}</small>
                </div>
                <div class="bh-conv-body">
                    <h3 class="bh-conv-title">
                        <Link :href="c.showUrl">{{ c.title }}</Link>
                        <span v-if="c.isNew" class="bh-badge bh-badge--danger">{{ labels.new }}</span>
                    </h3>
                    <p class="bh-muted">{{ c.lastMessage }}</p>
                </div>
            </li>
        </ul>
        <div v-else class="bh-empty">
            <img :src="'/assets/img/nothing.svg'" alt="" class="bh-empty-img" onerror="this.style.display='none'">
            <h5>{{ labels.empty }}</h5>
        </div>
        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
        </nav>
    </section>
</template>
