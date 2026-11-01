<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    modelValue: { type: [Number, String], default: '' },
    initialUrl: { type: String, default: '' },
    mediaUrl: { type: String, required: true },
    name: { type: String, required: true },
    labels: { type: Object, required: true },
    csrfToken: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue'])
const images = ref([])
const open = ref(false)
const dialogElement = ref(null)
const busy = ref(false)
const error = ref('')
const currentId = computed(() => String(props.modelValue || ''))
const currentUrl = computed(() => images.value.find((image) => String(image.id) === currentId.value)?.url || props.initialUrl)

async function loadImages() {
    error.value = ''
    try {
        const response = await fetch(props.mediaUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!response.ok) throw new Error('Unable to load image library')
        images.value = await response.json()
    } catch (exception) {
        error.value = exception.message
    }
}

async function chooseFile(event) {
    const file = event.target.files?.[0]
    if (!file) return
    busy.value = true
    error.value = ''
    try {
        await loadImages()
        const previousIds = new Set(images.value.map((image) => String(image.id)))
        const data = new FormData()
        data.append('aiz_file', file)
        const response = await fetch('/aiz-uploader/upload', {
            method: 'POST', body: data, credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': props.csrfToken, Accept: 'application/json' },
        })
        if (!response.ok) throw new Error(props.labels.imageUploadFailed)
        await loadImages()
        const uploaded = images.value.find((image) => !previousIds.has(String(image.id)))
        if (uploaded) emit('update:modelValue', uploaded.id)
        open.value = true
        dialogElement.value?.showModal()
    } catch (exception) {
        error.value = exception.message || props.labels.imageUploadFailed
    } finally {
        busy.value = false
        event.target.value = ''
    }
}

async function showLibrary() {
    await loadImages()
    open.value = true
    dialogElement.value?.showModal()
}

function selectImage(image) {
    emit('update:modelValue', image.id)
    dialogElement.value?.close()
}

function clearImage() {
    emit('update:modelValue', '')
}
</script>

<template>
    <div class="bh-image-picker">
        <input :name="name" type="hidden" :value="currentId">
        <div v-if="currentUrl" class="bh-image-picker__preview"><img :src="currentUrl" alt=""></div>
        <div class="bh-image-picker__actions">
            <button class="bh-btn bh-btn--secondary" type="button" @click="showLibrary">{{ labels.selectImage }}</button>
            <label class="bh-btn bh-btn--secondary bh-image-picker__upload">{{ busy ? labels.uploading : labels.uploadImage }}<input type="file" accept="image/*" :disabled="busy" @change="chooseFile"></label>
            <button v-if="currentId" class="bh-btn bh-btn--secondary" type="button" @click="clearImage">{{ labels.clearImage }}</button>
        </div>
        <p v-if="error" class="bh-image-picker__error" role="alert">{{ error }}</p>
        <dialog ref="dialogElement" class="bh-image-picker__dialog" :aria-label="labels.imageLibrary" @close="open = false" @cancel="open = false">
            <header><h3>{{ labels.imageLibrary }}</h3><button class="bh-btn bh-btn--secondary" type="button" @click="dialogElement?.close()">{{ labels.close || 'Close' }}</button></header>
            <p v-if="!images.length && !error">{{ labels.noImages }}</p>
            <div class="bh-image-picker__grid"><button v-for="image in images" :key="image.id" type="button" :aria-pressed="String(image.id) === currentId" @click="selectImage(image)"><img :src="image.url" :alt="image.name"><span>{{ image.name }}</span></button></div>
        </dialog>
    </div>
</template>
