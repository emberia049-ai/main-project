<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' }, items: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) }, options: { type: Object, default: () => ({}) },
    pagination: { type: Object, default: () => ({ lastPage: 1, links: [] }) },
    routes: { type: Object, default: () => ({}) }, labels: { type: Object, default: () => ({}) },
    sellerContext: { type: Object, default: () => ({}) },
})

const values = ref({ ...props.filters })
const notice = computed(() => page.props.flash?.success || page.props.flash?.error || '')

function applyFilters() {
    router.get(props.routes.index, values.value, { preserveState: true, preserveScroll: true, replace: true })
}

function resetFilters() {
    values.value = {}
    router.get(props.routes.index, {}, { preserveState: true, preserveScroll: true })
}

function deleteEntry(id) {
    if (!window.confirm(props.labels.confirmDelete)) return
    router.delete(`${props.routes.deleteBase}/${id}`, { preserveScroll: true })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-directory-page" aria-labelledby="bh-directory-title">
        <header class="bh-directory-page__heading">
            <div><p class="bh-kicker">{{ labels.businessDirectory }}</p><h1 id="bh-directory-title">{{ pageTitle }}</h1></div>
            <Link class="bh-btn bh-btn--primary" :href="routes.create">{{ labels.addItem }} <span aria-hidden="true">＋</span></Link>
        </header>
        <p v-if="notice" class="bh-directory-page__notice" role="status">{{ notice }}</p>

        <form class="bh-directory-filters" role="search" @submit.prevent="applyFilters">
            <label><span>{{ labels.category }}</span><select v-model="values.category_id"><option value="">{{ labels.selectCategory }}</option><template v-for="category in options.categories" :key="category.id"><option :value="category.id">{{ category.name }}</option><optgroup v-if="category.children?.length" :label="category.name"> <template v-for="child in category.children" :key="child.id"><option :value="child.id">── {{ child.name }}</option><option v-for="subChild in child.children" :key="subChild.id" :value="subChild.id">　└── {{ subChild.name }}</option></template></optgroup></template></select></label>
            <label><span>{{ labels.brand }}</span><select v-model="values.brand_id"><option value="">{{ labels.selectBrand }}</option><option v-for="brand in options.brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select></label>
            <label><span>{{ labels.ownershipType }}</span><select v-model="values.ownership_type"><option value="">{{ labels.ownershipType }}</option><option v-for="type in ['Sole Proprietorship', 'Partnership', 'LLC', 'Corporation']" :key="type" :value="type">{{ type }}</option></select></label>
            <label><span>{{ labels.businessType }}</span><select v-model="values.business_type"><option value="">{{ labels.businessType }}</option><option v-for="type in ['Manufacturer', 'Exporter', 'Importer', 'Distributor', 'Wholeseller', 'Dealer', 'Agent', 'Shopkeeper', 'Trader', 'Service Provider']" :key="type" :value="type">{{ type }}</option></select></label>
            <label><span>{{ labels.city }}</span><select v-model="values.city_id"><option value="">{{ labels.selectCity }}</option><option v-for="city in options.cities" :key="city.id" :value="city.id">{{ city.name }}</option></select></label>
            <label><span>{{ labels.trustLevel }}</span><select v-model="values.trust_level"><option value="">{{ labels.trustLevel }}</option><option v-for="level in [1, 2, 3, 4, 5]" :key="level" :value="level">{{ '★'.repeat(level) }}</option></select></label>
            <label><span>{{ labels.searchName }}</span><input v-model="values.name" type="search" autocomplete="off" :placeholder="labels.searchName"></label>
            <label><span>{{ labels.searchPhone }}</span><input v-model="values.phone" type="search" autocomplete="off" :placeholder="labels.searchPhone"></label>
            <div class="bh-directory-filters__actions"><button class="bh-btn bh-btn--primary" type="submit">{{ labels.filter }}</button><button class="bh-btn bh-btn--secondary" type="button" @click="resetFilters">{{ labels.reset }}</button><a class="bh-btn bh-btn--secondary" :href="routes.export">{{ labels.export }}</a></div>
        </form>

        <div class="bh-directory-table-wrap">
            <table class="bh-directory-table">
                <caption class="bh-visually-hidden">{{ labels.businessDirectory }}</caption>
                <thead><tr><th>{{ labels.id }}</th><th>{{ labels.name }}</th><th>{{ labels.phone }}</th><th>{{ labels.whatsapp }}</th><th>{{ labels.designation }}</th><th>{{ labels.company }}</th><th>{{ labels.brand }}</th><th>{{ labels.category }}</th><th>{{ labels.businessType }}</th><th>{{ labels.ownershipType }}</th><th>{{ labels.city }}</th><th>{{ labels.area }}</th><th>{{ labels.trustLevel }}</th><th>{{ labels.notes }}</th><th>{{ labels.googleSheet }}</th><th>{{ labels.actions }}</th></tr></thead>
                <tbody>
                    <tr v-for="item in items" :key="item.id">
                        <td>{{ item.id }}</td><td>{{ item.name }}</td><td>{{ item.phone }}</td><td>{{ item.whatsapp || '—' }}</td><td>{{ item.designation || '—' }}</td><td>{{ item.company || '—' }}</td>
                        <td>{{ item.brand || '—' }}</td><td>{{ item.category || '—' }}</td><td>{{ item.businessType || '—' }}</td><td>{{ item.ownershipType || '—' }}</td><td>{{ item.city || '—' }}</td><td>{{ item.area || '—' }}</td><td><span class="bh-directory-table__stars" :aria-label="`${item.trustLevel} ${labels.trustLevel}`">{{ '★'.repeat(item.trustLevel) }}</span></td>
                        <td><a v-if="item.notesUrl" :href="item.notesUrl" target="_blank" rel="noopener noreferrer">{{ labels.viewFile }}</a><span v-else>—</span></td>
                        <td><a v-if="item.sheetUrl" :href="item.sheetUrl" target="_blank" rel="noopener noreferrer" :aria-label="labels.googleSheet">{{ labels.googleSheet }} ↗</a><span v-else>—</span></td>
                        <td class="bh-directory-table__actions"><Link class="bh-btn bh-btn--secondary" :href="`${routes.editBase}/${item.id}`">{{ labels.edit }}</Link><button class="bh-btn bh-btn--danger" type="button" @click="deleteEntry(item.id)">{{ labels.delete }}</button></td>
                    </tr>
                    <tr v-if="!items.length"><td colspan="16" class="bh-directory-table__empty">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
        </div>
        <nav v-if="pagination.lastPage > 1" class="bh-directory-pagination" :aria-label="labels.pagination">
            <template v-for="(link, index) in pagination.links" :key="`${link.label}-${index}`"><Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link><span v-else aria-disabled="true">{{ link.label }}</span></template>
        </nav>
    </section>
</template>
