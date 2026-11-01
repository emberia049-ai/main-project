<script setup>
import { Head, Link } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
defineProps({
    pageTitle: { type: String, required: true },
    conversations: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-conversations" aria-labelledby="bh-conv-title">
        <header class="bh-seller-conversations__heading"><div><p class="bh-kicker">SELLER WORKSPACE / MESSAGES</p><h1 id="bh-conv-title">{{ pageTitle }}</h1></div></header>
        <ul class="bh-card bh-list">
            <li v-for="conversation in conversations" :key="conversation.id">
                <Link :href="conversation.showUrl"><strong>{{ conversation.title || conversation.otherParty }}</strong><small>{{ conversation.otherParty }}</small><p>{{ conversation.lastMessage }}</p><time>{{ conversation.updatedAt }}</time><span v-if="conversation.unread" class="bh-badge bh-badge--danger">{{ labels.unread }}</span></Link>
            </li>
            <li v-if="!conversations.length">{{ labels.empty }}</li>
        </ul>
        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
        </nav>
    </section>
</template>
