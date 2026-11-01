<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    conversation: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const messages = ref(props.conversation.messages)
const form = useForm({ conversation_id: props.conversation.id, message: '' })
let timer = null

function refresh() {
    window.axios.post(props.routes.refresh, { id: props.conversation.encryptedId }).then((res) => {
        // partial HTML refresh kept for parity; messages re-derived on reload
    }).catch(() => {})
}
function send() {
    form.post(props.routes.store, {
        onSuccess: () => { form.reset('message'); messages.value = [...messages.value] ; window.location.reload() },
    })
}
onMounted(() => { timer = setInterval(refresh, 5000) })
onUnmounted(() => clearInterval(timer))
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-conversation-show" aria-labelledby="bh-conv-show-title">
        <header class="bh-titlebar"><h1 id="bh-conv-show-title" class="bh-heading">{{ labels.with }}<Link v-if="conversation.otherShopSlug" :href="`/shop/${conversation.otherShopSlug}`">{{ conversation.otherName }}</Link><template v-else>{{ conversation.otherName }}</template></h1></header>
        <div class="bh-card">
            <div class="bh-card-head">
                <h2>{{ conversation.title }}</h2>
                <p class="bh-muted">{{ labels.betweenYouAnd }} {{ conversation.otherName }}</p>
            </div>
            <div class="bh-card-body">
                <div id="messages">
                    <div v-for="m in messages" :key="m.id" class="bh-message" :class="m.mine ? 'bh-message--mine' : 'bh-message--other'">
                        <img class="bh-avatar" :src="m.avatar" alt="" @error="$event.target.src = '/assets/img/avatar-place.png'">
                        <div>
                            <div class="bh-bubble">{{ m.message }}</div>
                            <small class="bh-muted">{{ m.createdAt }}</small>
                        </div>
                    </div>
                </div>
                <form class="bh-reply" @submit.prevent="send">
                    <textarea v-model="form.message" class="bh-input" rows="4" :placeholder="labels.typeReply" required></textarea>
                    <div class="bh-actions bh-text-right">
                        <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.send }}</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>
