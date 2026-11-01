<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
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
    <section class="bh-customer-support" aria-labelledby="bh-customer-support-title">
        <header class="bh-card bh-section-head">
            <div>
                <p class="bh-kicker">{{ labels.customerWorkspace || 'CUSTOMER ACCOUNT / SUPPORT' }}</p>
                <h1 id="bh-customer-support-title" class="bh-title">{{ pageTitle }}</h1>
            </div>
            <button class="bh-btn bh-btn--primary" type="button" @click="showCreate = !showCreate">{{ labels.createTicket }}</button>
        </header>

        <form v-if="showCreate" class="bh-card bh-support-create" :action="routes.store" method="post" enctype="multipart/form-data" @submit.prevent="submitTicket">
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

        <div class="bh-card bh-table-wrap">
            <table v-if="tickets.length > 0">
                <thead>
                    <tr>
                        <th>{{ labels.ticketId }}</th>
                        <th>{{ labels.sendingDate }}</th>
                        <th>{{ labels.subject }}</th>
                        <th>{{ labels.status }}</th>
                        <th class="bh-text-right">{{ labels.options }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="ticket in tickets" :key="ticket.id">
                        <td><strong>#{{ ticket.code }}</strong></td>
                        <td class="bh-muted">{{ ticket.createdAt }}</td>
                        <td>{{ ticket.subject }}</td>
                        <td>
                            <span class="bh-badge" :class="`bh-badge--${statusClass(ticket.status)}`">{{ labels[ticket.status] || ticket.status }}</span>
                        </td>
                        <td class="bh-text-right">
                            <Link class="bh-btn bh-btn--secondary bh-btn--sm" :href="ticket.showUrl">{{ labels.viewDetails }}</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div v-else class="bh-empty-state">
                <p>{{ labels.empty }}</p>
            </div>
        </div>

        <nav v-if="pagination.links && pagination.links.length > 3" class="bh-pagination" :aria-label="labels.pagination">
            <template v-for="(link, i) in pagination.links" :key="i">
                <Link v-if="link.url" :href="link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" v-html="link.label"></Link>
                <span v-else class="bh-pagination__link is-disabled" v-html="link.label"></span>
            </template>
        </nav>
    </section>
</template>
