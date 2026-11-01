<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    tickets: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const showCreate = ref(false)
const subject = ref('')
const details = ref('')
const files = ref([])

function statusClass(status) {
    if (status === 'pending') return 'danger'
    if (status === 'open') return 'secondary'
    return 'success'
}

function onFiles(event) {
    files.value = Array.from(event.target.files || [])
}

function submitTicket() {
    const data = new FormData()
    data.append('subject', subject.value)
    data.append('details', details.value)
    files.value.forEach((file) => data.append('support_files[]', file))
    router.post(props.routes.store, data, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            showCreate.value = false
            subject.value = ''
            details.value = ''
            files.value = []
        },
    })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-support" aria-labelledby="bh-seller-support-title">
        <header class="bh-seller-support__heading">
            <div>
                <p class="bh-kicker">SELLER WORKSPACE / SUPPORT</p>
                <h1 id="bh-seller-support-title">{{ pageTitle }}</h1>
            </div>
            <button class="bh-btn bh-btn--primary" type="button" @click="showCreate = !showCreate">{{ labels.createTicket }}</button>
        </header>

        <form v-if="showCreate" class="bh-seller-support__create bh-card" :action="routes.store" method="post" enctype="multipart/form-data" @submit.prevent="submitTicket">
            <div class="bh-field">
                <label for="ticket-subject">{{ labels.subject }}</label>
                <input id="ticket-subject" v-model="subject" name="subject" type="text" required>
            </div>
            <div class="bh-field">
                <label for="ticket-details">{{ labels.description }}</label>
                <textarea id="ticket-details" v-model="details" name="details" rows="3" :placeholder="labels.typeReply" required></textarea>
            </div>
            <div class="bh-field">
                <label for="ticket-files">{{ labels.attachments }}</label>
                <input id="ticket-files" type="file" name="support_files[]" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt" @change="onFiles">
                <small>{{ labels.attachmentHelp }}</small>
            </div>
            <div class="bh-actions">
                <button class="bh-btn bh-btn--secondary" type="button" @click="showCreate = false">{{ labels.cancel }}</button>
                <button class="bh-btn bh-btn--primary" type="submit">{{ labels.sendTicket }}</button>
            </div>
        </form>

        <div class="bh-seller-support__table-wrap bh-card">
            <table>
                <caption class="bh-visually-hidden">{{ labels.tickets }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ labels.ticketId }}</th>
                        <th scope="col">{{ labels.sendingDate }}</th>
                        <th scope="col">{{ labels.subject }}</th>
                        <th scope="col">{{ labels.status }}</th>
                        <th scope="col">{{ labels.options }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="ticket in tickets" :key="ticket.id">
                        <td>#{{ ticket.code }}</td>
                        <td>{{ ticket.createdAt }}</td>
                        <td>{{ ticket.subject }}</td>
                        <td><span class="bh-badge" :class="`bh-badge--${statusClass(ticket.status)}`">{{ labels[ticket.status] || ticket.status }}</span></td>
                        <td><a class="bh-btn bh-btn--secondary" :href="ticket.showUrl">{{ labels.viewDetails }}</a></td>
                    </tr>
                    <tr v-if="!tickets.length"><td colspan="5">{{ labels.empty }}</td></tr>
                </tbody>
            </table>
            <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'" :aria-disabled="!link.url">{{ link.label }}</a>
            </nav>
        </div>
    </section>
</template>
