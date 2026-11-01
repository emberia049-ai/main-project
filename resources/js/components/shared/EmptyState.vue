<script setup>
defineProps({
    title: { type: String, default: '' },
    message: { type: String, required: true },
})
</script>

<template>
    <div class="bh-empty-state" role="status">
        <span aria-hidden="true">i</span>
        <div>
            <h2 v-if="title">{{ title }}</h2>
            <p>{{ message }}</p>
        </div>
    </div>
</template>
