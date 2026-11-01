<script setup>
import { Head, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    items: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

function reset() {
    router.get(props.routes.compareReset, {}, { preserveScroll: true })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-compare bh-bg-white">
        <div class="bh-container">
            <div class="bh-compare__head">
                <h1 class="bh-heading bh-my">{{ pageTitle }}</h1>
                <button v-if="items.length" class="bh-btn bh-btn--ghost bh-btn--sm" type="button" @click="reset">{{ labels.reset }}</button>
            </div>
            <p v-if="!items.length" class="bh-muted">{{ labels.empty }}</p>
            <div v-else class="bh-compare-table-wrap">
                <table class="bh-compare-table">
                    <thead>
                        <tr>
                            <th>{{ labels.name }}</th>
                            <th v-for="item in items" :key="item.id">
                                <a :href="item.href"><img :src="item.imageUrl" :alt="item.name" class="bh-compare__img" loading="lazy" /></a>
                                <a :href="item.href" class="bh-compare__name">{{ item.name }}</a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th>{{ labels.price }}</th>
                            <td v-for="item in items" :key="item.id" v-html="item.price"></td>
                        </tr>
                        <tr>
                            <th>{{ labels.rating }}</th>
                            <td v-for="item in items" :key="item.id">{{ item.rating }} ({{ item.reviewsCount }})</td>
                        </tr>
                        <tr>
                            <th>{{ labels.description }}</th>
                            <td v-for="item in items" :key="item.id" class="bh-muted bh-small">{{ item.description }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>
