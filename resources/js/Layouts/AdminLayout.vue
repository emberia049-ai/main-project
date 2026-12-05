<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const page = usePage()
const menuSearch = ref('')
const mobileMenuOpen = ref(false)
const logoFailed = ref(false)
const admin = computed(() => page.props.adminContext || {})
const navSections = computed(() => page.props.adminNav || [])
const labels = computed(() => page.props.labels || {})
const routes = computed(() => page.props.adminRoutes || {})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

const filteredNav = computed(() => {
    const query = menuSearch.value.trim().toLowerCase()
    if (!query) {
        return navSections.value
    }
    return navSections.value
        .map((section) => ({
            ...section,
            items: section.items.filter((item) => item.label?.toLowerCase().includes(query)),
        }))
        .filter((section) => section.items.length > 0)
})

function isCurrent(href) {
    if (!href) {
        return false
    }
    return page.url.split('?')[0] === new URL(href, window.location.origin).pathname
}
</script>

<template>
    <Head :title="page.props.pageTitle || 'Admin'" />
    <div class="bh-admin-workspace">
        <a class="bh-admin-skip" href="#admin-main">{{ labels.skipToContent || 'Skip to main content' }}</a>
        <header class="bh-admin-topbar">
            <div class="bh-admin-topbar__left">
                <button class="bh-admin-topbar__menu" type="button" aria-controls="admin-sidebar" :aria-expanded="mobileMenuOpen" :aria-label="mobileMenuOpen ? 'Close menu' : 'Open menu'" @click="mobileMenuOpen = !mobileMenuOpen">
                    <span aria-hidden="true">☰</span>
                </button>
                <span class="bh-admin-topbar__site">{{ admin.siteName || 'Admin' }}</span>
                <a class="bh-admin-topbar__pill" :href="routes.storefront">{{ labels.viewStorefront || 'View storefront' }}</a>
            </div>
            <div class="bh-admin-topbar__account">
                <span class="bh-admin-topbar__user">{{ admin.name }}</span>
                <span class="bh-admin-topbar__email">{{ admin.email }}</span>
                <form :action="routes.logout" method="POST">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button type="submit" class="bh-admin-topbar__logout">{{ labels.logout || 'Log out' }}</button>
                </form>
            </div>
        </header>
        <button v-if="mobileMenuOpen" class="bh-admin-sidebar__backdrop" type="button" aria-label="Close menu" @click="mobileMenuOpen = false"></button>
        <div class="bh-admin-workspace__body">
            <aside id="admin-sidebar" class="bh-admin-sidebar aiz-sidebar" :class="{ 'bh-admin-sidebar--open': mobileMenuOpen }">
                <div class="aiz-side-nav-logo-wrap">
                    <a href="/admin">
                        <img v-if="admin.logoUrl && !logoFailed" class="bh-admin-sidebar__logo" :src="admin.logoUrl" :alt="admin.siteName || 'Logo'" @error="logoFailed = true">
                        <span v-else class="bh-admin-sidebar__brand">{{ admin.siteName || 'Admin' }}</span>
                    </a>
                </div>
                <div class="bh-sidenav-search-wrap">
                    <label class="bh-visually-hidden" for="admin-menu-search">{{ labels.menuSearch }}</label>
                    <input
                        id="admin-menu-search"
                        v-model="menuSearch"
                        class="bh-sidenav-search-input"
                        type="search"
                        :placeholder="labels.menuSearch || 'Search menu'"
                    >
                    <span class="bh-sidenav-kbd">/</span>
                </div>
                <nav class="bh-admin-sidebar__nav" role="navigation" :aria-label="labels.adminNavigation || 'Admin navigation'">
                    <section v-for="section in filteredNav" :key="section.title" class="bh-admin-sidebar__section">
                        <h2 class="bh-nav-section-title">{{ section.title }}</h2>
                        <ul class="bh-admin-sidebar__list">
                            <li v-for="item in section.items" :key="item.href + item.label">
                                <a
                                    class="aiz-side-nav-link"
                                    :class="{ 'mm-active': isCurrent(item.href) }"
                                    :href="item.href"
                                    :aria-current="isCurrent(item.href) ? 'page' : undefined"
                                    @click="mobileMenuOpen = false"
                                >{{ item.label }}</a>
                            </li>
                        </ul>
                    </section>
                    <p v-if="!filteredNav.length" class="bh-admin-sidebar__empty">No menu match.</p>
                </nav>
            </aside>
            <div class="bh-admin-main aiz-main-content" id="admin-main" tabindex="-1">
                <slot />
            </div>
        </div>
    </div>
</template>

