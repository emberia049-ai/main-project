<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import axios from 'axios'
import SellerLayout from '../../../Layouts/SellerLayout.vue'

defineOptions({ layout: SellerLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    showDesign: { type: Boolean, default: true },
    notifications: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const selected = ref([])
const allChecked = computed({
    get: () => props.notifications.length > 0 && selected.value.length === props.notifications.length,
    set: (value) => { selected.value = value ? props.notifications.map((item) => item.id) : [] },
})

function toggle(id, event) {
    if (event.target.checked) selected.value = [...new Set([...selected.value, id])]
    else selected.value = selected.value.filter((item) => item !== id)
}

async function bulkDelete() {
    await axios.post(props.routes.bulkDelete, { notification_ids: selected.value })
    router.reload({ only: ['notifications', 'pagination'] })
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-seller-notifications" aria-labelledby="bh-seller-notifications-title">
        <header class="bh-seller-notifications__heading bh-card">
            <div><p class="bh-kicker">SELLER WORKSPACE / ALERTS</p><h1 id="bh-seller-notifications-title">{{ pageTitle }}</h1></div>
            <div class="bh-actions">
                <label class="bh-check"><input v-model="allChecked" type="checkbox"> <span>{{ labels.selectAll }}</span></label>
                <button class="bh-btn bh-btn--danger" type="button" :disabled="!selected.length" @click="bulkDelete">{{ labels.deleteSelection }}</button>
            </div>
        </header>
        <ul class="bh-notification-list">
            <li v-for="notification in notifications" :key="notification.id" class="bh-card bh-notification-list__item">
                <label class="bh-check"><input class="bh-check__input" type="checkbox" :checked="selected.includes(notification.id)" @change="toggle(notification.id, $event)"></label>
                <img v-if="showDesign" :src="notification.image" alt="" class="bh-notification-list__image" @error="$event.target.src = '/assets/img/notification.png'">
                <div><p v-html="notification.contentHtml"></p><small>{{ notification.createdAt }}</small></div>
            </li>
            <li v-if="!notifications.length" class="bh-card bh-notification-list__empty">{{ labels.empty }}</li>
        </ul>
        <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
            <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'" :aria-disabled="!link.url">{{ link.label }}</a>
        </nav>
    </section>
</template>
