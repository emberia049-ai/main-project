<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, default: '' }, sellerContext: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true }, features: { type: Object, default: () => ({}) },
    items: { type: Array, default: () => [] }, pagination: { type: Object, default: () => ({ lastPage: 1, links: [] }) },
    labels: { type: Object, default: () => ({}) },
})
const items = ref(props.items.map((item) => ({ ...item })))
const busyRows = ref(new Set())
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

async function updateStatus(item, field, route) {
    const key = `${item.id}:${field}`
    const previous = item[field]
    item[field] = !previous
    busyRows.value = new Set(busyRows.value).add(key)
    try {
        const body = new URLSearchParams({ _token: csrfToken, id: String(item.id), status: item[field] ? '1' : '0' })
        const response = await fetch(route, { method: 'POST', credentials: 'same-origin', headers: {
            'Content-Type': 'application/x-www-form-urlencoded', Accept: 'text/plain', 'X-CSRF-TOKEN': csrfToken,
        }, body })
        const status = Number((await response.text()).trim())
        if (!response.ok || status !== 1) throw new Error('status update rejected')
    } catch {
        item[field] = previous
        window.alert(props.labels.error)
    } finally {
        const next = new Set(busyRows.value)
        next.delete(key)
        busyRows.value = next
    }
}

function deleteProduct(item) {
    if (window.confirm(props.labels.confirmDelete)) router.visit(`${props.routes.deleteBase}/${item.id}`, { method: 'get' })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-digital-index" aria-labelledby="bh-digital-index-title">
        <header class="bh-digital-index__heading">
            <div><p class="bh-kicker">{{ labels.products }}</p><h1 id="bh-digital-index-title">{{ pageTitle }}</h1></div>
            <div class="bh-digital-index__actions"><Link class="bh-btn bh-btn--secondary" :href="routes.physicalProducts">{{ labels.physicalProducts }}</Link><a class="bh-btn bh-btn--secondary" :href="routes.bulkUpload">{{ labels.bulkUpload }}</a><Link class="bh-btn bh-btn--primary" :href="routes.create">＋ {{ labels.addProduct }}</Link></div>
        </header>
        <section v-if="features.subscription" class="bh-digital-index__summary" aria-label="Seller package">
            <p><strong>{{ features.remainingUploads }}</strong><span>{{ labels.remainingUploads }}</span></p>
            <a :href="features.packageUrl"><img v-if="features.packageLogo" :src="features.packageLogo" alt=""><span>{{ features.packageName || labels.noPackage }}</span><b>{{ labels.upgradePackage }}</b></a>
            <a :href="features.productUpload">{{ labels.bulkUpload }}</a>
        </section>
        <div class="bh-digital-index__table-wrap">
            <table class="bh-digital-index__table">
                <caption class="bh-visually-hidden">{{ labels.digitalProducts }}</caption>
                <thead><tr><th scope="col">#</th><th scope="col">{{ labels.name }}</th><th scope="col">{{ labels.category }}</th><th scope="col">{{ labels.price }}</th><th v-if="features.approval" scope="col">{{ labels.approval }}</th><th scope="col">{{ labels.published }}</th><th scope="col">{{ labels.featured }}</th><th scope="col">{{ labels.options }}</th></tr></thead>
                <tbody>
                    <tr v-for="(item, index) in items" :key="item.id">
                        <td>{{ index + 1 }}</td><td><a :href="item.productUrl" target="_blank" rel="noopener noreferrer">{{ item.name }}</a></td><td>{{ item.category || '—' }}</td><td>{{ item.price }}</td>
                        <td v-if="features.approval"><span :class="item.approved ? 'bh-digital-index__status--approved' : 'bh-digital-index__status--pending'">{{ item.approved ? labels.approved : labels.pending }}</span></td>
                        <td><label class="bh-digital-index__toggle"><input type="checkbox" :checked="item.published" :disabled="busyRows.has(`${item.id}:published`)" :aria-label="`${labels.published}: ${item.name}`" @change="updateStatus(item, 'published', routes.published)"><span>{{ item.published ? labels.on : labels.off }}</span></label></td>
                        <td><label class="bh-digital-index__toggle"><input type="checkbox" :checked="item.featured" :disabled="busyRows.has(`${item.id}:featured`)" :aria-label="`${labels.featured}: ${item.name}`" @change="updateStatus(item, 'featured', routes.featured)"><span>{{ item.featured ? labels.on : labels.off }}</span></label></td>
                        <td class="bh-digital-index__row-actions"><Link class="bh-btn bh-btn--secondary" :href="`${routes.editBase}/${item.id}/edit?lang=${encodeURIComponent(item.lang)}`">{{ labels.edit }}</Link><a class="bh-btn bh-btn--secondary" :href="item.downloadUrl">{{ labels.download }}</a><button class="bh-btn bh-btn--danger" type="button" @click="deleteProduct(item)">{{ labels.delete }}</button></td>
                    </tr>
                    <tr v-if="!items.length"><td :colspan="features.approval ? 8 : 7" class="bh-digital-index__empty">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
        </div>
        <nav v-if="pagination.lastPage > 1" class="bh-directory-pagination" :aria-label="labels.pagination"><template v-for="(link,index) in pagination.links" :key="`${link.label}-${index}`"><Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link><span v-else aria-disabled="true">{{ link.label }}</span></template></nav>
    </section>
</template>
