<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import StorefrontLayout from '../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    page: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const form = useForm({ name: '', email: '', subject: '', message: '' })
function submit() {
    form.post(props.routes.contactSubmit)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-contact">
        <div class="bh-container">
            <div class="bh-breadcrumb-row">
                <h1 class="bh-heading">{{ labels.contactUs }}</h1>
                <nav aria-label="breadcrumb"><Link :href="'/'">{{ labels.home }}</Link> / {{ labels.contactUs }}</nav>
            </div>
            <div class="bh-card bh-mb" v-if="page.content" v-html="page.content"></div>
            <form class="bh-card" @submit.prevent="submit">
                <div class="bh-card-body bh-grid-2">
                    <input v-model="form.name" class="bh-input bh-mb" type="text" :placeholder="labels.name" required>
                    <input v-model="form.email" class="bh-input bh-mb" type="email" :placeholder="labels.email" required>
                    <input v-model="form.subject" class="bh-input bh-mb bh-col-span-2" type="text" :placeholder="labels.subject" required>
                    <textarea v-model="form.message" class="bh-input bh-mb bh-col-span-2" rows="5" :placeholder="labels.message" required></textarea>
                    <div class="bh-col-span-2 bh-text-right">
                        <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.send }}</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
</template>
