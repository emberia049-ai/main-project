<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    conversation: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const form = useForm({ conversation_id: props.conversation.id, message: '' })
function send() { form.post(props.routes.messageStore, { preserveScroll: true, onSuccess: () => { form.message = '' } }) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-conversation-show" aria-labelledby="bh-conv-show-title">
        <header class="bh-seller-conversation-show__heading bh-card"><div><Link :href="routes.index">← {{ labels.back }}</Link><h1 id="bh-conv-show-title">{{ conversation.title }}</h1></div></header>
        <div class="bh-card bh-messages">
            <div v-for="message in conversation.messages" :key="message.id" class="bh-message" :class="{ 'bh-message--mine': message.mine }"><strong>{{ message.sender }}</strong><p>{{ message.message }}</p><small>{{ message.createdAt }}</small></div>
            <p v-if="!conversation.messages.length">{{ labels.empty }}</p>
        </div>
        <form class="bh-card bh-message-form" @submit.prevent="send">
            <input v-model="form.message" class="bh-input" :placeholder="labels.typeMessage" required>
            <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.send }}</button>
        </form>
    </section>
</template>
