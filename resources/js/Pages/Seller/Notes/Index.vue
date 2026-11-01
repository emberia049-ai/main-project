<script setup>
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true }, search: { type: String, default: '' }, canAdd: { type: Boolean, default: false },
    notes: { type: Array, default: () => [] }, pagination: { type: Object, default: () => ({ currentPage: 1, lastPage: 1, links: [] }) },
    routes: { type: Object, required: true }, labels: { type: Object, required: true },
})
const query = ref(props.search)
const activeNote = ref(null)
const noteDescription = ref('')
const busy = ref(false)
const error = ref('')

async function viewNote(note) {
    activeNote.value = note
    noteDescription.value = ''
    error.value = ''
    busy.value = true
    try {
        const response = await fetch(note.viewUrl, { credentials: 'same-origin', headers: { Accept: 'text/plain' } })
        if (!response.ok) throw new Error()
        noteDescription.value = await response.text()
        document.getElementById('seller-note-view')?.showModal()
    } catch {
        error.value = 'Could not load this note.'
    } finally {
        busy.value = false
    }
}

function deleteNote(note) {
    if (window.confirm(`${props.labels.deleteConfirm}\n\n${note.description}`)) window.location.assign(note.deleteUrl)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-notes" aria-labelledby="bh-seller-notes-title">
        <header class="bh-seller-notes__heading"><div><p class="bh-kicker">SELLER WORKSPACE / REUSABLE NOTES</p><h1 id="bh-seller-notes-title">{{ pageTitle }}</h1><p>Keep reusable refund and warranty notes ready for your product listings.</p></div><a v-if="canAdd" class="bh-btn bh-btn--primary" :href="routes.create">{{ labels.add }}</a></header>
        <form :action="routes.index" method="GET" role="search" class="bh-seller-notes__search"><label for="seller-note-search">{{ labels.search }}</label><input id="seller-note-search" v-model="query" name="search" type="search" :placeholder="labels.search"><button class="bh-btn bh-btn--secondary" type="submit">{{ labels.search }}</button></form>
        <p v-if="error" class="bh-seller-notes__notice is-error" role="alert">{{ error }}</p>
        <div class="bh-seller-notes__table-wrap"><table><caption class="bh-visually-hidden">{{ labels.notes }}</caption><thead><tr><th scope="col">#</th><th scope="col">{{ labels.user }}</th><th scope="col">{{ labels.type }}</th><th scope="col">{{ labels.description }}</th><th scope="col">{{ labels.options }}</th></tr></thead>
            <tbody><tr v-for="(note,index) in notes" :key="note.id"><td>{{ (pagination.currentPage - 1) * 10 + index + 1 }}</td><td>{{ note.owner }}</td><td><span class="bh-seller-notes__type">{{ note.type }}</span></td><td class="bh-seller-notes__excerpt">{{ note.description }}</td><td class="bh-seller-notes__actions"><button class="bh-btn bh-btn--secondary" type="button" :aria-label="`${labels.view}: ${note.type}`" @click="viewNote(note)">{{ labels.view }}</button><a v-if="note.owned" class="bh-btn bh-btn--secondary" :href="note.editUrl">{{ labels.edit }}</a><button v-if="note.owned" class="bh-btn bh-btn--danger" type="button" @click="deleteNote(note)">{{ labels.delete }}</button></td></tr><tr v-if="!notes.length"><td colspan="5" class="bh-seller-notes__empty">{{ labels.empty }}</td></tr></tbody>
        </table></div>
        <nav v-if="pagination.lastPage > 1" class="bh-seller-notes__pagination" :aria-label="labels.pagination"><template v-for="(link,index) in pagination.links" :key="`${link.label}-${index}`"><a v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined" :class="{ 'is-active': link.active }">{{ link.label }}</a><span v-else aria-disabled="true">{{ link.label }}</span></template></nav>
        <dialog id="seller-note-view" class="bh-seller-notes__dialog" aria-labelledby="seller-note-view-title"><header><h2 id="seller-note-view-title">{{ labels.view }}</h2><button class="bh-btn bh-btn--secondary" type="button" :aria-label="labels.close" @click="$event.currentTarget.closest('dialog').close()">×</button></header><p v-if="busy" role="status">{{ labels.loading }}</p><p v-else-if="activeNote" class="bh-seller-notes__full-text">{{ noteDescription }}</p><footer><button class="bh-btn bh-btn--secondary" type="button" @click="$event.currentTarget.closest('dialog').close()">{{ labels.close }}</button></footer></dialog>
    </section>
</template>
