<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    groups: { type: Array, required: true },
    routes: { type: Object, required: true },
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-activation" data-testid="admin-feature-activation">
        <header class="bh-admin-activation__header">
            <h1>{{ pageTitle }}</h1>
            <div class="bh-admin-activation__actions">
                <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Back to setup hub</Link>
                <a class="bh-btn bh-btn--primary" :href="routes.legacy">Open legacy toggles</a>
            </div>
        </header>

        <p class="bh-admin-activation__lead">
            Read-only overview of key activation flags. Use the legacy screen to change toggles (same behavior as before Inertia migration).
        </p>

        <section v-for="group in groups" :key="group.section" class="bh-admin-activation__card">
            <h2>{{ group.section }}</h2>
            <ul>
                <li v-for="item in group.items" :key="item.key">
                    <span>{{ item.label }}</span>
                    <span
                        class="bh-admin-activation__badge"
                        :data-active="item.active ? '1' : '0'"
                    >
                        {{ item.active ? 'On' : 'Off' }}
                    </span>
                </li>
            </ul>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-activation { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-activation__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-activation__actions { display: flex; flex-wrap: wrap; gap: .5rem; }
.bh-admin-activation__lead { margin: 0; color: #64748b; font-size: .95rem; }
.bh-admin-activation__card { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; display: grid; gap: .75rem; }
.bh-admin-activation__card ul { margin: 0; padding: 0; list-style: none; display: grid; gap: .5rem; }
.bh-admin-activation__card li { display: flex; justify-content: space-between; gap: 1rem; align-items: center; font-weight: 600; }
.bh-admin-activation__badge {
    font-size: .8rem;
    font-weight: 700;
    padding: .2rem .55rem;
    border-radius: 999px;
    background: #f1f5f9;
    color: #64748b;
}
.bh-admin-activation__badge[data-active="1"] { background: #dcfce7; color: #166534; }
</style>