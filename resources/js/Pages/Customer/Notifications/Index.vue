<script setup>
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    notifications: { type: Array, default: () => [] },
    showImage: { type: Boolean, default: true },
    pagination: { type: Object, default: () => ({ links: [] }) },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const selected = ref(new Set())
const allChecked = ref(false)
function toggleAll() {
    if (allChecked.value) selected.value = new Set()
    else selected.value = new Set(props.notifications.map((n) => n.id))
}
function toggle(id) {
    const next = new Set(selected.value)
    next.has(id) ? next.delete(id) : next.add(id)
    selected.value = next
}
function bulkDelete() {
    window.axios.post(props.routes.bulkDelete, { notification_ids: [...selected.value] }).then((res) => {
        window.location.reload()
    }).catch(() => window.alert(props.labels.wentWrong))
}
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-notifications" aria-labelledby="bh-notif-title">
        <div class="bh-card">
            <header class="bh-card--row">
                <h1 id="bh-notif-title" class="bh-heading">{{ pageTitle }}</h1>
                <div class="bh-dropdown">
                    <button type="button" class="bh-btn bh-btn--ghost" @click="bulkDelete">{{ labels.deleteSelection }}</button>
                </div>
            </header>
            <div class="bh-card-body">
                <label class="bh-check-all"><input type="checkbox" class="check-all" v-model="allChecked" @change="toggleAll"> {{ labels.selectAll }}</label>
                <ul class="bh-notif-list">
                    <li v-for="n in notifications" :key="n.id" class="bh-notif-item">
                        <label class="bh-check"><input type="checkbox" class="check-one" :checked="selected.has(n.id)" @change="toggle(n.id)"></label>
                        <img v-if="showImage && n.image" class="bh-notif-img" :class="n.imageClass" :src="n.image" alt="" @error="$event.target.src = '/assets/img/notification.png'">
                        <div>
                            <p class="bh-notif-text"><a v-if="n.link" :href="n.link">{{ n.content }}</a><template v-else>{{ n.content }}</template></p>
                            <small class="bh-muted">{{ n.createdAt }}</small>
                        </div>
                    </li>
                    <li v-if="!notifications.length" class="bh-notif-empty">{{ labels.noNotification }}</li>
                </ul>
                <nav v-if="pagination.links?.length" class="bh-pagination" :aria-label="labels.pagination">
                    <a v-for="link in pagination.links" :key="link.label + link.url" class="bh-pagination__link" :class="{ 'is-active': link.active }" :href="link.url || '#'">{{ link.label }}</a>
                </nav>
            </div>
        </div>
    </section>
</template>
