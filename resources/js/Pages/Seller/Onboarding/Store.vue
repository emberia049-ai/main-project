<script setup>
import { Head } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

defineProps({
    pageTitle: { type: String, required: true },
    notice: { type: String, default: '' },
    routes: { type: Object, required: true },
    shop: { type: Object, required: true },
    status: { type: Object, required: true },
})

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-store-setup">
        <header>
            <p>SELLER ONBOARDING</p>
            <h1>{{ status.heading }}</h1>
        </header>
        <p v-if="notice" role="status">{{ notice }}</p>

        <article>
            <h2>Profile completion</h2>
            <p><strong>{{ status.completionLabel }}</strong></p>
            <ul v-if="status.missing.length">
                <li v-for="item in status.missing" :key="item">{{ item }}</li>
            </ul>
        </article>

        <article>
            <h2>Moderation status</h2>
            <p>Status: <strong>{{ status.moderationLabel }}</strong></p>
            <p v-if="status.rejectionReason">Rejection reason: {{ status.rejectionReason }}</p>
        </article>

        <article>
            <h2>Commission configuration</h2>
            <p>{{ status.commission.readOnlyLabel }}</p>
            <dl>
                <div><dt>Mode</dt><dd>{{ status.commission.mode }}</dd></div>
                <div><dt>Type</dt><dd>{{ status.commission.type }}</dd></div>
                <div><dt>Rate</dt><dd>{{ status.commission.display }}</dd></div>
            </dl>
        </article>

        <form :action="routes.update" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <input v-if="shop.id" type="hidden" name="shop_id" :value="shop.id">
            <h2>Store details</h2>
            <label>Store name<input name="name" :value="shop.name || ''" type="text" required maxlength="200"></label>
            <label>Address<input name="address" :value="shop.address || ''" type="text" required maxlength="500"></label>
            <label>Phone<input name="phone" :value="shop.phone || ''" type="text" required maxlength="255"></label>
            <label>Store URL
                <input name="slug" :value="shop.slug || ''" type="text" maxlength="255" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="Leave blank to generate from the store name">
            </label>
            <p v-if="status.slug">Current store URL: <a v-if="status.storeUrl" :href="status.storeUrl">/store/{{ status.slug }}</a></p>
            <button type="submit">Save store profile</button>
        </form>
    </section>
</template>

<style scoped>
.bh-store-setup { display: grid; gap: 1rem; max-width: 42rem; }
article, form { border: 1px solid #ddd; padding: 1rem; }
label { display: grid; gap: 0.35rem; margin: 0.75rem 0; font-weight: 600; }
input { font: inherit; padding: 0.55rem 0.7rem; }
dl { display: grid; gap: 0.4rem; }
dt { font-weight: 700; }
</style>
