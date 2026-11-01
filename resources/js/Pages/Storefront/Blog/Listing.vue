<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    blogs: { type: Array, default: () => [] },
    recentBlogs: { type: Array, default: () => [] },
    selectedCategories: { type: Array, default: () => [] },
    search: { type: String, default: '' },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const q = ref(props.search)
function submitSearch() {
    router.get(props.routes.blog, { search: q.value || undefined }, { preserveState: true })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-blog bh-bg-white">
        <div class="bh-container">
            <h1 class="bh-heading bh-my">{{ pageTitle }}</h1>
            <form class="bh-blog-search" @submit.prevent="submitSearch">
                <input v-model="q" type="search" class="bh-input" :placeholder="labels.search" :aria-label="labels.search" />
                <button class="bh-btn bh-btn--primary" type="submit">{{ labels.search }}</button>
            </form>
            <div class="bh-blog-grid">
                <article v-for="b in blogs" :key="b.id" class="bh-blog-card">
                    <a :href="'/blog/' + b.slug"><img :src="b.banner" :alt="b.title" class="bh-blog-card__img" loading="lazy" /></a>
                    <div class="bh-blog-card__body">
                        <span v-if="b.category" class="bh-badge">{{ b.category }}</span>
                        <h2 class="bh-blog-card__title"><a :href="'/blog/' + b.slug">{{ b.title }}</a></h2>
                        <p class="bh-muted">{{ b.excerpt }}</p>
                        <p class="bh-muted bh-small">{{ b.date }}</p>
                    </div>
                </article>
            </div>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'" v-html="link.label"></a>
            </nav>
            <aside v-if="recentBlogs.length" class="bh-blog-recent">
                <h2 class="bh-subheading">{{ labels.recentPosts || 'Recent Posts' }}</h2>
                <ul>
                    <li v-for="r in recentBlogs" :key="r.id"><a :href="'/blog/' + r.slug">{{ r.title }}</a> <span class="bh-muted bh-small">{{ r.date }}</span></li>
                </ul>
            </aside>
        </div>
    </section>
</template>
