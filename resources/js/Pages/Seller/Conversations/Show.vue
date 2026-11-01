<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    conversation: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const messages = ref(props.conversation.messages || [])
const messagesContainer = ref(null)
const form = useForm({
    conversation_id: props.conversation.id,
    message: '',
})
let timer = null

function scrollToBottom() {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
        }
    })
}

function refresh() {
    if (!props.routes.refresh || typeof window === 'undefined' || !window.axios) return
    window.axios.post(props.routes.refresh, {
        id: props.conversation.encryptedId,
    }, {
        headers: { 'Accept': 'application/json' },
    }).then((res) => {
        if (res.data && Array.isArray(res.data.messages)) {
            const previousCount = messages.value.length
            messages.value = res.data.messages
            if (res.data.messages.length > previousCount) {
                scrollToBottom()
            }
        }
    }).catch(() => {})
}

function send() {
    form.post(props.routes.messageStore, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('message')
            refresh()
            scrollToBottom()
        },
    })
}

onMounted(() => {
    scrollToBottom()
    timer = setInterval(refresh, 4000)
})

onUnmounted(() => {
    if (timer) clearInterval(timer)
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-conversation-show" aria-labelledby="bh-conv-show-title">
        <header class="bh-seller-conversation-show__heading bh-card">
            <div>
                <Link :href="routes.index">&larr; {{ labels.back }}</Link>
                <h1 id="bh-conv-show-title">{{ conversation.title }}</h1>
            </div>
        </header>

        <div class="bh-card bh-messages" ref="messagesContainer">
            <div
                v-for="message in messages"
                :key="message.id"
                class="bh-message"
                :class="{ 'bh-message--mine': message.mine }"
            >
                <strong>{{ message.sender }}</strong>
                <p>{{ message.message }}</p>
                <small>{{ message.createdAt }}</small>
            </div>
            <p v-if="!messages.length" class="bh-empty-messages">{{ labels.empty }}</p>
        </div>

        <form class="bh-card bh-message-form" @submit.prevent="send">
            <input
                v-model="form.message"
                class="bh-input"
                :placeholder="labels.typeMessage"
                required
            >
            <button
                class="bh-btn bh-btn--primary"
                type="submit"
                :disabled="form.processing"
            >
                {{ labels.send }}
            </button>
        </form>
    </section>
</template>

<style scoped>
.bh-messages {
    max-height: 480px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    padding: 1rem;
}

.bh-message {
    padding: 0.75rem;
    border-radius: 0.5rem;
    background: #f1f5f9;
    max-width: 80%;
    align-self: flex-start;
}

.bh-message--mine {
    background: #e0e7ff;
    align-self: flex-end;
}

.bh-message p {
    margin: 0.25rem 0;
}

.bh-empty-messages {
    text-align: center;
    color: #64748b;
    padding: 2rem 0;
}

.bh-message-form {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    margin-top: 1rem;
}

.bh-input {
    flex: 1;
    padding: 0.5rem 0.75rem;
    border: 1px solid #cbd5e1;
    border-radius: 0.375rem;
}
</style>