<style scoped>
.bh-admin-workspace {
    --bh-admin-navy: #081b33;
    --bh-admin-navy-dark: #051224;
    --bh-admin-berry: #b81768;
    --bh-admin-slate-50: #f8fafc;
    --bh-admin-slate-200: #e2e8f0;
    min-height: 100vh;
    background: var(--bh-admin-slate-50);
    color: #1e293b;
    font-family: 'Public Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}
.bh-admin-skip {
    position: absolute;
    left: -9999px;
    top: 0;
    z-index: 999;
    padding: 0.5rem 1rem;
    background: #fff;
}
.bh-admin-skip:focus {
    left: 0.5rem;
    top: 0.5rem;
}
.bh-admin-topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    height: 64px;
    padding: 0 1.25rem;
    background: #fff;
    border-bottom: 1px solid var(--bh-admin-slate-200);
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.04);
}
.bh-admin-topbar__left { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.bh-admin-topbar__menu { display: none; align-items: center; justify-content: center; width: 36px; height: 36px; border: 1px solid var(--bh-admin-slate-200); border-radius: 8px; background: #fff; color: var(--bh-admin-navy); cursor: pointer; font-size: 18px; }
.bh-admin-topbar__site { font-weight: 700; font-size: 0.95rem; color: var(--bh-admin-navy); }
.bh-admin-topbar__pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--bh-admin-slate-200);
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    color: #475569;
    background: var(--bh-admin-slate-50);
}
.bh-admin-topbar__pill:hover { color: var(--bh-admin-navy); border-color: #cbd5e1; }
.bh-admin-topbar__account { display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; font-size: 0.85rem; }
.bh-admin-topbar__user { font-weight: 600; }
.bh-admin-topbar__email { color: #64748b; }
.bh-admin-topbar__logout {
    border: 1px solid var(--bh-admin-slate-200);
    background: #fff;
    border-radius: 8px;
    padding: 6px 12px;
    font-weight: 600;
    cursor: pointer;
    font-size: 12px;
}
.bh-admin-topbar__logout:hover { border-color: var(--bh-admin-berry); color: var(--bh-admin-berry); }
.bh-admin-workspace__body {
    display: grid;
    grid-template-columns: minmax(220px, 260px) minmax(0, 1fr);
    min-height: calc(100vh - 64px);
}
.bh-admin-sidebar {
    background: var(--bh-admin-navy);
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    color: #e2e8f0;
    overflow-y: auto;
}
.aiz-side-nav-logo-wrap {
    height: 64px;
    display: flex;
    align-items: center;
    padding: 0 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: var(--bh-admin-navy-dark);
}
.bh-admin-sidebar__logo { max-width: 140px; max-height: 40px; object-fit: contain; }
.bh-admin-sidebar__brand { color: #fff; font-size: 1rem; font-weight: 700; }
.bh-admin-sidebar__backdrop { display: none; }
.bh-sidenav-search-wrap { position: relative; padding: 12px 16px 8px; }
.bh-sidenav-search-input {
    width: 100%;
    height: 36px;
    padding: 6px 36px 6px 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #fff;
    font-size: 12.5px;
}
.bh-sidenav-search-input::placeholder { color: rgba(255, 255, 255, 0.45); }
.bh-sidenav-search-input:focus {
    outline: none;
    border-color: var(--bh-admin-berry);
    box-shadow: 0 0 0 3px rgba(184, 23, 104, 0.16);
}
.bh-sidenav-kbd {
    position: absolute;
    right: 26px;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.6);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-family: monospace;
    pointer-events: none;
}
.bh-admin-sidebar__nav { padding-bottom: 1rem; }
.bh-nav-section-title {
    padding: 18px 20px 6px;
    margin: 0;
    font-size: 10.5px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: rgba(255, 255, 255, 0.4);
}
.bh-admin-sidebar__list { list-style: none; margin: 0; padding: 0; }
.aiz-side-nav-link {
    display: block;
    color: #94a3b8;
    padding: 9px 20px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    border-left: 3.5px solid transparent;
    transition: all 0.15s ease;
}
.aiz-side-nav-link:hover {
    background: rgba(255, 255, 255, 0.04);
    color: #fff;
}
.aiz-side-nav-link.mm-active {
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
    border-left-color: var(--bh-admin-berry);
    font-weight: 600;
}
.bh-admin-sidebar__empty { padding: 0.75rem 1rem; color: rgba(255, 255, 255, 0.5); font-size: 0.85rem; }
.bh-admin-main {
    min-width: 0;
    background: var(--bh-admin-slate-50);
}
.bh-visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
@media (max-width: 900px) {
    .bh-admin-workspace__body { grid-template-columns: 1fr; }
    .bh-admin-topbar { flex-wrap: nowrap; }
    .bh-admin-topbar__left { flex-wrap: nowrap; min-width: 0; }
    .bh-admin-topbar__menu { display: inline-flex; flex: 0 0 auto; }
    .bh-admin-topbar__email { display: none; }
    .bh-admin-sidebar { position: fixed; top: 64px; bottom: 0; left: 0; z-index: 31; width: min(300px, 86vw); max-height: none; transform: translateX(-100%); transition: transform .2s ease; box-shadow: 8px 0 24px rgba(8, 27, 51, .15); }
    .bh-admin-sidebar--open { transform: translateX(0); }
    .bh-admin-sidebar__backdrop { display: block; position: fixed; inset: 64px 0 0; z-index: 30; border: 0; background: rgba(8, 27, 51, .48); cursor: pointer; }
}
@media (max-width: 480px) {
    .bh-admin-topbar__account { margin-left: auto; }
    .bh-admin-topbar__user { display: none; }
    .bh-admin-topbar__pill { padding: 6px 8px; }
    .bh-admin-topbar__logout { padding: 6px 8px; }
}
</style>
