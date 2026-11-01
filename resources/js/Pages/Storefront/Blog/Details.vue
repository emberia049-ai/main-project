<script setup>
import { Head } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    blog: { type: Object, default: null },
    recentBlogs: { type: Array, default: () => [] },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-blog-details bh-bg-white">
        <div class="bh-container">
            <nav class="bh-breadcrumb" :aria-label="labels.home">
                <a href="/">{{ labels.home }}</a>
            </nav>
            <template v-if="blog">
                <img :src="blog.banner" :alt="blog.title" class="bh-blog-details__banner" />
                <span v-if="blog.category" class="bh-badge">{{ blog.category }}</span>
                <h1 class="bh-heading bh-my">{{ blog.title }}</h1>
                <p class="bh-muted bh-small">{{ blog.date }}</p>
                <div class="bh-prose" v-html="blog.content"></div>
            </template>
            <p v-else class="bh-muted">{{ pageTitle }}</p>
            <aside v-if="recentBlogs.length" class="bh-blog-recent">
                <h2 class="bh-subheading">{{ labels.recentPosts }}</h2>
                <ul>
                    <li v-for="r in recentBlogs" :key="r.id"><a :href="'/blog/' + r.slug">{{ r.title }}</a> <span class="bh-muted bh-small">{{ r.date }}</span></li>
                </ul>
            </aside>
        </div>
    </section>
</template>
