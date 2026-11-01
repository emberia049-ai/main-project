<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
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
    <section class="bh-seller-support-show" aria-labelledby="bh-seller-support-show-title">
        <header class="bh-seller-support-show__heading bh-card">
            <a class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.backToTickets }}</a>
            <div>
                <p class="bh-kicker">SELLER WORKSPACE / SUPPORT</p>
                <h1 id="bh-seller-support-show-title">{{ ticket.subject }} #{{ ticket.code }}</h1>
                <p>{{ ticket.user?.name }} · {{ ticket.createdAt }} · <span class="bh-badge">{{ labels[ticket.status] || ticket.status }}</span></p>
            </div>
        </header>

        <form class="bh-card" method="post" enctype="multipart/form-data" @submit.prevent="sendReply">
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

        <ol class="bh-support-thread">
            <li v-for="item in replies" :key="item.id" class="bh-card bh-support-thread__item">
                <header><img :src="item.user?.avatarUrl" :alt="item.user?.name || ''"><div><strong>{{ item.user?.name }}</strong><time>{{ item.createdAt }}</time></div></header>
                <div v-html="item.replyHtml"></div>
                <p v-for="file in item.attachments" :key="file.id"><a :href="file.url">{{ file.name }}</a></p>
            </li>
            <li class="bh-card bh-support-thread__item">
                <header><img :src="ticket.user?.avatarUrl" :alt="ticket.user?.name || ''"><div><strong>{{ ticket.user?.name }}</strong><time>{{ ticket.createdAt }}</time></div></header>
                <div v-html="ticket.detailsHtml"></div>
                <p v-for="file in ticket.attachments" :key="file.id"><a :href="file.url">{{ file.name }}</a></p>
            </li>
        </ol>
    </section>
</template>
