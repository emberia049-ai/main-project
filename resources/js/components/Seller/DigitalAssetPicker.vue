<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
    modelValue: { type: [String, Number, Array], default: '' }, name: { type: String, required: true },
    multiple: { type: Boolean, default: false }, accept: { type: String, default: '*/*' },
    mediaUrl: { type: String, required: true }, initialUrls: { type: Object, default: () => ({}) },
    labels: { type: Object, required: true }, csrfToken: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue'])
const files = ref([])
const ids = ref(normalize(props.modelValue))
const dialog = ref(null)
const busy = ref(false)
const error = ref('')
const selectedFiles = computed(() => ids.value.map((id) => files.value.find((file) => String(file.id) === id) || {
    id, name: `#${id}`, url: props.initialUrls[id] || '', type: 'image',
}))

watch(() => props.modelValue, (value) => { ids.value = normalize(value) })

function normalize(value) {
    const list = Array.isArray(value) ? value : String(value || '').split(',')
    return list.map(String).filter(Boolean)
}

function emitIds() {
    emit('update:modelValue', props.multiple ? ids.value.join(',') : (ids.value[0] || ''))
}

async function loadFiles() {
    error.value = ''
    try {
        const response = await fetch(props.mediaUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!response.ok) throw new Error(props.labels.error)
        files.value = await response.json()
    } catch (exception) {
        error.value = exception.message || props.labels.error
    }
}

async function openLibrary() {
    await loadFiles()
    dialog.value?.showModal()
}

function selectFile(file) {
    const key = String(file.id)
    if (props.multiple) ids.value = ids.value.includes(key) ? ids.value.filter((id) => id !== key) : [...ids.value, key]
    else ids.value = [key]
    emitIds()
    if (!props.multiple) dialog.value?.close()
}

function removeFile(id) {
    ids.value = ids.value.filter((value) => value !== String(id))
    emitIds()
}

async function upload(event) {
    const selected = event.target.files?.[0]
    if (!selected) return
    busy.value = true
    error.value = ''
    try {
        await loadFiles()
        const before = new Set(files.value.map((file) => String(file.id)))
        const payload = new FormData()
        payload.append('aiz_file', selected)
        const response = await fetch('/aiz-uploader/upload', { method: 'POST', body: payload, credentials: 'same-origin', headers: {
            'X-CSRF-TOKEN': props.csrfToken, Accept: 'application/json',
        } })
        if (!response.ok) throw new Error(props.labels.error)
        await loadFiles()
        const added = files.value.find((file) => !before.has(String(file.id)))
        if (added) {
            if (props.multiple) ids.value = [...new Set([...ids.value, String(added.id)])]
            else ids.value = [String(added.id)]
            emitIds()
        }
        dialog.value?.showModal()
    } catch (exception) {
        error.value = exception.message || props.labels.error
    } finally {
        busy.value = false
        event.target.value = ''
    }
}
</script>

<template>
    <div class="bh-digital-asset-picker">
        <input type="hidden" :name="name" :value="ids.join(',')">
        <div v-if="selectedFiles.length" class="bh-digital-asset-picker__selected">
            <div v-for="file in selectedFiles" :key="file.id" class="bh-digital-asset-picker__file">
                <img v-if="file.type === 'image' && file.url" :src="file.url" alt="">
                <span v-else aria-hidden="true">▤</span><span>{{ file.name }}</span>
                <button class="bh-btn bh-btn--secondary" type="button" :aria-label="`${labels.remove} ${file.name}`" @click="removeFile(file.id)">×</button>
            </div>
        </div>
        <div class="bh-image-picker__actions">
            <button type="button" class="bh-btn bh-btn--secondary" @click="openLibrary">{{ labels.imagePicker }}</button>
            <label class="bh-btn bh-btn--secondary bh-image-picker__upload">{{ busy ? labels.uploading : labels.upload }}<input type="file" :accept="accept" :disabled="busy" @change="upload"></label>
        </div>
        <p v-if="error" class="bh-image-picker__error" role="alert">{{ error }}</p>
        <dialog ref="dialog" class="bh-image-picker__dialog" :aria-label="labels.imagePicker">
            <header><h3>{{ labels.imagePicker }}</h3><button type="button" class="bh-btn bh-btn--secondary" @click="dialog?.close()">{{ labels.close }}</button></header>
            <p v-if="!files.length && !error">{{ labels.noImages }}</p>
            <div class="bh-image-picker__grid"><button v-for="file in files" :key="file.id" type="button" :aria-pressed="ids.includes(String(file.id))" @click="selectFile(file)"><img v-if="file.type === 'image'" :src="file.url" :alt="file.name"><span>{{ file.name }}</span></button></div>
        </dialog>
    </div>
</template>
