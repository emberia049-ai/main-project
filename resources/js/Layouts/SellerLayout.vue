<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import NotificationDrawer from '../Components/NotificationDrawer.vue'

const page = usePage()
const menuSearch = ref('')
const seller = computed(() => page.props.sellerContext || {})
const routes = computed(() => ({ ...(page.props.sellerNav || {}), ...(page.props.routes || {}) }))
const labels = computed(() => page.props.labels || {})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const navItems = computed(() => [
    { label: labels.value.dashboard, href: routes.value.dashboard },
    ...(seller.value.businessDirectoryEnabled ? [{ label: labels.value.businessDirectory, href: routes.value.index }] : []),
    ...(seller.value.type !== 'brand_partner' ? [{ label: labels.value.marketplace, href: routes.value.marketplace, disabled: !seller.value.verified }] : []),
    ...(seller.value.type !== 'store_partner' ? [{ label: labels.value.products, href: routes.value.products, disabled: !seller.value.verified }] : []),
    ...(seller.value.type !== 'brand_partner' ? [{ label: labels.value.imports, href: routes.value.imports, disabled: !seller.value.verified }] : []),
    { label: labels.value.orders, href: routes.value.orders },
    { label: labels.value.kycDocuments || 'KYC documents', href: routes.value.kyc },
    { label: labels.value.payouts || 'Payouts', href: routes.value.payouts },
    { label: labels.value.shopSettings, href: routes.value.shop },
].filter((item) => item.href))
const visibleNavItems = computed(() => navItems.value.filter((item) => item.label?.toLocaleLowerCase().includes(menuSearch.value.toLocaleLowerCase())))

function isCurrent(href) {
    return page.url.split('?')[0] === new URL(href, window.location.origin).pathname
}
</script>

<template>
    <Head :title="page.props.pageTitle || labels.businessDirectory" />
    <div class="bh-seller-workspace">
        <a class="bh-visually-hidden" href="#seller-main">{{ labels.skipToContent }}</a>
        <header class="bh-seller-workspace__header">
            <a class="bh-seller-workspace__brand" :href="routes.dashboard">
                <img :src="seller.logoUrl" :alt="''"><span><strong>{{ seller.name }}</strong><small>{{ seller.type?.replaceAll('_', ' ') }}</small><small v-if="seller.profileState">{{ seller.profileState }}</small></span>
            </a>
            <form class="bh-seller-workspace__menu-search" role="search" @submit.prevent>
                <label class="bh-visually-hidden" for="seller-menu-search">{{ labels.menuSearch }}</label>
                <input id="seller-menu-search" v-model="menuSearch" type="search" :placeholder="labels.menuSearch">
            </form>
            <div class="bh-seller-workspace__account"><NotificationDrawer endpoint="/seller/notifications/drawer" mark-read-endpoint="/seller/notifications/mark-all-read" all-notifications-url="/seller/all-notification" /><span>{{ seller.email }}</span><form :action="routes.logout" method="POST"><input type="hidden" name="_token" :value="csrfToken"><button type="submit">{{ labels.logout }}</button></form></div>
        </header>
        <div class="bh-seller-workspace__body">
            <nav class="bh-seller-workspace__nav" :aria-label="labels.sellerNavigation">
                <a v-for="item in visibleNavItems" :key="item.label" :href="item.disabled ? undefined : item.href" :aria-disabled="item.disabled ? 'true' : undefined" :title="item.disabled ? labels.verificationRequired : undefined" :aria-current="!item.disabled && isCurrent(item.href) ? 'page' : undefined">{{ item.label }}<span v-if="item.disabled" aria-hidden="true"> !</span></a>
            </nav>
            <main id="seller-main" class="bh-seller-workspace__main" tabindex="-1">
                <p v-if="seller.profileRejectionReason" role="status">{{ seller.profileRejectionReason }}</p>
                <slot />
            </main>
        </div>
    </div>
</template>
