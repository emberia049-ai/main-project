<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })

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
    form.post(props.routes.store, {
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
    <section class="bh-conversation-show" aria-labelledby="bh-conv-show-title">
        <header class="bh-titlebar">
            <h1 id="bh-conv-show-title" class="bh-heading">
                {{ labels.with }}
                <Link v-if="conversation.otherShopSlug" :href="`/shop/${conversation.otherShopSlug}`">
                    {{ conversation.otherName }}
                </Link>
                <template v-else>{{ conversation.otherName }}</template>
            </h1>
        </header>

        <div class="bh-card">
            <div class="bh-card-head">
                <h2>{{ conversation.title }}</h2>
                <p class="bh-muted">{{ labels.betweenYouAnd }} {{ conversation.otherName }}</p>
            </div>
            <div class="bh-card-body">
                <div id="messages" ref="messagesContainer" class="bh-messages-scroll">
                    <div
                        v-for="m in messages"
                        :key="m.id"
                        class="bh-message"
                        :class="m.mine ? 'bh-message--mine' : 'bh-message--other'"
                    >
                        <img
                            class="bh-avatar"
                            :src="m.avatar"
                            alt=""
                            @error="$event.target.src = '/assets/img/avatar-place.png'"
                        >
                        <div>
                            <div class="bh-bubble">{{ m.message }}</div>
                            <small class="bh-muted">{{ m.createdAt }}</small>
                        </div>
                    </div>
                </div>

                <form class="bh-reply" @submit.prevent="send">
                    <textarea
                        v-model="form.message"
                        class="bh-input"
                        rows="3"
                        :placeholder="labels.typeReply"
                        required
                    />
                    <div class="bh-actions bh-text-right">
                        <button
                            class="bh-btn bh-btn--primary"
                            type="submit"
                            :disabled="form.processing"
                        >
                            {{ labels.send }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bh-messages-scroll {
    max-height: 480px;
    overflow-y: auto;
    padding: 1rem 0;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.bh-message {
    display: flex;
    gap: 0.75rem;
    align-items: flex-end;
}

.bh-message--mine {
    flex-direction: row-reverse;
}

.bh-avatar {
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 9999px;
    object-fit: cover;
}

.bh-bubble {
    background: #f1f5f9;
    padding: 0.625rem 0.875rem;
    border-radius: 0.75rem;
    font-size: 0.875rem;
    color: #0f172a;
    max-width: 480px;
}

.bh-message--mine .bh-bubble {
    background: #2563eb;
    color: #ffffff;
}

.bh-reply {
    margin-top: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
</style>
