<script setup>
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import NotificationDrawer from '../Components/NotificationDrawer.vue'

const page = usePage()

const delivery = computed(() => page.props.deliveryContext || {
    name: page.props.user?.name || 'Delivery Partner',
    email: page.props.user?.email || '',
    phone: page.props.user?.phone || '',
    avatarUrl: page.props.user?.avatar || null,
    totalEarnings: page.props.stats?.totalEarningsFormatted || '$0.00',
    pendingCount: page.props.stats?.pendingCount || 0,
})

const routes = computed(() => page.props.routes || {
    dashboard: '/dashboard',
    assignedDeliveries: '/assigned-deliveries',
    completedDeliveries: '/completed-deliveries',
    earnings: '/total-earnings',
    profile: '/profile',
    logout: '/logout',
})

const labels = computed(() => ({
    workspace: 'Delivery Operations Portal',
    dashboard: 'Dashboard',
    assigned: 'Assigned Deliveries',
    completed: 'Completed Deliveries',
    earnings: 'Earnings & Collections',
    profile: 'Profile',
    logout: 'Logout',
    activeDeliveries: 'Active Deliveries',
    totalEarned: 'Total Earned',
    ...(page.props.labels || {}),
}))

const csrfToken = typeof document !== 'undefined'
    ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    : ''

const navItems = computed(() => [
    { label: labels.value.dashboard, href: routes.value.dashboard, icon: 'dashboard' },
    { label: labels.value.assigned, href: routes.value.assignedDeliveries, icon: 'box', badge: delivery.value.pendingCount },
    { label: labels.value.completed, href: routes.value.completedDeliveries, icon: 'check' },
    { label: labels.value.earnings, href: routes.value.earnings, icon: 'dollar' },
    { label: labels.value.profile, href: routes.value.profile, icon: 'user' },
].filter(item => Boolean(item.href)))

function isCurrent(href) {
    if (!href) return false
    const currentPath = page.url.split('?')[0]
    try {
        return currentPath === new URL(href, window.location.origin).pathname
    } catch {
        return currentPath === href
    }
}
</script>

<template>
    <Head :title="page.props.pageTitle || labels.workspace" />

    <div class="bh-delivery-shell">
        <header class="bh-delivery-shell__header">
            <div class="bh-delivery-shell__brand">
                <Link :href="routes.dashboard" class="bh-delivery-shell__brand-link">
                    <span class="bh-delivery-shell__logo-icon">🚚</span>
                    <div>
                        <strong class="bh-delivery-shell__brand-name">{{ delivery.name }}</strong>
                        <span class="bh-delivery-shell__badge bh-delivery-shell__badge--online">Active Partner</span>
                    </div>
                </Link>
            </div>

            <div class="bh-delivery-shell__quick-stats">
                <div class="bh-delivery-pill">
                    <span class="bh-delivery-pill__label">{{ labels.activeDeliveries }}:</span>
                    <strong class="bh-delivery-pill__val">{{ delivery.pendingCount }}</strong>
                </div>
                <div class="bh-delivery-pill bh-delivery-pill--success">
                    <span class="bh-delivery-pill__label">{{ labels.totalEarned }}:</span>
                    <strong class="bh-delivery-pill__val">{{ delivery.totalEarnings }}</strong>
                </div>
            </div>

            <div class="bh-delivery-shell__actions">
                <NotificationDrawer endpoint="/notifications/drawer" mark-read-endpoint="/notifications/mark-all-read" all-notifications-url="/all-notifications" />
                <span class="bh-delivery-shell__user-email">{{ delivery.email }}</span>
                <form :action="routes.logout" method="POST" class="bh-delivery-shell__logout-form">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button type="submit" class="bh-delivery-shell__logout-btn">{{ labels.logout }}</button>
                </form>
            </div>
        </header>

        <nav class="bh-delivery-shell__nav" :aria-label="labels.workspace">
            <div class="bh-delivery-shell__nav-inner">
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="item.href"
                    class="bh-delivery-shell__nav-link"
                    :class="{ 'is-active': isCurrent(item.href) }"
                    :aria-current="isCurrent(item.href) ? 'page' : undefined"
                >
                    <span>{{ item.label }}</span>
                    <span v-if="item.badge" class="bh-delivery-shell__counter">{{ item.badge }}</span>
                </Link>
            </div>
        </nav>

        <main class="bh-delivery-shell__content" tabindex="-1">
            <slot />
        </main>
    </div>
</template>

<style scoped>
.bh-delivery-shell {
    min-height: 100vh;
    background: #f8fafc;
    color: #0f172a;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    display: flex;
    flex-direction: column;
}

.bh-delivery-shell__header {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    padding: 0.875rem 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.bh-delivery-shell__brand-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
    color: inherit;
}

.bh-delivery-shell__logo-icon {
    font-size: 1.75rem;
    line-height: 1;
}

.bh-delivery-shell__brand-name {
    display: block;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
}

.bh-delivery-shell__badge {
    display: inline-block;
    font-size: 0.75rem;
    padding: 0.125rem 0.5rem;
    border-radius: 9999px;
    font-weight: 600;
}

.bh-delivery-shell__badge--online {
    background: #ecfdf5;
    color: #059669;
}

.bh-delivery-shell__quick-stats {
    display: flex;
    gap: 0.75rem;
    align-items: center;
}

.bh-delivery-pill {
    background: #f1f5f9;
    padding: 0.375rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 0.8125rem;
    display: flex;
    gap: 0.375rem;
    align-items: center;
}

.bh-delivery-pill--success {
    background: #f0fdf4;
    color: #166534;
}

.bh-delivery-pill__label {
    color: #64748b;
}

.bh-delivery-pill--success .bh-delivery-pill__label {
    color: #15803d;
}

.bh-delivery-pill__val {
    font-weight: 700;
}

.bh-delivery-shell__actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.bh-delivery-shell__user-email {
    font-size: 0.875rem;
    color: #64748b;
}

.bh-delivery-shell__logout-btn {
    background: #fee2e2;
    color: #dc2626;
    border: none;
    padding: 0.375rem 0.875rem;
    font-size: 0.8125rem;
    font-weight: 600;
    border-radius: 0.375rem;
    cursor: pointer;
    transition: background 0.15s ease;
}

.bh-delivery-shell__logout-btn:hover {
    background: #fecaca;
}

.bh-delivery-shell__nav {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
}

.bh-delivery-shell__nav-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1.5rem;
    display: flex;
    gap: 0.5rem;
    overflow-x: auto;
}

.bh-delivery-shell__nav-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.875rem 1rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #64748b;
    text-decoration: none;
    border-bottom: 2px solid transparent;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.bh-delivery-shell__nav-link:hover {
    color: #0f172a;
    border-color: #cbd5e1;
}

.bh-delivery-shell__nav-link.is-active {
    color: #2563eb;
    border-color: #2563eb;
    font-weight: 600;
}

.bh-delivery-shell__counter {
    background: #ef4444;
    color: #ffffff;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.125rem 0.375rem;
    border-radius: 9999px;
    min-width: 1.25rem;
    text-align: center;
}

.bh-delivery-shell__content {
    flex: 1;
    max-width: 1200px;
    width: 100%;
    margin: 0 auto;
    padding: 1.5rem;
    box-sizing: border-box;
}

@media (max-width: 768px) {
    .bh-delivery-shell__quick-stats {
        display: none;
    }
}
</style>

