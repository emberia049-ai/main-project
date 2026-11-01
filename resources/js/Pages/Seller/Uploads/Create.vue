<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const uploading = ref(false)
async function onFiles(event) {
    const files = [...event.target.files]
    if (!files.length) return
    uploading.value = true
    for (const file of files) {
        const data = new FormData()
        data.append('aiz_file', file)
        await axios.post(props.routes.upload, data)
    }
    uploading.value = false
    router.visit(props.routes.index)
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-upload-create" aria-labelledby="bh-upload-create-title">
        <header class="bh-seller-upload-create__heading bh-card"><div><Link :href="routes.index">← {{ labels.back }}</Link><h1 id="bh-upload-create-title">{{ pageTitle }}</h1></div></header>
        <label class="bh-dropzone bh-card">
            <input type="file" multiple class="bh-visually-hidden" @change="onFiles">
            <strong>{{ uploading ? labels.uploading : labels.dropFiles }}</strong>
        </label>
    </section>
</template>
