<script setup>
import { Head, Link } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
defineProps({
    pageTitle: { type: String, required: true },
    categories: { type: Array, default: () => [] },
    carts: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-checkout bh-my">
        <div class="bh-container">
            <h1 class="bh-heading bh-mb">{{ pageTitle }}</h1>
            <form :action="routes.storeShipping" method="POST">
                <input type="hidden" name="_token" :value="$page.props.csrf_token">
                <div class="bh-card bh-mb">
                    <div class="bh-card-head">{{ labels.selectAddress }}</div>
                    <div class="bh-card-body">
                        <p class="bh-muted">{{ labels.addAddress }}</p>
                        <button class="bh-btn bh-btn--primary bh-btn--sm" type="submit">{{ labels.proceed }}</button>
                    </div>
                </div>
                <div class="bh-card">
                    <div class="bh-card-head">{{ labels.cart }} ({{ carts.length }})</div>
                    <div class="bh-card-body">
                        <div v-for="c in carts" :key="c.id" class="bh-summary-row">
                            <span>{{ c.name }} × {{ c.quantity }}</span>
                            <b>{{ c.price }}</b>
                        </div>
                        <Link :href="routes.cart" class="bh-btn bh-btn--ghost bh-btn--sm bh-mt">{{ labels.cart }}</Link>
                    </div>
                </div>
            </form>
        </div>
    </section>
</template>
