<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const skin = computed(() => page.props.skin || {})
const routes = computed(() => page.props.routes || {})
</script>

<template>
    <Head title="Understand SKIN" />
    <main class="bh-page bh-skin-explainer" id="main-content">
        <div class="bh-container bh-skin-explainer__inner">
            <p class="bh-kicker">Structured product identity</p>
            <h1>{{ skin.title || 'Understand SKIN' }}</h1>
            <p class="bh-skin-explainer__lead">
                {{ skin.lead || 'SKIN is Bighouz structured product identity—linking catalog lineage, publishing roles, and commercial mapping across the marketplace.' }}
            </p>
            <ul class="bh-skin-explainer__list">
                <li v-for="(line, i) in skin.bullets || []" :key="i">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <span>{{ line }}</span>
                </li>
            </ul>
            <a :href="routes.search || '/shop'" class="bh-hero-btn bh-hero-btn--magenta">
                Explore the marketplace
            </a>
        </div>
    </main>
</template>

<style scoped>
.bh-skin-explainer {
    padding: clamp(2rem, 5vw, 4rem) 0;
    background: var(--bh-spec-lavender, #f6f2fb);
}
.bh-skin-explainer__inner {
    max-width: 42rem;
}
.bh-skin-explainer__lead {
    color: var(--bh-text-soft, #64748b);
    line-height: 1.6;
}
.bh-skin-explainer__list {
    list-style: none;
    padding: 0;
    margin: 1.5rem 0 2rem;
    display: grid;
    gap: 0.75rem;
}
.bh-skin-explainer__list li {
    display: flex;
    gap: 0.5rem;
    align-items: flex-start;
}
.bh-skin-explainer__list i {
    color: var(--bh-brand, #742b70);
    margin-top: 0.2rem;
}
</style>
