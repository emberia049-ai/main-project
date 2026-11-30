<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
    pageTitle: { type: String, required: true },
    demoMode: { type: Boolean, default: false },
    routes: { type: Object, required: true },
})

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-addons-create" data-testid="admin-addons-create">
        <header class="bh-admin-addons-create__header">
            <h1>{{ pageTitle }}</h1>
            <Link class="bh-btn bh-btn--secondary" :href="routes.index">Back to addon manager</Link>
        </header>

        <p v-if="demoMode" class="bh-admin-addons-create__notice">Demo mode: install and update are disabled on the server.</p>

        <section class="bh-admin-addons-create__card">
            <h2 class="bh-admin-addons-create__card-title">Upload addon package</h2>
            <p class="bh-admin-addons-create__help">Provide the marketplace purchase code and the addon zip archive.</p>
            <form
                class="bh-admin-addons-create__form"
                :action="routes.store"
                method="POST"
                enctype="multipart/form-data"
            >
                <input type="hidden" name="_token" :value="csrf">
                <label>
                    Purchase code
                    <input name="purchase_code" type="text" autocomplete="off" required :disabled="demoMode">
                </label>
                <label>
                    Zip file
                    <input name="addon_zip" type="file" accept=".zip,application/zip" required :disabled="demoMode">
                </label>
                <button class="bh-btn bh-btn--primary" type="submit" :disabled="demoMode">Install / update</button>
            </form>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-addons-create {
    display: grid;
    gap: 1rem;
    padding: 0 0 1.5rem;
    max-width: 40rem;
}
.bh-admin-addons-create__header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: .75rem;
    align-items: center;
}
.bh-admin-addons-create__notice {
    margin: 0;
    padding: .75rem 1rem;
    border-radius: .5rem;
    background: #fef3c7;
    color: #92400e;
}
.bh-admin-addons-create__card {
    padding: 1.25rem 1.5rem;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: .75rem;
}
.bh-admin-addons-create__card-title {
    margin: 0 0 .35rem;
    font-size: 1.1rem;
}
.bh-admin-addons-create__help {
    margin: 0 0 1rem;
    color: #64748b;
    font-size: .95rem;
}
.bh-admin-addons-create__form {
    display: grid;
    gap: 1rem;
}
.bh-admin-addons-create__form label {
    display: grid;
    gap: .35rem;
    font-weight: 500;
}
.bh-admin-addons-create__form input[type='text'],
.bh-admin-addons-create__form input[type='file'] {
    font-weight: 400;
    padding: .5rem .65rem;
    border: 1px solid #cbd5e1;
    border-radius: .5rem;
}
</style>