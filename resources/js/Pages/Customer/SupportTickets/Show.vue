<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    ticket: { type: Object, required: true },
    replies: { type: Array, default: () => [] },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const reply = ref('')
const files = ref([])

function onFiles(event) {
    files.value = Array.from(event.target.files || [])
}

function sendReply() {
    const data = new FormData()
    data.append('ticket_id', props.ticket.id)
    data.append('reply', reply.value)
    files.value.forEach((file) => data.append('support_files[]', file))
    router.post(props.routes.replyStore, data, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            reply.value = ''
            files.value = []
        },
    })
}
</script>

<template>
    <Head :title="`${ticket.subject} #${ticket.code}`" />
    <section class="bh-customer-support-show" aria-labelledby="bh-customer-support-show-title">
        <header class="bh-card bh-section-head">
            <div>
                <p class="bh-kicker">{{ labels.customerWorkspace || 'CUSTOMER ACCOUNT / SUPPORT' }}</p>
                <h1 id="bh-customer-support-show-title" class="bh-title">{{ ticket.subject }} #{{ ticket.code }}</h1>
                <p class="bh-copy">
                    {{ ticket.user?.name }} · {{ ticket.createdAt }} ·
                    <span class="bh-badge">{{ labels[ticket.status] || ticket.status }}</span>
                </p>
            </div>
            <Link class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.backToTickets }}</Link>
        </header>

        <form class="bh-card bh-support-reply" method="post" enctype="multipart/form-data" @submit.prevent="sendReply">
            <div class="bh-field">
                <label for="ticket-reply">{{ labels.reply }}</label>
                <textarea id="ticket-reply" v-model="reply" name="reply" rows="4" required></textarea>
            </div>
            <div class="bh-field">
                <label for="reply-files">{{ labels.attachments }}</label>
                <input id="reply-files" type="file" name="support_files[]" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt" @change="onFiles">
                <small>{{ labels.attachmentHelp }}</small>
            </div>
            <div class="bh-actions">
                <button class="bh-btn bh-btn--primary" type="submit">{{ labels.sendReply }}</button>
            </div>
        </form>

        <div class="bh-card bh-ticket-original">
            <header class="bh-ticket-original__head">
                <strong>{{ labels.originalTicket || 'Original description' }}</strong>
                <time class="bh-muted">{{ ticket.createdAt }}</time>
            </header>
            <div class="bh-ticket-original__content" v-html="ticket.detailsHtml || ticket.details"></div>
            <div v-if="ticket.attachments && ticket.attachments.length > 0" class="bh-ticket-attachments">
                <p v-for="file in ticket.attachments" :key="file.id">
                    <a :href="file.url" target="_blank">{{ file.name }}</a>
                </p>
            </div>
        </div>

        <ol v-if="replies.length > 0" class="bh-support-thread">
            <li v-for="item in replies" :key="item.id" class="bh-card bh-support-thread__item">
                <header>
                    <strong>{{ item.user?.name }}</strong>
                    <time class="bh-muted">{{ item.createdAt }}</time>
                </header>
                <div class="bh-support-thread__body" v-html="item.replyHtml || item.reply"></div>
                <div v-if="item.attachments && item.attachments.length > 0" class="bh-ticket-attachments">
                    <p v-for="file in item.attachments" :key="file.id">
                        <a :href="file.url" target="_blank">{{ file.name }}</a>
                    </p>
                </div>
            </li>
        </ol>
    </section>
</template>
