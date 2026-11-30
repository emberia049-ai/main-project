<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    addons: { type: Array, default: () => [] },
    demoMode: { type: Boolean, default: false },
    routes: { type: Object, required: true },
})

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-addons" data-testid="admin-addons-index">
        <header>
            <h1>{{ pageTitle }}</h1>
            <div class="bh-admin-addons__actions">
                <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Setup hub</Link>
                <Link class="bh-btn bh-btn--primary" :href="routes.create">Install / update addon</Link>
            </div>
        </header>
        <p v-if="demoMode">Demo mode: activation toggles are disabled.</p>
        <p v-if="!addons.length">No addons installed.</p>
        <ul v-else class="bh-admin-addons__list">
            <li v-for="addon in addons" :key="addon.id">
                <img v-if="addon.imageUrl" :src="addon.imageUrl" alt="">
                <div>
                    <strong>{{ addon.name }}</strong>
                    <p>Version {{ addon.version }}</p>
                    <p v-if="addon.purchaseCode">Purchase code: {{ addon.purchaseCode }}</p>
                </div>
                <form v-if="!demoMode" :action="routes.activation" method="POST">
                    <input type="hidden" name="_token" :value="csrf">
                    <input type="hidden" name="id" :value="addon.id">
                    <input type="hidden" name="status" :value="addon.activated ? 0 : 1">
                    <button class="bh-btn bh-btn--primary" type="submit">{{ addon.activated ? 'Deactivate' : 'Activate' }}</button>
                </form>
            </li>
        </ul>
    </main>
</template>

<style scoped>
.bh-admin-addons { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-addons header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-addons__actions { display: flex; gap: .5rem; }
.bh-admin-addons__list { margin: 0; padding: 0; list-style: none; display: grid; gap: .75rem; }
.bh-admin-addons__list li { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; padding: 1rem 1.25rem; background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; }
.bh-admin-addons__list img { width: 64px; height: 64px; object-fit: contain; }
</style>