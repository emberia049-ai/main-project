<script setup>
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    posActive: { type: Boolean, required: true },
    sections: { type: Array, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-legacy-mega" data-testid="admin-legacy-mega-menu">
        <h1>{{ pageTitle }}</h1>
        <section class="bh-admin-legacy-mega__pos">
            <h2>POS addon</h2>
            <p>Status: {{ posActive ? 'Activated' : 'Not activated' }}</p>
            <p>
                <a :href="routes.posManager">POS manager</a>
                ·
                <a :href="routes.posConfiguration">POS configuration</a>
                ·
                <a :href="routes.addons">Addon manager</a>
            </p>
        </section>
        <section v-for="section in sections" :key="section.title">
            <h2>{{ section.title }}</h2>
            <ul>
                <li v-for="item in section.items" :key="item.href"><a :href="item.href">{{ item.label }}</a></li>
            </ul>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-legacy-mega { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-legacy-mega section { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; }
.bh-admin-legacy-mega ul { margin: .5rem 0 0; padding: 0; list-style: none; display: grid; gap: .35rem; }
</style>