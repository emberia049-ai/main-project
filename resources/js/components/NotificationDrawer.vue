<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'

const props = defineProps({
    endpoint: { type: String, default: '/notifications/drawer' },
    markReadEndpoint: { type: String, default: '/notifications/mark-all-read' },
    allNotificationsUrl: { type: String, default: '/all-notifications' },
    pollIntervalMs: { type: Number, default: 30000 },
})

const isOpen = ref(false)
const unreadCount = ref(0)
const notifications = ref([])
const loading = ref(false)
let timer = null

const csrfToken = typeof document !== 'undefined'
    ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    : ''

function fetchNotifications() {
    if (!props.endpoint || typeof window === 'undefined' || !window.axios) return
    window.axios.get(props.endpoint, {
        headers: { 'Accept': 'application/json' },
    }).then((res) => {
        if (res.data) {
            unreadCount.value = Number(res.data.unreadCount || 0)
            if (Array.isArray(res.data.notifications)) {
                notifications.value = res.data.notifications
            }
        }
    }).catch(() => {})
}

function toggleDrawer() {
    isOpen.value = !isOpen.value
    if (isOpen.value) {
        fetchNotifications()
    }
}

function closeDrawer() {
    isOpen.value = false
}

function markAllAsRead() {
    if (!props.markReadEndpoint || typeof window === 'undefined' || !window.axios) return
    loading.value = true
    window.axios.post(props.markReadEndpoint, {}, {
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
    }).then(() => {
        unreadCount.value = 0
        notifications.value = notifications.value.map(n => ({ ...n, read: true }))
    }).catch(() => {}).finally(() => {
        loading.value = false
    })
}

function handleClickOutside(event) {
    if (isOpen.value && !event.target.closest('.bh-notification-drawer')) {
        closeDrawer()
    }
}

onMounted(() => {
    fetchNotifications()
    if (props.pollIntervalMs > 0) {
        timer = setInterval(fetchNotifications, props.pollIntervalMs)
    }
    if (typeof document !== 'undefined') {
        document.addEventListener('pointerdown', handleClickOutside)
    }
})

onBeforeUnmount(() => {
    if (timer) clearInterval(timer)
    if (typeof document !== 'undefined') {
        document.removeEventListener('pointerdown', handleClickOutside)
    }
})
</script>

<template>
    <div class="bh-notification-drawer">
        <button
            type="button"
            class="bh-notification-drawer__trigger"
            :aria-expanded="isOpen"
            aria-haspopup="dialog"
            aria-label="Notifications"
            @click="toggleDrawer"
        >
            <span class="bh-notification-drawer__icon" aria-hidden="true">🔔</span>
            <span v-if="unreadCount > 0" class="bh-notification-drawer__badge">
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </span>
        </button>

        <div
            v-if="isOpen"
            class="bh-notification-drawer__panel"
            role="region"
            aria-label="Recent notifications"
        >
            <header class="bh-notification-drawer__header">
                <div>
                    <h3 class="bh-notification-drawer__title">Notifications</h3>
                    <span v-if="unreadCount > 0" class="bh-notification-drawer__count">
                        {{ unreadCount }} unread
                    </span>
                </div>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    class="bh-notification-drawer__mark-read"
                    :disabled="loading"
                    @click="markAllAsRead"
                >
                    Mark all read
                </button>
            </header>

            <div class="bh-notification-drawer__list">
                <div v-if="notifications.length === 0" class="bh-notification-drawer__empty">
                    <span>📭</span>
                    <p>No recent notifications</p>
                </div>

                <a
                    v-for="item in notifications"
                    :key="item.id"
                    :href="item.link || '#'"
                    class="bh-notification-drawer__item"
                    :class="{ 'is-unread': !item.read }"
                    @click="closeDrawer"
                >
                    <div class="bh-notification-drawer__dot" aria-hidden="true" />
                    <div class="bh-notification-drawer__body">
                        <p class="bh-notification-drawer__text">{{ item.content }}</p>
                        <small class="bh-notification-drawer__time">{{ item.createdAt }}</small>
                    </div>
                </a>
            </div>

            <footer class="bh-notification-drawer__footer">
                <a
                    :href="allNotificationsUrl"
                    class="bh-notification-drawer__all-link"
                    @click="closeDrawer"
                >
                    View All Notifications &rarr;
                </a>
            </footer>
        </div>
    </div>
</template>

<style scoped>
.bh-notification-drawer {
    position: relative;
    display: inline-block;
}

.bh-notification-drawer__trigger {
    background: transparent;
    border: none;
    cursor: pointer;
    position: relative;
    padding: 0.5rem;
    border-radius: 0.375rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: inherit;
    transition: background 0.15s ease;
}

.bh-notification-drawer__trigger:hover {
    background: rgba(0, 0, 0, 0.05);
}

.bh-notification-drawer__icon {
    font-size: 1.25rem;
    line-height: 1;
}

.bh-notification-drawer__badge {
    position: absolute;
    top: 0.125rem;
    right: 0.125rem;
    background: #ef4444;
    color: #ffffff;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.0625rem 0.3125rem;
    border-radius: 9999px;
    min-width: 1rem;
    text-align: center;
    line-height: 1.2;
}

.bh-notification-drawer__panel {
    position: absolute;
    top: calc(100% + 0.5rem);
    right: 0;
    width: 320px;
    max-width: 90vw;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.bh-notification-drawer__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.875rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
}

.bh-notification-drawer__title {
    font-size: 0.9375rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

.bh-notification-drawer__count {
    font-size: 0.75rem;
    color: #64748b;
}

.bh-notification-drawer__mark-read {
    background: transparent;
    border: none;
    color: #2563eb;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
}

.bh-notification-drawer__mark-read:hover {
    text-decoration: underline;
}

.bh-notification-drawer__list {
    max-height: 360px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}

.bh-notification-drawer__empty {
    padding: 2.5rem 1rem;
    text-align: center;
    color: #64748b;
    font-size: 0.875rem;
}

.bh-notification-drawer__empty span {
    font-size: 2rem;
    display: block;
    margin-bottom: 0.25rem;
}

.bh-notification-drawer__empty p {
    margin: 0;
}

.bh-notification-drawer__item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #f8fafc;
    text-decoration: none;
    color: inherit;
    transition: background 0.12s ease;
}

.bh-notification-drawer__item:hover {
    background: #f8fafc;
}

.bh-notification-drawer__item.is-unread {
    background: #f0fdf4;
}

.bh-notification-drawer__dot {
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 9999px;
    background: transparent;
    margin-top: 0.375rem;
    flex-shrink: 0;
}

.bh-notification-drawer__item.is-unread .bh-notification-drawer__dot {
    background: #2563eb;
}

.bh-notification-drawer__body {
    flex: 1;
    min-width: 0;
}

.bh-notification-drawer__text {
    font-size: 0.8125rem;
    color: #1e293b;
    margin: 0 0 0.25rem 0;
    line-height: 1.4;
    word-break: break-word;
}

.bh-notification-drawer__time {
    font-size: 0.6875rem;
    color: #94a3b8;
}

.bh-notification-drawer__footer {
    padding: 0.625rem 1rem;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
    text-align: center;
}

.bh-notification-drawer__all-link {
    font-size: 0.8125rem;
    font-weight: 600;
    color: #2563eb;
    text-decoration: none;
}

.bh-notification-drawer__all-link:hover {
    text-decoration: underline;
}
</style>

