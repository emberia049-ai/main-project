<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import SearchSuggestions from '../components/catalog/SearchSuggestions.vue'
import NotificationDrawer from '../components/NotificationDrawer.vue'
import StorefrontFooter from '../components/StorefrontFooter.vue'

const page = usePage()
const app = computed(() => page.props.app || {})
const appName = computed(() => page.props.app?.name || 'Bighouz')
const logoUrl = computed(() => page.props.app?.logo)
const labels = computed(() => page.props.labels || {})
const routes = computed(() => page.props.routes || {})
const user = computed(() => page.props.auth?.user || null)
const currentPath = computed(() => page.url.split('?')[0])
const searchKeyword = ref(new URLSearchParams(page.url.split('?')[1] || '').get('keyword') || '')
const isSearchFocused = ref(false)
const categoryDialog = ref(null)
const accountDetails = ref(null)
const isScrolled = ref(false)
const cartCount = ref(Number(page.props.cartCount || 0))
const cartBump = ref(false)
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const searchSuggestions = ref({ keywords: [], categories: [], products: [], shops: [] })
const searchSuggestionsOpen = ref(false)
const searchSuggestionsLoading = ref(false)
const searchSuggestionsFailed = ref(false)
let searchTimer = null
let searchController = null

// Logical department order matching reference template
const preferredCategoryOrder = [
    'inverter',
    'batter',
    'solar panel',
    'pv structure',
    'wire',
    'cable',
    'electrical',
    'vfd',
    'led',
    'tool',
    'hardware',
]

function formatCategoryName(name) {
    if (!name) return ''
    const lower = name.toLowerCase().trim()
    if (lower.includes('wire') || lower.includes('cable')) return 'Wires & Cables'
    if (lower.includes('tool') || lower.includes('hardware')) return 'Tools & Hardware'
    if (lower.includes('vfd')) return 'VFDs'
    if (lower.includes('inverter')) return 'Inverters'
    if (lower.includes('batter')) return 'Batteries'
    if (lower.includes('solar panel')) return 'Solar Panels'
    if (lower.includes('pv structure')) return 'PV Structure'
    if (lower.includes('electrical')) return 'Electrical Accessories'
    if (lower.includes('led')) return 'LED Lights'
    return name
}

const orderedCategories = computed(() => {
    const list = [...(page.props.navigationCategories || [])]
    return list.sort((a, b) => {
        const nameA = (a.name || '').toLowerCase()
        const nameB = (b.name || '').toLowerCase()
        const indexA = preferredCategoryOrder.findIndex(k => nameA.includes(k))
        const indexB = preferredCategoryOrder.findIndex(k => nameB.includes(k))
        if (indexA !== -1 && indexB !== -1) return indexA - indexB
        if (indexA !== -1) return -1
        if (indexB !== -1) return 1
        return 0
    }).map(cat => ({
        ...cat,
        displayName: formatCategoryName(cat.name)
    }))
})

// Top high-volume core solar departments (anchored in sticky mode)
const coreCategories = computed(() => {
    return orderedCategories.value.slice(0, 5)
})

// Secondary equipment departments (smartly folded into More menu in sticky mode)
const secondaryCategories = computed(() => {
    return orderedCategories.value.slice(5)
})

const moreMenuOpen = ref(false)
const moreMenuRef = ref(null)

function toggleMoreMenu() {
    moreMenuOpen.value = !moreMenuOpen.value
}

function closeMoreMenu() {
    moreMenuOpen.value = false
}

function closeMoreOnOutside(event) {
    if (moreMenuRef.value && !moreMenuRef.value.contains(event.target)) {
        moreMenuOpen.value = false
    }
}

function updateCartCount(event) {
    const newCount = Number(event.detail || 0)
    if (newCount !== cartCount.value) {
        cartCount.value = newCount
        triggerCartBump()
    }
}

function triggerCartBump() {
    cartBump.value = true
    setTimeout(() => {
        cartBump.value = false
    }, 400)
}

function handleScroll() {
    isScrolled.value = window.scrollY > 110
}

function scrollToSearch() {
    window.scrollTo({ top: 0, behavior: 'smooth' })
    setTimeout(() => {
        const input = document.getElementById('bh-header-search')
        input?.focus()
    }, 320)
}

function clearSearch() {
    searchKeyword.value = ''
    closeSearchSuggestions()
}

function onSearchFocus() {
    isSearchFocused.value = true
    if (searchKeyword.value.trim()) {
        searchSuggestionsOpen.value = true
    }
}

function onSearchBlur() {
    setTimeout(() => {
        isSearchFocused.value = false
    }, 220)
}

function closeAccountOnOutside(event) {
    if (accountDetails.value && accountDetails.value.hasAttribute('open') && !accountDetails.value.contains(event.target)) {
        accountDetails.value.removeAttribute('open')
    }
}

// Mobile category strip horizontal drag & wheel scrolling
const mobileCategoryStripRef = ref(null)
const isStripDragging = ref(false)
let stripStartX = 0
let stripScrollLeft = 0
let stripDragDistance = 0

function handleStripWheel(e) {
    if (!mobileCategoryStripRef.value) return
    const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY
    if (delta !== 0) {
        const el = mobileCategoryStripRef.value
        const maxScroll = el.scrollWidth - el.clientWidth
        if (maxScroll > 0) {
            const atStart = el.scrollLeft <= 0 && delta < 0
            const atEnd = el.scrollLeft >= maxScroll - 1 && delta > 0
            if (!atStart && !atEnd) {
                e.preventDefault()
                el.scrollLeft += delta
            }
        }
    }
}

function handleStripMouseDown(e) {
    if (e.button !== 0 || !mobileCategoryStripRef.value) return
    isStripDragging.value = true
    stripStartX = e.pageX - mobileCategoryStripRef.value.offsetLeft
    stripScrollLeft = mobileCategoryStripRef.value.scrollLeft
    stripDragDistance = 0
    window.addEventListener('mousemove', handleStripMouseMove)
    window.addEventListener('mouseup', handleStripMouseUp)
}

function handleStripMouseMove(e) {
    if (!isStripDragging.value || !mobileCategoryStripRef.value) return
    const x = e.pageX - mobileCategoryStripRef.value.offsetLeft
    const walk = x - stripStartX
    stripDragDistance += Math.abs(walk)
    mobileCategoryStripRef.value.scrollLeft = stripScrollLeft - walk
}

function handleStripMouseUp() {
    if (!isStripDragging.value) return
    isStripDragging.value = false
    window.removeEventListener('mousemove', handleStripMouseMove)
    window.removeEventListener('mouseup', handleStripMouseUp)
    setTimeout(() => {
        stripDragDistance = 0
    }, 50)
}

function handleStripClickCapture(e) {
    if (stripDragDistance > 6) {
        e.preventDefault()
        e.stopPropagation()
    }
}

onMounted(() => {
    window.addEventListener('bighouz:cart-count', updateCartCount)
    document.addEventListener('pointerdown', closeSearchOnOutside)
    document.addEventListener('pointerdown', closeAccountOnOutside)
    document.addEventListener('pointerdown', closeMoreOnOutside)
    window.addEventListener('scroll', handleScroll, { passive: true })
    window.addEventListener('resize', checkMobile, { passive: true })
    if (mobileCategoryStripRef.value) {
        mobileCategoryStripRef.value.addEventListener('wheel', handleStripWheel, { passive: false })
    }
    handleScroll()
    checkMobile()
})

onBeforeUnmount(() => {
    window.removeEventListener('bighouz:cart-count', updateCartCount)
    document.removeEventListener('pointerdown', closeSearchOnOutside)
    document.removeEventListener('pointerdown', closeAccountOnOutside)
    document.removeEventListener('pointerdown', closeMoreOnOutside)
    window.removeEventListener('scroll', handleScroll)
    window.removeEventListener('resize', checkMobile)
    if (mobileCategoryStripRef.value) {
        mobileCategoryStripRef.value.removeEventListener('wheel', handleStripWheel)
    }
    window.removeEventListener('mousemove', handleStripMouseMove)
    window.removeEventListener('mouseup', handleStripMouseUp)
    closeSearchSuggestions()
})

watch(() => page.props.cartCount, (count) => {
    const newCount = Number(count || 0)
    if (newCount !== cartCount.value) {
        cartCount.value = newCount
        triggerCartBump()
    }
})

watch(() => page.url, (url) => {
    searchKeyword.value = new URLSearchParams(url.split('?')[1] || '').get('keyword') || ''
    closeSearchSuggestions()
})

function closeSearchSuggestions() {
    searchSuggestionsOpen.value = false
    clearTimeout(searchTimer)
    searchController?.abort()
    searchController = null
    searchSuggestionsLoading.value = false
}

function handleSearchInput(event) {
    searchKeyword.value = event.target.value
    clearTimeout(searchTimer)
    searchController?.abort()
    searchSuggestionsFailed.value = false
    const query = searchKeyword.value.trim()
    if (!query) {
        searchSuggestions.value = { keywords: [], categories: [], products: [], shops: [] }
        closeSearchSuggestions()
        return
    }

    searchSuggestionsOpen.value = true
    searchSuggestionsLoading.value = true
    searchTimer = window.setTimeout(async () => {
        const controller = new AbortController()
        searchController = controller
        const body = new URLSearchParams({ _token: csrfToken, search: query, category_id: '' })
        try {
            const response = await fetch(routes.value.searchSuggestions, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                body,
                signal: controller.signal,
            })
            if (!response.ok) throw new Error('Search suggestions request failed')
            searchSuggestions.value = await response.json()
            searchSuggestionsFailed.value = false
        } catch (error) {
            if (error.name !== 'AbortError') searchSuggestionsFailed.value = true
        } finally {
            if (searchController === controller) {
                searchSuggestionsLoading.value = false
                searchController = null
            }
        }
    }, 180)
}

function closeSearchOnOutside(event) {
    if (!event.target.closest('.bh-header-search, .bh-storefront-shell__search, .bh-storefront-shell__mobile-search')) {
        closeSearchSuggestions()
    }
}

const isMobile = ref(false)
const expandedCategories = ref(new Set())
const activeDrawerTab = ref('categories')

function checkMobile() {
    isMobile.value = typeof window !== 'undefined' && window.innerWidth < 992
}

function isCategoryExpanded(id) {
    return !isMobile.value || expandedCategories.value.has(id)
}

function toggleDrawerCategory(id) {
    if (expandedCategories.value.has(id)) {
        expandedCategories.value.delete(id)
    } else {
        expandedCategories.value.add(id)
    }
}

function openCategoryDialog() {
    activeDrawerTab.value = 'categories'
    categoryDialog.value?.showModal?.()
}

function closeCategoryDialog() {
    categoryDialog.value?.close?.()
}

function closeDialogOnBackdrop(event) {
    if (event.target === categoryDialog.value) closeCategoryDialog()
}
</script>

<template>
    <div class="bh-storefront-shell">
        <a class="bh-storefront-shell__skip" href="#main-content">{{ labels.skipToContent || 'Skip to main content' }}</a>

        <!-- Focus Dimming Backdrop Overlay -->
        <transition name="fade">
            <div
                v-if="isSearchFocused"
                class="bh-search-backdrop"
                aria-hidden="true"
                @click="isSearchFocused = false; closeSearchSuggestions()"
            ></div>
        </transition>

        <!-- ========================================================================= -->
        <!-- TIER 1: Precision Utility Top Bar                                         -->
        <!-- ========================================================================= -->
        <div class="bh-utility-bar nsd-topbar bh-storefront-shell__utility">
            <div class="bh-header-shell bh-utility-bar__inner bh-storefront-shell__utility-inner">
                <!-- Location indicator with dropdown chevron -->
                <a class="bh-utility-bar__location" :href="routes.search || '/shop'">
                    <i class="fa-solid fa-location-dot bh-util-loc-pin" aria-hidden="true"></i>
                    <span>{{ labels.deliveryLocation || 'Deliver to Pakistan' }}</span>
                    <i class="fa-solid fa-chevron-down bh-util-chevron" aria-hidden="true"></i>
                </a>

                <!-- Clean Reference Utility Links -->
                <nav class="nsd-topbar-util bh-utility-bar__links" :aria-label="labels.utilityNavigation || 'Utility navigation'">
                    <a href="tel:+923333120595" class="bh-utility-bar__link">
                        <span>Help Center</span>
                    </a>

                    <a :href="routes.sellerJoin" class="bh-utility-bar__link">
                        <span>For Business</span>
                    </a>

                    <a :href="routes.sellerJoin" class="bh-utility-bar__link">
                        <span>Partner Program</span>
                    </a>

                    <a :href="routes.trackOrder" class="bh-utility-bar__link">
                        <span>Investor Opportunities</span>
                    </a>

                    <!-- Hairline Divider -->
                    <span class="bh-utility-divider" aria-hidden="true">|</span>

                    <!-- Currency Selector -->
                    <div class="bh-utility-dropdown">
                        <span>PKR</span>
                        <i class="fa-solid fa-chevron-down bh-util-chevron" aria-hidden="true"></i>
                    </div>

                    <!-- Language Selector -->
                    <div class="bh-utility-dropdown">
                        <span>EN</span>
                        <i class="fa-solid fa-chevron-down bh-util-chevron" aria-hidden="true"></i>
                    </div>
                </nav>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TIER 2: Brand Header Bar                                                  -->
        <!-- ========================================================================= -->
        <header class="bh-site-header bh-storefront-shell__header">
            <div class="bh-header-shell bh-site-header__inner">
                <!-- Desktop Main Header Row -->
                <div class="bh-site-header__main">
                    <!-- Brand Identity -->
                    <div class="bh-site-header__brand">
                        <a class="bh-site-header__logo" :href="routes.home || '/'" :aria-label="appName">
                            <span class="bh-brand-mark">
                                <span class="bh-brand-amp">&amp;</span>
                                <span class="bh-brand-text">
                                    <strong>BIGHOUZ</strong>
                                    <small>PRECISION INDUSTRIAL</small>
                                </span>
                            </span>
                        </a>
                    </div>

                    <!-- Interactive Live Search Bar (Rounded Pill with Floating Berry Action Button) -->
                    <div class="bh-site-header__search">
                        <form
                            class="bh-header-search"
                            :class="{ 'bh-header-search--focused': isSearchFocused }"
                            :action="routes.search || '/shop'"
                            method="GET"
                            role="search"
                            @submit="closeSearchSuggestions"
                        >
                            <label class="bh-visually-hidden" for="bh-header-search">{{ labels.search || 'Search products' }}</label>
                            
                            <span class="bh-header-search__lead" aria-hidden="true">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>

                            <input
                                id="bh-header-search"
                                class="bh-header-search__input"
                                type="search"
                                name="keyword"
                                :value="searchKeyword"
                                placeholder="Search products, brands, models or SKUs... e.g. Growatt 6kW, solar panel, lithium battery"
                                autocomplete="off"
                                aria-controls="bh-header-search-suggestions"
                                :aria-expanded="searchSuggestionsOpen"
                                @input="handleSearchInput"
                                @focus="onSearchFocus"
                                @blur="onSearchBlur"
                                @keydown.esc.prevent="closeSearchSuggestions"
                            >

                            <!-- Instant Clear Button -->
                            <button
                                v-if="searchKeyword"
                                type="button"
                                class="bh-header-search__clear"
                                :aria-label="labels.clear || 'Clear search'"
                                @click="clearSearch"
                            >
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>

                            <!-- Floating Berry Capsule Submit Button -->
                            <button type="submit" class="bh-header-search__submit" :aria-label="labels.searchButton || 'Search'">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            </button>
                        </form>

                        <!-- Live Autocomplete Panel (Positioned Absolute relative to search wrapper) -->
                        <SearchSuggestions
                            id="bh-header-search-suggestions"
                            :open="searchSuggestionsOpen"
                            :loading="searchSuggestionsLoading"
                            :failed="searchSuggestionsFailed"
                            :results="searchSuggestions"
                            :labels="labels"
                            @navigate="closeSearchSuggestions"
                        />
                    </div>

                    <!-- Header Tools (Account, Wishlist, Cart matching reference design) -->
                    <div class="bh-site-header__tools">
                        <div class="bh-site-header__tools-inner">
                            <!-- Account Dropdown -->
                            <details ref="accountDetails" class="bh-header-account">
                                <summary class="bh-header-tool bh-header-tool--account">
                                    <i class="fa-regular fa-user bh-tool-ico" aria-hidden="true"></i>
                                    <span class="bh-tool-lbl">{{ user ? user.name.split(' ')[0] : (labels.account || 'Account') }}</span>
                                    <i class="fa-solid fa-chevron-down bh-chevron" aria-hidden="true"></i>
                                </summary>
                                <div class="bh-header-account-menu">
                                    <template v-if="user">
                                        <div class="bh-account-user-info">
                                            <strong>{{ user.name }}</strong>
                                            <small v-if="user.email">{{ user.email }}</small>
                                        </div>
                                        <div class="bh-account-menu-divider"></div>
                                        <a :href="user.accountUrl" class="bh-account-menu-item">
                                            <i class="fa-regular fa-id-badge"></i>
                                            <span>{{ labels.myAccount || 'My Account' }}</span>
                                        </a>
                                        <a :href="routes.orders" class="bh-account-menu-item">
                                            <i class="fa-solid fa-box-open"></i>
                                            <span>{{ labels.orders || 'Orders' }}</span>
                                        </a>
                                        <div class="bh-account-menu-divider"></div>
                                        <form method="post" :action="routes.logout" class="bh-account-logout-form">
                                            <input type="hidden" name="_token" :value="csrfToken">
                                            <button type="submit" class="bh-account-menu-item bh-logout-btn">
                                                <i class="fa-solid fa-right-from-bracket"></i>
                                                <span>{{ labels.logout || 'Log Out' }}</span>
                                            </button>
                                        </form>
                                    </template>
                                    <template v-else>
                                        <a :href="routes.login" class="bh-account-menu-item">
                                            <i class="fa-solid fa-arrow-right-to-bracket"></i>
                                            <span>{{ labels.login || 'Login' }}</span>
                                        </a>
                                        <a :href="routes.register" class="bh-account-menu-item">
                                            <i class="fa-solid fa-user-plus"></i>
                                            <span>{{ labels.register || 'Register' }}</span>
                                        </a>
                                    </template>
                                </div>
                            </details>

                            <!-- Wishlist Tool -->
                            <a class="bh-header-tool" :href="routes.wishlist" :aria-label="labels.wishlist || 'Wishlist'">
                                <i class="fa-regular fa-heart bh-tool-ico" aria-hidden="true"></i>
                                <span class="bh-tool-lbl">{{ labels.wishlist || 'Wishlist' }}</span>
                            </a>

                            <!-- Cart Tool with Badge -->
                            <a
                                v-if="$page.props.showCart !== false"
                                class="bh-header-tool bh-header-action"
                                :class="{ 'bh-cart-pop': cartBump }"
                                :href="routes.cart"
                                :aria-label="labels.cart || 'Cart'"
                            >
                                <span class="bh-cart-ico-wrap">
                                    <i class="fa-solid fa-cart-shopping bh-tool-ico" aria-hidden="true"></i>
                                    <b v-if="cartCount" class="bh-cart-badge">{{ cartCount }}</b>
                                    <b v-else class="bh-cart-badge">0</b>
                                </span>
                                <span class="bh-tool-lbl">{{ labels.cart || 'Cart' }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- ========================================================================= -->
        <!-- TIER 3: Modern Sticky Primary Navbar (Desktop >= 992px)                   -->
        <!-- ========================================================================= -->
        <nav
            class="bh-primary-nav bh-storefront-shell__primary"
            :class="{ 'bh-primary-nav--sticky': true, 'bh-primary-nav--scrolled': isScrolled }"
            aria-label="Primary navigation"
        >
            <div class="bh-header-shell bh-primary-nav__inner">
                <!-- Sticky Mini Brand (Reveals only on scroll) -->
                <transition name="mini-brand">
                    <div v-if="isScrolled" class="bh-sticky-brand">
                        <a :href="routes.home || '/'" class="bh-sticky-brand__link" :aria-label="appName">
                            <span class="bh-sticky-brand__amp">&amp;</span>
                            <span class="bh-sticky-brand__name">BIGHOUZ</span>
                        </a>
                    </div>
                </transition>

                <!-- High-Gloss Berry "All Categories" Button with Specular Shine -->
                <button
                    type="button"
                    class="bh-nav-categories"
                    :aria-label="labels.allCategories || 'Open all categories'"
                    @click="openCategoryDialog"
                >
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    <span>{{ labels.allCategories || 'All Categories' }}</span>
                    <i class="fa-solid fa-chevron-down bh-nav-cat-chevron" aria-hidden="true"></i>
                </button>

                <!-- Department Navigation Links with Smooth Overflow -->
                <div class="bh-primary-nav__track">
                    <ul class="bh-primary-nav__list">
                        <!-- Sticky Mode: Show 5 Core Categories + Sleek More Dropdown -->
                        <template v-if="isScrolled">
                            <li v-for="category in coreCategories" :key="category.id">
                                <a
                                    :href="category.href"
                                    class="bh-nav-link"
                                    :class="{ 'bh-nav-link--active': currentPath === category.href }"
                                >
                                    <span>{{ category.displayName || category.name }}</span>
                                </a>
                            </li>

                            <!-- Sleek "More" Dropdown in Sticky Mode -->
                            <li ref="moreMenuRef" class="bh-nav-more-item-wrapper">
                                <button
                                    type="button"
                                    class="bh-nav-link bh-nav-more-btn"
                                    :class="{ 'bh-nav-link--active': moreMenuOpen }"
                                    :aria-expanded="moreMenuOpen"
                                    aria-haspopup="true"
                                    @click="toggleMoreMenu"
                                >
                                    <span>More</span>
                                    <i class="fa-solid fa-chevron-down bh-nav-more-chevron" :class="{ 'bh-chevron--open': moreMenuOpen }" aria-hidden="true"></i>
                                </button>
                                <transition name="fade">
                                    <div v-if="moreMenuOpen" class="bh-nav-more-menu" role="menu">
                                        <a
                                            v-for="category in secondaryCategories"
                                            :key="category.id"
                                            :href="category.href"
                                            class="bh-nav-more-link"
                                            :class="{ 'bh-nav-more-link--active': currentPath === category.href }"
                                            role="menuitem"
                                            @click="closeMoreMenu"
                                        >
                                            <span>{{ category.displayName || category.name }}</span>
                                        </a>
                                        <div class="bh-nav-more-divider"></div>
                                        <a
                                            :href="routes.brands"
                                            class="bh-nav-more-link bh-nav-more-link--brand"
                                            :class="{ 'bh-nav-more-link--active': currentPath === routes.brands }"
                                            role="menuitem"
                                            @click="closeMoreMenu"
                                        >
                                            <i class="fa-solid fa-award"></i>
                                            <span>{{ labels.brands || 'Brands' }}</span>
                                        </a>
                                    </div>
                                </transition>
                            </li>
                        </template>

                        <!-- Normal Mode: Render All Categories + Brands Showcase -->
                        <template v-else>
                            <li v-for="category in orderedCategories" :key="category.id">
                                <a
                                    :href="category.href"
                                    class="bh-nav-link"
                                    :class="{ 'bh-nav-link--active': currentPath === category.href }"
                                >
                                    <span>{{ category.displayName || category.name }}</span>
                                </a>
                            </li>

                            <!-- Brands Showcase Link -->
                            <li class="bh-primary-nav__utility">
                                <a
                                    :href="routes.brands"
                                    class="bh-nav-link bh-nav-link--brand"
                                    :class="{ 'bh-nav-link--active': currentPath === routes.brands }"
                                >
                                    <span>{{ labels.brands || 'Brands' }}</span>
                                </a>
                            </li>
                        </template>
                    </ul>
                </div>

                <!-- Dedicated Right Action Zone (Deals + Sticky Quick Actions) -->
                <div class="bh-primary-nav__actions">
                    <!-- Symmetrical Solid Berry Deals Button (Always anchored on right) -->
                    <a
                        :href="routes.deals"
                        class="bh-nav-link bh-nav-link--deals bh-primary-nav__deal"
                        :class="{ 'bh-nav-link--active': currentPath === (routes.deals || '/flash-deals') }"
                    >
                        <i class="fa-solid fa-bolt bh-nav-deal-bolt" aria-hidden="true"></i>
                        <span>{{ labels.deals || 'Deals' }}</span>
                    </a>

                    <!-- Sticky Quick Actions (Reveals alongside Deals on scroll, never overlapping) -->
                    <transition name="fade">
                        <div v-if="isScrolled" class="bh-sticky-actions">
                            <button
                                type="button"
                                class="bh-sticky-action-btn"
                                :aria-label="labels.search || 'Search'"
                                title="Quick Search"
                                @click="scrollToSearch"
                            >
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            </button>
                            <a
                                v-if="$page.props.showCart !== false"
                                :href="routes.cart"
                                class="bh-sticky-action-btn"
                                :aria-label="labels.cart || 'Cart'"
                                title="Cart"
                            >
                                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                                <b v-if="cartCount" class="bh-sticky-cart-badge">{{ cartCount }}</b>
                            </a>
                        </div>
                    </transition>
                </div>
            </div>
        </nav>

        <!-- ========================================================================= -->
        <!-- MOBILE STOREFRONT HEADER (< 992px)                                        -->
        <!-- ========================================================================= -->
        <header class="bh-mobile-header bh-storefront-shell__mobile">
            <!-- Mobile Top Bar (< 992px) -->
            <div class="bh-storefront-shell__mobile-top">
                <div class="bh-mobile-top-left">
                    <button
                        class="bh-storefront-shell__menu"
                        type="button"
                        :aria-label="labels.allCategories || 'Open all categories'"
                        @click="openCategoryDialog"
                    >
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <a class="bh-storefront-shell__brand" :href="routes.home || '/'" :aria-label="appName">
                        <span class="bh-brand-mark">
                            <span class="bh-brand-amp">&amp;</span>
                            <span class="bh-brand-text">
                                <strong>BIGHOUZ</strong>
                                <small>PRECISION INDUSTRIAL</small>
                            </span>
                        </span>
                    </a>
                </div>
                <div class="bh-mobile-top-tools">
                    <a :href="routes.wishlist" class="bh-mobile-top-icon" :aria-label="labels.wishlist || 'Wishlist'">
                        <i class="fa-regular fa-heart" aria-hidden="true"></i>
                    </a>
                    <a v-if="$page.props.showCart !== false" :href="routes.cart" class="bh-mobile-top-icon bh-mobile-cart-icon" :aria-label="labels.cart || 'Cart'">
                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                        <b v-if="cartCount" class="bh-mobile-cart-badge">{{ cartCount }}</b>
                        <b v-else class="bh-mobile-cart-badge">0</b>
                    </a>
                    <a class="bh-storefront-shell__mobile-account bh-mobile-top-icon" :href="user?.accountUrl || routes.login" :aria-label="labels.myAccount || 'My account'">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <!-- Mobile Dedicated Search Bar -->
            <div class="bh-storefront-shell__mobile-search-wrap">
                <form class="bh-storefront-shell__mobile-search" :action="routes.search || '/shop'" method="GET" role="search" @submit="closeSearchSuggestions">
                    <label class="bh-visually-hidden" for="bh-mobile-search">{{ labels.search || 'Search products' }}</label>
                    <span class="bh-mobile-search__icon" aria-hidden="true">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input
                        id="bh-mobile-search"
                        type="search"
                        name="keyword"
                        :value="searchKeyword"
                        placeholder="Search products, brands, models or SKUs..."
                        autocomplete="off"
                        aria-controls="bh-mobile-search-suggestions"
                        :aria-expanded="searchSuggestionsOpen"
                        @input="handleSearchInput"
                        @focus="onSearchFocus"
                        @keydown.esc.prevent="closeSearchSuggestions"
                    >
                    <button v-if="searchKeyword" type="button" class="bh-mobile-search__clear" @click="clearSearch">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <button type="submit" class="bh-mobile-search__submit" :aria-label="labels.searchButton || 'Search'">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
                <SearchSuggestions
                    id="bh-mobile-search-suggestions"
                    :open="searchSuggestionsOpen"
                    :loading="searchSuggestionsLoading"
                    :failed="searchSuggestionsFailed"
                    :results="searchSuggestions"
                    :labels="labels"
                    @navigate="closeSearchSuggestions"
                />
            </div>

            <!-- Mobile Horizontal Swipeable Category Chips Strip -->
            <div
                ref="mobileCategoryStripRef"
                class="bh-mobile-category-strip"
                :class="{ 'is-dragging': isStripDragging }"
                role="navigation"
                aria-label="Quick Departments"
                @mousedown="handleStripMouseDown"
                @click.capture="handleStripClickCapture"
            >
                <div class="bh-mobile-category-strip__inner">
                    <!-- Deals Flash Chip -->
                    <a :href="routes.deals" class="bh-mobile-chip bh-mobile-chip--deal">
                        <i class="fa-solid fa-bolt bh-deal-pulse-fast" aria-hidden="true"></i>
                        <span>{{ labels.deals || 'Deals' }}</span>
                    </a>
                    <!-- All Categories Chip -->
                    <button type="button" class="bh-mobile-chip bh-mobile-chip--all" @click="openCategoryDialog">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                        <span>{{ labels.allCategories || 'All Categories' }}</span>
                    </button>
                    <!-- Ordered Department Chips -->
                    <a
                        v-for="category in orderedCategories"
                        :key="'mob-chip-' + category.id"
                        :href="category.href"
                        class="bh-mobile-chip"
                        :class="{ 'bh-mobile-chip--active': currentPath === category.href }"
                    >
                        <span>{{ category.displayName || category.name }}</span>
                    </a>
                    <!-- Brands Chip -->
                    <a :href="routes.brands" class="bh-mobile-chip bh-mobile-chip--brands">
                        <span>{{ labels.brands || 'Brands' }}</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- ========================================================================= -->
        <!-- SLIDE-OUT CATEGORY & UTILITY DRAWER HUB (Independent Modal Dialog)        -->
        <!-- ========================================================================= -->
        <dialog
            ref="categoryDialog"
            class="bh-category-drawer bh-storefront-shell__category-dialog"
            aria-labelledby="bh-storefront-category-dialog-title"
            @click="closeDialogOnBackdrop"
        >
            <div class="bh-drawer-container">
                <!-- Drawer Header with User Card -->
                <div class="bh-drawer-head">
                    <div class="bh-drawer-head__user">
                        <span class="bh-drawer-avatar">
                            <img v-if="user?.avatarUrl" :src="user.avatarUrl" :alt="user.name">
                            <i v-else class="fa-regular fa-user"></i>
                        </span>
                        <div class="bh-drawer-user-info">
                            <strong>{{ user ? user.name : 'Welcome to Bighouz' }}</strong>
                            <span v-if="user" class="bh-drawer-email">{{ user.email }}</span>
                            <div v-else class="bh-drawer-guest-links">
                                <a :href="routes.login" @click="closeCategoryDialog">{{ labels.login || 'Login' }}</a>
                                <span>·</span>
                                <a :href="routes.register" @click="closeCategoryDialog">{{ labels.register || 'Register' }}</a>
                            </div>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="bh-drawer-close-btn"
                        :aria-label="labels.close || 'Close'"
                        @click="closeCategoryDialog"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Mobile Segmented Tabs (Departments vs Services & Help) -->
                <div class="bh-drawer-tabs" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        class="bh-drawer-tab"
                        :class="{ 'bh-drawer-tab--active': activeDrawerTab === 'categories' }"
                        :aria-selected="activeDrawerTab === 'categories'"
                        @click="activeDrawerTab = 'categories'"
                    >
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        <span>Departments</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        class="bh-drawer-tab"
                        :class="{ 'bh-drawer-tab--active': activeDrawerTab === 'services' }"
                        :aria-selected="activeDrawerTab === 'services'"
                        @click="activeDrawerTab = 'services'"
                    >
                        <i class="fa-solid fa-compass" aria-hidden="true"></i>
                        <span>Services &amp; Help</span>
                    </button>
                </div>

                <!-- Desktop Quick Hub Touch Rows (Visible when not on mobile) -->
                <div v-if="!isMobile" class="bh-drawer-quick-hub">
                    <a href="tel:+923333120595" class="bh-drawer-hub-row">
                        <span class="bh-hub-icon bh-hub-icon--phone"><i class="fa-solid fa-phone"></i></span>
                        <div class="bh-hub-info">
                            <small>{{ labels.helpline || 'Helpline' }}</small>
                            <strong>+92 333 3120595</strong>
                        </div>
                    </a>
                    <a :href="routes.trackOrder" class="bh-drawer-hub-row" @click="closeCategoryDialog">
                        <span class="bh-hub-icon"><i class="fa-solid fa-truck-fast"></i></span>
                        <div class="bh-hub-info">
                            <small>Track Status</small>
                            <strong>{{ labels.trackOrder || 'Track Order' }}</strong>
                        </div>
                    </a>
                    <a :href="routes.sellerJoin" class="bh-drawer-hub-row bh-drawer-hub-row--seller" @click="closeCategoryDialog">
                        <span class="bh-hub-icon bh-hub-icon--seller"><i class="fa-solid fa-store"></i></span>
                        <div class="bh-hub-info">
                            <small>Marketplace</small>
                            <strong>{{ labels.becomeSeller || 'Become a Seller' }}</strong>
                        </div>
                    </a>
                </div>

                <!-- Drawer Category Tree Body -->
                <div v-show="!isMobile || activeDrawerTab === 'categories'" class="bh-drawer-body">
                    <div class="bh-drawer-body__title" id="bh-storefront-category-dialog-title">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        <span>Marketplace Departments</span>
                    </div>
                    <div class="bh-drawer-grid">
                        <div
                            v-for="category in $page.props.navigationCategoryTree || []"
                            :key="category.id"
                            class="bh-drawer-card"
                            :class="{ 'bh-drawer-card--open': isCategoryExpanded(category.id) }"
                        >
                            <div class="bh-drawer-card__header" @click="toggleDrawerCategory(category.id)">
                                <a :href="category.href" class="bh-drawer-card__title" @click.stop="closeCategoryDialog">
                                    <i class="fa-solid fa-folder-open bh-folder-icon" aria-hidden="true"></i>
                                    <span>{{ category.name }}</span>
                                </a>
                                <button
                                    v-if="category.children?.length"
                                    type="button"
                                    class="bh-drawer-accordion-btn"
                                    :aria-expanded="isCategoryExpanded(category.id)"
                                    :aria-label="'Toggle ' + category.name"
                                    @click.stop="toggleDrawerCategory(category.id)"
                                >
                                    <span class="bh-drawer-count-badge">{{ category.children.length }}</span>
                                    <i
                                        class="fa-solid fa-chevron-down bh-accordion-chevron"
                                        :class="{ 'bh-accordion-chevron--rotated': isCategoryExpanded(category.id) }"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                            </div>

                            <!-- Child Categories (Collapsible on mobile, open on desktop) -->
                            <div v-if="category.children?.length && isCategoryExpanded(category.id)" class="bh-drawer-card__children">
                                <div
                                    v-for="child in category.children"
                                    :key="child.id"
                                    class="bh-drawer-child-item"
                                >
                                    <a :href="child.href" class="bh-drawer-child-link" @click="closeCategoryDialog">
                                        <span class="bh-drawer-child-text">
                                            <i class="fa-solid fa-chevron-right bh-child-chevron" aria-hidden="true"></i>
                                            <span>{{ child.name }}</span>
                                        </span>
                                        <span v-if="child.children?.length" class="bh-drawer-child-badge">{{ child.children.length }}</span>
                                    </a>

                                    <!-- Grandchildren -->
                                    <div v-if="child.children?.length" class="bh-drawer-grandchild-chips">
                                        <a
                                            v-for="grandchild in child.children"
                                            :key="grandchild.id"
                                            :href="grandchild.href"
                                            class="bh-drawer-grandchild-chip"
                                            @click="closeCategoryDialog"
                                        >
                                            {{ grandchild.name }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mobile Services & Support Body -->
                <div v-if="isMobile && activeDrawerTab === 'services'" class="bh-drawer-body bh-drawer-body--services">
                    <div class="bh-drawer-body__title">
                        <i class="fa-solid fa-headset" aria-hidden="true"></i>
                        <span>Quick Access &amp; Support</span>
                    </div>
                    <div class="bh-drawer-services-list">
                        <a href="tel:+923333120595" class="bh-drawer-service-row">
                            <span class="bh-hub-icon bh-hub-icon--phone"><i class="fa-solid fa-phone"></i></span>
                            <div class="bh-hub-info">
                                <small>{{ labels.helpline || 'Customer Helpline' }}</small>
                                <strong>+92 333 3120595</strong>
                            </div>
                            <i class="fa-solid fa-arrow-up-right-from-square bh-service-external" aria-hidden="true"></i>
                        </a>
                        <a :href="routes.trackOrder" class="bh-drawer-service-row" @click="closeCategoryDialog">
                            <span class="bh-hub-icon"><i class="fa-solid fa-truck-fast"></i></span>
                            <div class="bh-hub-info">
                                <small>Track Shipment</small>
                                <strong>{{ labels.trackOrder || 'Track Your Order' }}</strong>
                            </div>
                            <i class="fa-solid fa-chevron-right bh-service-chevron" aria-hidden="true"></i>
                        </a>
                        <a :href="routes.sellerJoin" class="bh-drawer-service-row bh-drawer-service-row--seller" @click="closeCategoryDialog">
                            <span class="bh-hub-icon bh-hub-icon--seller"><i class="fa-solid fa-store"></i></span>
                            <div class="bh-hub-info">
                                <small>Merchant Portal</small>
                                <strong>{{ labels.becomeSeller || 'Sell on Bighouz' }}</strong>
                            </div>
                            <i class="fa-solid fa-chevron-right bh-service-chevron" aria-hidden="true"></i>
                        </a>
                        <a :href="routes.deals" class="bh-drawer-service-row bh-drawer-service-row--deals" @click="closeCategoryDialog">
                            <span class="bh-hub-icon bh-hub-icon--deals"><i class="fa-solid fa-bolt"></i></span>
                            <div class="bh-hub-info">
                                <small>Special Offers</small>
                                <strong>Flash Deals</strong>
                            </div>
                            <i class="fa-solid fa-chevron-right bh-service-chevron" aria-hidden="true"></i>
                        </a>
                        <a :href="routes.brands" class="bh-drawer-service-row" @click="closeCategoryDialog">
                            <span class="bh-hub-icon"><i class="fa-solid fa-certificate"></i></span>
                            <div class="bh-hub-info">
                                <small>Verified Manufacturers</small>
                                <strong>{{ labels.brands || 'All Brands Directory' }}</strong>
                            </div>
                            <i class="fa-solid fa-chevron-right bh-service-chevron" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <!-- Drawer Footer -->
                <div class="bh-drawer-footer">
                    <div class="bh-drawer-footer__links">
                        <a :href="routes.brands" class="bh-drawer-footer__link" @click="closeCategoryDialog">
                            <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                            <span>{{ labels.brands || 'All Brands' }}</span>
                        </a>
                        <a :href="routes.deals" class="bh-drawer-footer__link bh-drawer-footer__link--deal" @click="closeCategoryDialog">
                            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                            <span>{{ labels.deals || 'Flash Deals' }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </dialog>

        <!-- Main Content Slot -->
        <main id="main-content" class="bh-storefront-shell__main" tabindex="-1">
            <slot />
        </main>

        <!-- Modernized Precision Industrial Footer -->
        <StorefrontFooter
            :routes="routes"
            :labels="labels"
            :app="app"
            :categories="orderedCategories"
        />

        <!-- Mobile Bottom Navigation Bar -->
        <nav class="bh-storefront-shell__bottom-nav" aria-label="Mobile navigation">
            <a :href="routes.home" :aria-current="currentPath === '/' ? 'page' : undefined">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>{{ labels.home || 'Home' }}</span>
            </a>
            <button type="button" class="bh-bottom-nav-btn" @click="openCategoryDialog">
                <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                <span>{{ labels.categories || 'Categories' }}</span>
            </button>
            <a :href="routes.deals" :aria-current="currentPath === '/flash-deals' ? 'page' : undefined">
                <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                <span>{{ labels.deals || 'Deals' }}</span>
            </a>
            <a v-if="$page.props.showCart !== false" :href="routes.cart" :aria-current="currentPath === '/cart' ? 'page' : undefined">
                <span class="bh-bottom-cart-wrap">
                    <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                    <b v-if="cartCount" class="bh-storefront-shell__badge">{{ cartCount }}</b>
                </span>
                <span>{{ labels.cart || 'Cart' }}</span>
            </a>
            <a :href="user?.accountUrl || routes.login">
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <span>{{ labels.account || 'Account' }}</span>
            </a>
        </nav>
    </div>
</template>

<style scoped>
/* ========================================================================= */
/* UNIVERSAL DESIGN SYSTEM BINDINGS (SINGLE SOURCE OF TRUTH)                 */
/* All tokens reference canonical public/assets/css/bighouz-design-tokens.css */
/* ========================================================================= */

/* Global Shell Alignment (1320px Strict Container Contract) */
.bh-header-shell {
    width: min(var(--bh-shell), calc(100% - var(--bh-space-8) * 2));
    margin-inline: auto;
}

/* Focus Dimming Backdrop Overlay */
.bh-search-backdrop {
    position: fixed;
    inset: 0;
    z-index: 18;
    background: rgba(19, 38, 60, 0.45);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity var(--bh-duration) var(--bh-ease);
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

/* ========================================================================= */
/* 1. TIER 1: PRECISION UTILITY BAR                                          */
/* ========================================================================= */
.bh-utility-bar,
.nsd-topbar,
.bh-storefront-shell__utility {
    background: #F1F5F9 !important;
    color: var(--bh-slate-600) !important;
    font-family: var(--bh-font-interface);
    font-size: 12px;
    letter-spacing: 0.01em;
    border-bottom: 1px solid #E2E8F0 !important;
    position: relative;
    z-index: 30;
}

.bh-utility-bar__inner {
    height: 36px !important;
    min-height: 36px !important;
    max-height: 36px !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.bh-utility-bar__location {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #1E293B !important;
    text-decoration: none;
    font-weight: 600;
    font-size: 12px;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-utility-bar__location:hover {
    color: var(--bh-brand) !important;
}

.bh-util-loc-pin {
    color: var(--bh-brand);
    font-size: 12px;
}

.bh-utility-bar__links {
    display: flex;
    align-items: center;
    gap: 18px;
    white-space: nowrap;
}

.bh-utility-bar__link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #475569 !important;
    text-decoration: none;
    font-weight: 500;
    font-size: 12px;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-utility-bar__link:hover {
    color: var(--bh-brand) !important;
}

.bh-utility-divider {
    color: #CBD5E1 !important;
    font-size: 13px !important;
    font-weight: 300 !important;
    margin: 0 4px !important;
    user-select: none !important;
}

.bh-utility-bar__phone {
    color: var(--bh-surface) !important;
}

.bh-utility-bar__phone i {
    color: var(--bh-slate-300);
    font-size: 12px;
}

.bh-utility-bar__phone strong {
    color: var(--bh-surface);
    font-weight: 700;
    letter-spacing: 0.02em;
}

.bh-live-dot {
    width: 6px;
    height: 6px;
    background: var(--bh-success);
    border-radius: var(--bh-radius-pill);
    box-shadow: 0 0 6px var(--bh-success);
    display: inline-block;
    animation: livePulse 2s infinite;
}

@keyframes livePulse {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 131, 74, 0.7); }
    70% { transform: scale(1.1); box-shadow: 0 0 0 6px rgba(22, 131, 74, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 131, 74, 0); }
}

.bh-utility-sep {
    color: rgba(255, 255, 255, 0.2);
    font-size: 11px;
    user-select: none;
}

.bh-utility-dropdown {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: var(--bh-slate-600);
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    user-select: none;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-utility-dropdown:hover {
    color: var(--bh-brand);
}

.bh-util-chevron {
    font-size: 11px;
    color: var(--bh-slate-400);
    opacity: 1;
    margin-left: 2px;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-utility-bar__location:hover .bh-util-chevron,
.bh-utility-dropdown:hover .bh-util-chevron {
    color: var(--bh-brand);
}

.bh-utility-currency {
    display: inline-flex;
    align-items: center;
    padding: 2px var(--bh-space-2);
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    color: var(--bh-surface);
}

.bh-utility-seller-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px var(--bh-space-3);
    background: var(--bh-gradient-action);
    border-radius: var(--bh-radius-pill);
    color: var(--bh-surface) !important;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    border: 1px solid rgba(130, 13, 68, 0.35);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(130, 13, 68, 0.16);
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-utility-seller-btn:hover {
    background: var(--bh-gradient-action-hover);
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.10), 0 4px 8px rgba(130, 13, 68, 0.22);
}

@media (max-width: 991.98px) {
    .bh-utility-bar {
        display: none !important;
    }
}

/* ========================================================================= */
/* 2. TIER 2: BRAND EXPERIENCE HEADER                                        */
/* ========================================================================= */
.bh-site-header {
    background: var(--bh-surface) !important;
    border-bottom: none !important;
    position: relative;
    z-index: 45;
}

.bh-site-header__main {
    display: flex;
    align-items: center;
    gap: var(--bh-space-8);
    height: 74px !important;
    min-height: 74px !important;
}

/* Brand Logo */
.bh-site-header__brand {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
}

.bh-site-header__logo {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
}

.bh-header-logo-img {
    height: 44px;
    width: auto;
    object-fit: contain;
}

.bh-brand-mark {
    display: flex;
    align-items: center;
    gap: 9px;
    text-decoration: none;
}

.bh-brand-amp {
    font-size: 30px;
    font-weight: 900;
    color: var(--bh-brand);
    line-height: 1;
}

.bh-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
}

.bh-brand-text strong {
    font-family: var(--bh-font-heading);
    font-size: 20px;
    font-weight: 900;
    letter-spacing: -0.02em;
    color: var(--bh-ink);
}

.bh-brand-text small {
    font-family: var(--bh-font-interface);
    font-size: 9.5px;
    font-weight: 750;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--bh-slate-500);
}

/* Interactive Search Bar Wrapper */
.bh-site-header__search {
    flex: 1 1 auto;
    min-width: 0;
    position: relative;
}

.bh-site-header .bh-header-search,
.bh-homepage .bh-header-search,
.bh-header-search {
    box-sizing: border-box !important;
    position: relative !important;
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    width: 100% !important;
    max-width: 700px !important;
    height: 46px !important;
    min-height: 46px !important;
    max-height: 46px !important;
    margin: 0 auto !important;
    padding: 0 0 0 18px !important;
    border: 1.5px solid #CBD5E1 !important;
    border-radius: 9999px !important;
    background: var(--bh-surface) !important;
    overflow: hidden !important;
    box-shadow: none !important;
    transition: border-color var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease) !important;
}

.bh-site-header .bh-header-search--focused,
.bh-homepage .bh-header-search--focused,
.bh-header-search--focused {
    border-color: var(--bh-brand) !important;
    background: var(--bh-surface) !important;
    box-shadow: 0 0 0 3.5px rgba(169, 21, 96, 0.12), var(--bh-shadow-sm) !important;
}

.bh-site-header .bh-header-search > .bh-header-search__lead,
.bh-header-search__lead {
    display: none !important;
}

.bh-site-header .bh-header-search > .bh-header-search__input,
.bh-homepage .bh-header-search__input,
.bh-header-search .bh-header-search__input,
.bh-header-search__input {
    box-sizing: border-box !important;
    flex: 1 1 0% !important;
    width: 100% !important;
    min-width: 0 !important;
    height: 46px !important;
    min-height: 46px !important;
    max-height: 46px !important;
    border: none !important;
    outline: none !important;
    background: transparent !important;
    color: var(--bh-ink) !important;
    font-size: 13.5px !important;
    font-family: var(--bh-font-interface) !important;
    padding: 0 var(--bh-space-2) 0 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
}

.bh-header-search__input::placeholder {
    color: var(--bh-slate-500) !important;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-header-search--focused .bh-header-search__input::placeholder {
    color: var(--bh-slate-300) !important;
}

.bh-header-search__clear {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 22px !important;
    height: 22px !important;
    margin: 0 var(--bh-space-2) 0 0 !important;
    border-radius: var(--bh-radius-pill) !important;
    border: none !important;
    background: var(--bh-slate-200) !important;
    color: var(--bh-slate-500) !important;
    font-size: 11px !important;
    cursor: pointer !important;
    flex: 0 0 22px !important;
    transition: all var(--bh-duration) var(--bh-ease) !important;
}

.bh-header-search__clear:hover {
    background: var(--bh-slate-300) !important;
    color: var(--bh-ink) !important;
}

.bh-site-header .bh-header-search > .bh-header-search__submit,
.bh-homepage .bh-header-search__submit,
.bh-header-search .bh-header-search__submit,
.bh-header-search__submit {
    box-sizing: border-box !important;
    position: static !important;
    flex: 0 0 46px !important;
    display: grid !important;
    place-items: center !important;
    width: 46px !important;
    min-width: 46px !important;
    max-width: 46px !important;
    height: 46px !important;
    min-height: 46px !important;
    max-height: 46px !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    border-radius: 0 9999px 9999px 0 !important;
    background: var(--bh-gradient-action) !important;
    color: var(--bh-surface) !important;
    font-size: 15px !important;
    cursor: pointer !important;
    transition: background var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease) !important;
    box-shadow: none !important;
    transform: none !important;
}

.bh-site-header .bh-header-search > .bh-header-search__submit:hover,
.bh-homepage .bh-header-search__submit:hover,
.bh-header-search .bh-header-search__submit:hover,
.bh-header-search__submit:hover {
    background: var(--bh-gradient-action-hover) !important;
    box-shadow: none !important;
    transform: none !important;
}

/* Tools (Account, Wishlist, Cart) */
.bh-site-header__tools {
    flex: 0 0 auto;
}

.bh-site-header__tools-inner {
    display: flex;
    align-items: center;
    gap: 28px !important;
}

.bh-header-tool {
    display: inline-flex;
    align-items: center;
    gap: var(--bh-space-2);
    color: var(--bh-ink) !important;
    text-decoration: none;
    font-family: var(--bh-font-interface);
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    user-select: none;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-header-tool:hover {
    color: var(--bh-brand) !important;
}

.bh-tool-ico {
    font-size: 18px;
    color: var(--bh-ink);
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-header-tool:hover .bh-tool-ico {
    color: var(--bh-brand);
}

.bh-tool-lbl {
    font-size: 14px;
    font-weight: 600;
    color: var(--bh-ink);
}

.bh-header-tool:hover .bh-tool-lbl {
    color: var(--bh-brand);
}

/* Account Details Menu */
.bh-header-account {
    position: relative;
    z-index: 50;
}

.bh-header-tool--account {
    list-style: none;
}

.bh-header-tool--account::-webkit-details-marker,
.bh-header-tool--account::marker {
    display: none !important;
}

.bh-chevron {
    font-size: 9.5px;
    color: var(--bh-text-soft);
    margin-left: 2px;
    transition: transform var(--bh-duration) var(--bh-ease);
}

details[open] .bh-chevron {
    transform: rotate(180deg);
}

.bh-header-account-menu {
    position: absolute;
    top: calc(100% + var(--bh-space-3));
    right: 0;
    min-width: 220px;
    background: var(--bh-surface);
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-card-radius);
    box-shadow: var(--bh-shadow-md);
    padding: var(--bh-space-2) 6px;
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 3px;
    animation: fadeIn var(--bh-duration) var(--bh-ease);
}

.bh-account-user-info {
    padding: 6px var(--bh-space-3) var(--bh-space-2);
    display: flex;
    flex-direction: column;
}

.bh-account-user-info strong {
    font-family: var(--bh-font-heading);
    font-size: 13px;
    color: var(--bh-ink);
}

.bh-account-user-info small {
    font-family: var(--bh-font-interface);
    font-size: 11px;
    color: var(--bh-text-soft);
}

.bh-account-menu-divider {
    height: 1px;
    background: var(--bh-border);
    margin: 4px 6px;
}

.bh-account-menu-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: var(--bh-space-2) var(--bh-space-3);
    border-radius: 6px;
    color: var(--bh-slate-700);
    font-family: var(--bh-font-interface);
    font-size: 13px;
    font-weight: 550;
    text-decoration: none;
    transition: background var(--bh-duration) var(--bh-ease), color var(--bh-duration) var(--bh-ease);
}

.bh-account-menu-item i {
    font-size: 14px;
    color: var(--bh-text-soft);
    width: 16px;
    text-align: center;
}

.bh-account-menu-item:hover {
    background: var(--bh-brand-soft);
    color: var(--bh-brand);
}

.bh-account-menu-item:hover i {
    color: var(--bh-brand);
}

.bh-logout-btn {
    width: 100%;
    border: none;
    background: none;
    text-align: left;
    cursor: pointer;
    font-family: inherit;
}

.bh-logout-btn:hover {
    background: rgba(163, 38, 54, 0.08);
    color: var(--bh-error);
}

.bh-logout-btn:hover i {
    color: var(--bh-error);
}

/* Cart Badge */
.bh-cart-ico-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
}

.bh-cart-badge {
    position: absolute;
    top: -6px;
    right: -8px;
    min-width: 17px;
    height: 17px;
    padding: 0 3px;
    background: #b81768 !important;
    color: #FFFFFF !important;
    border-radius: var(--bh-radius-pill);
    font-size: 10px;
    font-weight: 750;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    border: 2px solid #FFFFFF !important;
    box-shadow: 0 1px 3px rgba(169, 21, 96, 0.3);
}

.bh-cart-pop .bh-cart-badge {
    animation: badgePop 0.38s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes badgePop {
    0% { transform: scale(1); }
    50% { transform: scale(1.4); }
    100% { transform: scale(1); }
}

/* ========================================================================= */
/* 3. TIER 3: PRECISION MIDNIGHT NAVY NAVIGATION RAIL (BALANCED 46PX DISCIPLINE) */
/* ========================================================================= */
.bh-primary-nav {
    position: sticky;
    top: 0;
    z-index: 35;
    width: 100%;
    height: 48px !important;
    min-height: 48px !important;
    background: #081b33 !important;
    border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16) !important;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: 0 6px 20px -2px rgba(2, 6, 23, 0.65), 0 2px 6px rgba(0, 0, 0, 0.40) !important;
    transition: background var(--bh-duration) var(--bh-ease), border-color var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease);
}

.bh-primary-nav--scrolled {
    z-index: 50 !important;
    background: rgba(8, 27, 51, 0.96) !important;
    backdrop-filter: blur(16px) saturate(180%) !important;
    -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
    border-bottom-color: rgba(255, 255, 255, 0.20) !important;
    box-shadow: 0 8px 26px rgba(2, 6, 23, 0.75) !important;
}

.bh-primary-nav__inner {
    display: flex !important;
    align-items: center !important;
    height: 48px !important;
    min-height: 48px !important;
    max-height: 48px !important;
    gap: var(--bh-space-4);
    margin: 0 auto !important;
    padding: 0 !important;
}

/* Sticky Mini Brand */
.bh-sticky-brand {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
}

.bh-sticky-brand__link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-decoration: none;
    padding-right: 14px;
    border-right: 1.5px solid rgba(255, 255, 255, 0.18) !important;
}

.bh-sticky-brand__amp {
    font-size: 21px;
    font-weight: 800;
    color: #e11d7e !important;
    line-height: 1;
}

.bh-sticky-brand__name {
    font-family: var(--bh-font-heading);
    font-size: 15px;
    font-weight: 900;
    color: #FFFFFF !important;
    letter-spacing: -0.02em;
}

.mini-brand-enter-active,
.mini-brand-leave-active {
    transition: all 0.22s ease-out;
}
.mini-brand-enter-from,
.mini-brand-leave-to {
    opacity: 0;
    transform: translateX(-8px);
}

/* Integrated Berry "All Categories" Anchor Button */
.bh-site-header .bh-nav-categories,
.bh-homepage .bh-nav-categories,
.bh-nav-categories {
    box-sizing: border-box !important;
    position: relative !important;
    overflow: hidden !important;
    flex: 0 0 auto !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    height: 36px !important;
    min-height: 36px !important;
    max-height: 36px !important;
    margin: 0 !important;
    padding: 0 16px !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    border-radius: 6px !important;
    background: var(--bh-gradient-action) !important;
    color: #FFFFFF !important;
    font-family: var(--bh-font-heading) !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    line-height: 34px !important;
    cursor: pointer !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15), 0 2px 4px rgba(130, 13, 68, 0.25) !important;
    transition: background var(--bh-duration) var(--bh-ease), transform var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease) !important;
}

.bh-nav-categories:hover {
    background: var(--bh-gradient-action-hover) !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2), 0 4px 10px rgba(130, 13, 68, 0.3) !important;
}

.bh-nav-categories:active {
    transform: translateY(0);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15) !important;
}

.bh-nav-categories i {
    color: #FFFFFF !important;
}

.bh-nav-cat-chevron {
    font-size: 9px;
    opacity: 0.9;
    margin-left: 2px;
}

.bh-nav-sep {
    width: 1px;
    height: 24px;
    background: rgba(255, 255, 255, 0.15);
    flex-shrink: 0;
}

/* Department Links Track */
.bh-primary-nav__track {
    flex: 1 1 auto;
    min-width: 0;
    overflow: visible !important;
    padding: 0;
}

.bh-primary-nav__track::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}

.bh-primary-nav__list {
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    list-style: none;
    margin: 0;
    padding: 0;
    white-space: nowrap;
    overflow: visible !important;
}

.bh-primary-nav__list::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}

.bh-primary-nav__list li {
    flex: 0 0 auto;
}

.bh-primary-nav__deal {
    margin-left: auto !important;
}

/* Department Category Navigation Links on Midnight Navy */
.bh-homepage .bh-nav-link,
.bh-primary-nav .bh-nav-link,
.bh-nav-link {
    box-sizing: border-box !important;
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    height: 36px !important;
    min-height: 36px !important;
    max-height: 36px !important;
    margin: 0 !important;
    line-height: 34px !important;
    padding: 0 12px !important;
    border-radius: 6px !important;
    color: rgba(255, 255, 255, 0.92) !important;
    font-family: var(--bh-font-interface) !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    background: transparent !important;
    border: 1px solid transparent !important;
    transition: background var(--bh-duration) var(--bh-ease), color var(--bh-duration) var(--bh-ease), border-color var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease) !important;
    letter-spacing: -0.01em;
}

.bh-nav-link::after {
    content: '';
    position: absolute;
    bottom: 2px;
    left: 10px;
    right: 10px;
    height: 2px;
    border-radius: 2px;
    background: #e11d7e;
    transform: scaleX(0);
    transition: transform var(--bh-duration) var(--bh-ease);
}

.bh-nav-link:hover {
    background: rgba(255, 255, 255, 0.12) !important;
    border-color: rgba(255, 255, 255, 0.18) !important;
    color: #FFFFFF !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2) !important;
}

.bh-nav-link:hover::after {
    transform: scaleX(1);
}

.bh-nav-link--active {
    background: rgba(255, 255, 255, 0.15) !important;
    border-color: rgba(255, 255, 255, 0.22) !important;
    color: #FFFFFF !important;
    font-weight: 700 !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2) !important;
}

.bh-nav-link--active::after {
    transform: scaleX(1);
}

.bh-nav-link--brand {
    font-weight: 600 !important;
    color: rgba(255, 255, 255, 0.95) !important;
}

/* Symmetrical Solid Berry Deals Badge */
.bh-homepage .bh-nav-link--deals,
.bh-primary-nav .bh-nav-link--deals,
.bh-nav-link--deals {
    box-sizing: border-box !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    height: 36px !important;
    min-height: 36px !important;
    max-height: 36px !important;
    margin: 0 !important;
    line-height: 34px !important;
    padding: 0 16px !important;
    border-radius: 6px !important;
    background: var(--bh-gradient-action) !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    color: #FFFFFF !important;
    font-family: var(--bh-font-heading) !important;
    font-weight: 700 !important;
    font-size: 13px !important;
    letter-spacing: 0.01em;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15), 0 2px 4px rgba(130, 13, 68, 0.25) !important;
    transition: background var(--bh-duration) var(--bh-ease), transform var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease) !important;
}

.bh-nav-link--deals:hover {
    background: var(--bh-gradient-action-hover) !important;
    color: #FFFFFF !important;
    border-color: rgba(255, 255, 255, 0.25) !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2), 0 4px 10px rgba(130, 13, 68, 0.3) !important;
}

.bh-nav-link--deals:active {
    transform: translateY(0);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15) !important;
}

.bh-nav-link--deals .bh-nav-deal-bolt {
    color: #FFD166 !important;
    font-size: 12px;
    transition: transform var(--bh-duration) var(--bh-ease);
}

.bh-nav-link--deals:hover .bh-nav-deal-bolt {
    color: #FFE699 !important;
    transform: scale(1.15);
}

@media (min-width: 992px) and (max-width: 1399.98px) {
    .bh-primary-nav__inner {
        gap: var(--bh-space-2) !important;
    }
    .bh-primary-nav__list {
        gap: 2px !important;
    }
    .bh-nav-link {
        font-size: 12px !important;
        padding: 0 7px !important;
        height: 34px !important;
        line-height: 34px !important;
    }
    .bh-nav-link::after {
        left: 7px;
        right: 7px;
    }
    .bh-nav-categories {
        height: 34px !important;
        padding: 0 11px !important;
        font-size: 12.5px !important;
    }
    .bh-nav-link--deals {
        height: 34px !important;
        padding: 0 11px !important;
        font-size: 12.5px !important;
    }
}

/* Page Spacing Discipline below Sticky Header */
.bh-storefront-shell__main {
    padding-top: 0 !important;
    margin-top: 0 !important;
}

:deep(.bh-discovery),
.bh-discovery {
    padding-top: var(--bh-space-4) !important;
}

/* Dedicated Right Action Zone (Deals + Sticky Quick Actions) */
.bh-primary-nav__actions {
    flex: 0 0 auto !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    margin-left: auto !important;
    z-index: 10 !important;
}

/* Sticky Quick Actions */
.bh-sticky-actions {
    flex: 0 0 auto !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    margin: 0 !important;
}

.bh-sticky-action-btn {
    box-sizing: border-box !important;
    position: relative !important;
    display: grid !important;
    place-items: center !important;
    width: 34px !important;
    min-width: 34px !important;
    max-width: 34px !important;
    height: 34px !important;
    min-height: 34px !important;
    max-height: 34px !important;
    padding: 0 !important;
    margin: 0 !important;
    border-radius: 6px !important;
    border: 1px solid rgba(255, 255, 255, 0.18) !important;
    background: rgba(255, 255, 255, 0.1) !important;
    color: #FFFFFF !important;
    font-size: 13px !important;
    cursor: pointer !important;
    text-decoration: none !important;
    transition: background var(--bh-duration) var(--bh-ease), border-color var(--bh-duration) var(--bh-ease), transform var(--bh-duration) var(--bh-ease), box-shadow var(--bh-duration) var(--bh-ease) !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15) !important;
}

.bh-sticky-action-btn:hover {
    border-color: rgba(255, 255, 255, 0.35) !important;
    color: #FFFFFF !important;
    background: rgba(255, 255, 255, 0.18) !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25) !important;
}

/* Sticky More Dropdown */
.bh-nav-more-item-wrapper {
    position: relative !important;
    flex: 0 0 auto !important;
    list-style: none !important;
}

.bh-nav-more-btn {
    cursor: pointer !important;
}

.bh-nav-more-chevron {
    font-size: 9px !important;
    opacity: 0.85 !important;
    transition: transform 0.2s ease !important;
    margin-left: 2px !important;
}

.bh-nav-more-chevron.bh-chevron--open {
    transform: rotate(180deg) !important;
}

.bh-nav-more-menu {
    position: absolute !important;
    top: calc(100% + 6px) !important;
    left: 0 !important;
    min-width: 230px !important;
    white-space: nowrap !important;
    background: #081b33 !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    border-radius: 8px !important;
    box-shadow: 0 12px 28px rgba(2, 6, 23, 0.5) !important;
    padding: 6px !important;
    z-index: 100 !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
}

.bh-nav-more-link {
    box-sizing: border-box !important;
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 8px 12px !important;
    border-radius: 6px !important;
    white-space: nowrap !important;
    color: rgba(255, 255, 255, 0.9) !important;
    font-family: var(--bh-font-interface) !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    text-decoration: none !important;
    transition: background 0.15s ease, color 0.15s ease !important;
}

.bh-nav-more-link:hover {
    background: rgba(255, 255, 255, 0.12) !important;
    color: #FFFFFF !important;
}

.bh-nav-more-link--active {
    background: rgba(255, 255, 255, 0.18) !important;
    color: #FFFFFF !important;
    font-weight: 700 !important;
}

.bh-nav-more-divider {
    height: 1px !important;
    background: rgba(255, 255, 255, 0.1) !important;
    margin: 4px 0 !important;
}

.bh-nav-more-link--brand {
    color: #FFD166 !important;
    font-weight: 600 !important;
}

.bh-nav-more-link--brand:hover {
    color: #FFE699 !important;
}

.bh-sticky-cart-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    background: var(--bh-brand);
    color: var(--bh-surface);
    border-radius: var(--bh-radius-pill);
    font-size: 9.5px;
    font-weight: 750;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--bh-surface);
}

/* ========================================================================= */
/* 4. MOBILE & RESPONSIVE SUITE (< 992px)                                    */
/* ========================================================================= */
.bh-mobile-header,
.bh-storefront-shell__mobile,
.bh-mobile-category-strip,
.bh-storefront-shell__mobile-top,
.bh-storefront-shell__mobile-search-wrap {
    display: none;
}

@media (max-width: 991.98px) {
    .bh-site-header,
    .bh-site-header__main,
    .bh-primary-nav {
        display: none !important;
    }

    /* Mobile Dedicated Header Container */
    .bh-mobile-header,
    .bh-storefront-shell__mobile {
        display: block !important;
        position: sticky;
        top: 0;
        z-index: 50;
        background: var(--bh-surface);
        border-bottom: 1px solid var(--bh-border);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    /* Sticky Mobile Top App Bar */
    .bh-storefront-shell__mobile-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px var(--bh-space-4);
        background: var(--bh-surface);
    }

    .bh-mobile-top-left {
        display: flex;
        align-items: center;
        gap: var(--bh-space-3);
    }

    .bh-storefront-shell__menu {
        width: 40px;
        height: 40px;
        border: 1px solid var(--bh-border);
        background: var(--bh-slate-50);
        color: var(--bh-ink);
        border-radius: var(--bh-radius-sm);
        display: grid;
        place-items: center;
        font-size: 16px;
        cursor: pointer;
        transition: all var(--bh-duration) var(--bh-ease);
    }

    .bh-storefront-shell__menu:active {
        background: var(--bh-slate-200);
        transform: scale(0.96);
    }

    .bh-storefront-shell__brand {
        display: inline-flex;
        align-items: center;
        text-decoration: none;
    }

    .bh-storefront-shell__brand .bh-brand-mark {
        display: inline-flex;
        align-items: center;
    }

    .bh-storefront-shell__brand .bh-brand-amp {
        font-size: 22px;
        font-weight: 800;
        color: var(--bh-brand);
        margin-right: 6px;
        line-height: 1;
    }

    .bh-storefront-shell__brand .bh-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.1;
    }

    .bh-storefront-shell__brand .bh-brand-text strong {
        font-size: 17px;
        font-weight: 900;
        color: var(--bh-ink);
        letter-spacing: -0.02em;
    }

    .bh-storefront-shell__brand .bh-brand-text small {
        font-size: 8px;
        font-weight: 750;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--bh-slate-500);
    }

    .bh-mobile-top-tools {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .bh-mobile-top-icon {
        width: 40px;
        height: 40px;
        border-radius: var(--bh-radius-pill);
        display: grid;
        place-items: center;
        color: var(--bh-ink);
        font-size: 16px;
        text-decoration: none;
        background: var(--bh-slate-50);
        border: 1px solid var(--bh-border);
        position: relative;
        transition: all var(--bh-duration) var(--bh-ease);
    }

    .bh-mobile-top-icon:active {
        background: var(--bh-slate-200);
        transform: scale(0.95);
    }

    .bh-mobile-cart-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        background: var(--bh-brand);
        color: var(--bh-surface);
        border-radius: var(--bh-radius-pill);
        font-size: 9.5px;
        font-weight: 750;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid var(--bh-surface);
        box-shadow: 0 1px 3px rgba(169, 21, 96, 0.3);
    }

    /* Mobile Dedicated Search Bar Wrapper */
    .bh-storefront-shell__mobile-search-wrap {
        display: block;
        padding: 2px var(--bh-space-4) 8px;
        background: var(--bh-surface);
        position: relative;
    }

    .bh-storefront-shell__mobile-search {
        display: flex;
        align-items: center;
        position: relative;
        height: 44px;
        background: var(--bh-surface);
        border: 1.5px solid var(--bh-border);
        border-radius: var(--bh-radius-pill);
        padding: 0 4px 0 var(--bh-space-3);
        transition: all var(--bh-duration) var(--bh-ease);
    }

    .bh-storefront-shell__mobile-search:focus-within {
        border-color: var(--bh-brand);
        background: var(--bh-surface);
        box-shadow: 0 0 0 3px rgba(169, 21, 96, 0.12);
    }

    .bh-mobile-search__icon {
        color: var(--bh-text-soft);
        font-size: 14px;
        margin-right: var(--bh-space-2);
        flex-shrink: 0;
        display: grid;
        place-items: center;
    }

    .bh-storefront-shell__mobile-search input {
        flex: 1;
        min-width: 0;
        height: 38px;
        border: none;
        background: transparent;
        outline: none;
        padding: 0;
        font-size: 13.5px;
        font-family: var(--bh-font-interface);
        color: var(--bh-ink);
    }

    .bh-storefront-shell__mobile-search input::placeholder {
        color: var(--bh-slate-500);
    }

    .bh-mobile-search__clear {
        width: 22px;
        height: 22px;
        border-radius: var(--bh-radius-pill);
        border: none;
        background: var(--bh-slate-200);
        color: var(--bh-slate-500);
        font-size: 11px;
        display: grid;
        place-items: center;
        margin-right: 6px;
        cursor: pointer;
        flex-shrink: 0;
    }

    .bh-mobile-search__submit {
        width: 36px;
        height: 36px;
        background: var(--bh-gradient-action);
        color: var(--bh-surface);
        border: none;
        border-radius: var(--bh-radius-pill);
        display: grid;
        place-items: center;
        font-size: 14px;
        cursor: pointer;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(169, 21, 96, 0.25);
        transition: all var(--bh-duration) var(--bh-ease);
    }

    .bh-mobile-search__submit:active {
        transform: scale(0.97);
    }

    /* Swipeable Horizontal Category Chips Strip */
    .bh-mobile-category-strip {
        display: block;
        width: 100% !important;
        max-width: 100% !important;
        background: var(--bh-surface);
        border-top: 1px solid var(--bh-slate-100);
        padding: 8px var(--bh-space-4);
        overflow-x: scroll !important;
        overflow-y: hidden !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
        -webkit-overflow-scrolling: touch !important;
        touch-action: pan-x pan-y !important;
        overscroll-behavior-x: contain !important;
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
    }

    .bh-mobile-category-strip.is-dragging {
        cursor: grabbing !important;
        user-select: none !important;
    }

    .bh-mobile-category-strip::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    .bh-mobile-category-strip__inner {
        display: inline-flex !important;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        width: max-content !important;
        min-width: 100% !important;
    }

    .bh-mobile-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 14px;
        background: var(--bh-slate-50);
        border: 1px solid var(--bh-border);
        border-radius: var(--bh-radius-pill);
        color: var(--bh-slate-700);
        font-family: var(--bh-font-interface);
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        flex-shrink: 0 !important;
        transition: background-color var(--bh-duration) var(--bh-ease), border-color var(--bh-duration) var(--bh-ease);
        user-select: none !important;
        -webkit-user-select: none !important;
        -webkit-user-drag: none !important;
    }

    .bh-mobile-chip:active {
        background: var(--bh-slate-200);
        transform: scale(0.97);
    }

    .bh-mobile-chip--deal {
        background: var(--bh-brand-soft);
        border-color: var(--bh-brand);
        color: var(--bh-brand);
        font-weight: 750;
    }

    .bh-deal-pulse-fast {
        font-size: 11px;
        color: var(--bh-brand);
    }

    .bh-mobile-chip--all {
        font-family: inherit;
        background: var(--bh-slate-100);
        border-color: var(--bh-border);
        color: var(--bh-ink);
        font-weight: 650;
    }

    .bh-mobile-chip--brands {
        border-color: var(--bh-border);
    }
}

@media (min-width: 992px) {
    .bh-mobile-header,
    .bh-storefront-shell__mobile,
    .bh-storefront-shell__mobile-top,
    .bh-storefront-shell__mobile-search-wrap,
    .bh-mobile-category-strip {
        display: none !important;
    }
}

/* ========================================================================= */
/* 5. SLIDE-OUT CATEGORY & UTILITY DRAWER HUB                                */
/* ========================================================================= */
.bh-category-drawer {
    width: min(780px, calc(100vw - 32px));
    max-width: 780px;
    max-height: min(88vh, 780px);
    margin: auto;
    padding: 0;
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-card-radius);
    background: var(--bh-surface);
    box-shadow: var(--bh-shadow-lg);
    overflow: hidden;
}

.bh-category-drawer::backdrop {
    background: rgba(19, 38, 60, 0.52);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
}

.bh-drawer-container {
    display: flex;
    flex-direction: column;
    height: 100%;
    max-height: min(88vh, 780px);
}

.bh-drawer-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: var(--bh-space-4) var(--bh-space-5);
    border-bottom: 1px solid var(--bh-slate-100);
    background: var(--bh-slate-50);
}

.bh-drawer-head__user {
    display: flex;
    align-items: center;
    gap: var(--bh-space-3);
}

.bh-drawer-avatar {
    width: 42px;
    height: 42px;
    border-radius: var(--bh-radius-pill);
    overflow: hidden;
    background: var(--bh-surface);
    border: 1.5px solid var(--bh-border);
    display: grid;
    place-items: center;
    color: var(--bh-text-soft);
    font-size: 18px;
}

.bh-drawer-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.bh-drawer-user-info {
    display: flex;
    flex-direction: column;
    line-height: 1.25;
}

.bh-drawer-user-info strong {
    font-family: var(--bh-font-heading);
    font-size: 14.5px;
    color: var(--bh-ink);
}

.bh-drawer-email {
    font-family: var(--bh-font-interface);
    font-size: 11px;
    color: var(--bh-text-soft);
}

.bh-drawer-guest-links {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    margin-top: 2px;
}

.bh-drawer-guest-links a {
    color: var(--bh-brand);
    font-weight: 650;
    text-decoration: none;
}

.bh-drawer-close-btn {
    width: 36px;
    height: 36px;
    border-radius: var(--bh-radius-pill);
    border: 1px solid var(--bh-border);
    background: var(--bh-surface);
    color: var(--bh-text-soft);
    display: grid;
    place-items: center;
    font-size: 16px;
    cursor: pointer;
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-close-btn:hover {
    background: var(--bh-slate-100);
    color: var(--bh-ink);
    border-color: var(--bh-border);
    transform: rotate(90deg);
}

/* Quick Hub Touch Rows in Drawer */
.bh-drawer-quick-hub {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: var(--bh-space-2);
    padding: var(--bh-space-3) var(--bh-space-4);
    background: var(--bh-slate-100);
    border-bottom: 1px solid var(--bh-border);
}

.bh-drawer-hub-row {
    display: flex;
    align-items: center;
    gap: var(--bh-space-2);
    padding: var(--bh-space-2) 10px;
    background: var(--bh-surface);
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-radius-sm);
    text-decoration: none;
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-hub-row:hover {
    border-color: var(--bh-brand);
    box-shadow: var(--bh-shadow-sm);
}

.bh-hub-icon {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    background: var(--bh-slate-50);
    color: var(--bh-ink);
    display: grid;
    place-items: center;
    font-size: 13px;
    flex: 0 0 30px;
}

.bh-hub-icon--phone {
    background: rgba(22, 131, 74, 0.12);
    color: var(--bh-success);
}

.bh-hub-icon--seller {
    background: var(--bh-brand-soft);
    color: var(--bh-brand);
}

.bh-hub-icon--deals {
    background: var(--bh-brand-soft);
    color: var(--bh-brand);
}

.bh-hub-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
    line-height: 1.15;
}

.bh-hub-info small {
    font-size: 9.5px;
    color: var(--bh-text-soft);
    font-weight: 500;
}

.bh-hub-info strong {
    font-size: 11.5px;
    color: var(--bh-ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Mobile Segmented Drawer Tabs */
.bh-drawer-tabs {
    display: none;
    padding: var(--bh-space-2) var(--bh-space-4);
    background: var(--bh-slate-100);
    border-bottom: 1px solid var(--bh-border);
    gap: var(--bh-space-2);
}

.bh-drawer-tab {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 8px var(--bh-space-3);
    border-radius: var(--bh-radius-sm);
    border: 1px solid transparent;
    background: transparent;
    color: var(--bh-text-soft);
    font-family: var(--bh-font-interface);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-tab--active {
    background: var(--bh-surface);
    color: var(--bh-brand);
    border-color: var(--bh-border);
    box-shadow: var(--bh-shadow-sm);
}

.bh-drawer-body {
    padding: var(--bh-space-4) var(--bh-space-5);
    overflow-y: auto;
    scrollbar-width: thin;
    flex: 1;
}

.bh-drawer-body__title {
    display: flex;
    align-items: center;
    gap: var(--bh-space-2);
    margin-bottom: var(--bh-space-3);
    font-family: var(--bh-font-heading);
    font-size: 13.5px;
    font-weight: 750;
    color: var(--bh-ink);
}

.bh-drawer-body__title i {
    color: var(--bh-brand);
}

.bh-drawer-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 14px;
}

.bh-drawer-card {
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-card-radius);
    padding: var(--bh-space-3);
    background: var(--bh-surface);
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-card:hover {
    border-color: var(--bh-brand);
    box-shadow: var(--bh-shadow-md);
}

.bh-drawer-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 6px;
    padding-bottom: 6px;
    border-bottom: 1px solid var(--bh-slate-100);
}

.bh-drawer-card__title {
    display: inline-flex;
    align-items: center;
    gap: var(--bh-space-2);
    color: var(--bh-ink) !important;
    font-family: var(--bh-font-heading);
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-drawer-card__title:hover {
    color: var(--bh-brand) !important;
}

.bh-folder-icon {
    font-size: 13px;
    color: var(--bh-brand);
}

.bh-drawer-count-badge {
    padding: 2px 7px;
    background: var(--bh-slate-100);
    color: var(--bh-text-soft);
    border-radius: var(--bh-radius-pill);
    font-size: 10.5px;
    font-weight: 650;
}

.bh-drawer-accordion-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: none;
    border: none;
    cursor: pointer;
    padding: 2px 4px;
    border-radius: 4px;
    color: var(--bh-text-soft);
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-accordion-btn:hover {
    background: var(--bh-slate-100);
    color: var(--bh-brand);
}

.bh-accordion-chevron {
    font-size: 11px;
    color: var(--bh-text-soft);
    transition: transform var(--bh-duration) var(--bh-ease);
}

.bh-accordion-chevron--rotated {
    transform: rotate(180deg);
    color: var(--bh-brand);
}

.bh-drawer-card__children {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.bh-drawer-child-item {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.bh-drawer-child-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    color: var(--bh-slate-600) !important;
    font-family: var(--bh-font-interface);
    font-size: 12.5px;
    font-weight: 550;
    text-decoration: none;
    padding: 5px 8px;
    border-radius: 4px;
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-child-link:hover,
.bh-drawer-child-link:active {
    background: var(--bh-brand-soft);
    color: var(--bh-brand) !important;
    transform: translateX(2px);
}

.bh-drawer-child-text {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.bh-drawer-child-badge {
    padding: 1px 6px;
    background: var(--bh-slate-100);
    color: var(--bh-text-soft);
    border-radius: var(--bh-radius-pill);
    font-size: 9.5px;
    font-weight: 600;
}

.bh-child-chevron {
    font-size: 8.5px;
    color: var(--bh-slate-500);
}

.bh-drawer-grandchild-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    padding-left: var(--bh-space-4);
    margin-top: 2px;
}

.bh-drawer-grandchild-chip {
    padding: 2px var(--bh-space-2);
    background: var(--bh-slate-50);
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-radius-pill);
    color: var(--bh-text-soft) !important;
    font-family: var(--bh-font-interface);
    font-size: 10.5px;
    font-weight: 500;
    text-decoration: none;
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-grandchild-chip:hover,
.bh-drawer-grandchild-chip:active {
    background: var(--bh-brand-soft);
    border-color: var(--bh-brand);
    color: var(--bh-brand) !important;
}

/* Mobile Services List */
.bh-drawer-services-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.bh-drawer-service-row {
    display: flex;
    align-items: center;
    gap: var(--bh-space-3);
    padding: var(--bh-space-3) var(--bh-space-4);
    background: var(--bh-surface);
    border: 1px solid var(--bh-border);
    border-radius: var(--bh-card-radius);
    text-decoration: none;
    transition: all var(--bh-duration) var(--bh-ease);
}

.bh-drawer-service-row:hover,
.bh-drawer-service-row:active {
    border-color: var(--bh-brand);
    box-shadow: var(--bh-shadow-sm);
    background: var(--bh-brand-soft);
}

.bh-service-chevron,
.bh-service-external {
    font-size: 12px;
    color: var(--bh-text-soft);
    margin-left: auto;
}

.bh-drawer-footer {
    padding: var(--bh-space-3) var(--bh-space-5);
    border-top: 1px solid var(--bh-slate-100);
    background: var(--bh-slate-50);
}

.bh-drawer-footer__links {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: var(--bh-space-5);
    flex-wrap: wrap;
}

.bh-drawer-footer__link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--bh-slate-600) !important;
    font-family: var(--bh-font-interface);
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    transition: color var(--bh-duration) var(--bh-ease);
}

.bh-drawer-footer__link:hover {
    color: var(--bh-brand) !important;
}

.bh-drawer-footer__link--deal {
    color: var(--bh-brand) !important;
}

@media (max-width: 991.98px) {
    .bh-drawer-tabs {
        display: flex;
    }
    .bh-drawer-grid {
        grid-template-columns: 1fr;
        gap: 6px;
    }
    .bh-category-drawer {
        width: 86vw !important;
        max-width: 360px !important;
        height: 100vh !important;
        max-height: 100vh !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        bottom: 0 !important;
        margin: 0 !important;
        border: none !important;
        border-radius: 0 var(--bh-radius-lg) var(--bh-radius-lg) 0 !important;
        box-shadow: 6px 0 30px rgba(0, 0, 0, 0.28) !important;
        animation: drawerSlideLeft 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .bh-drawer-container {
        max-height: 100vh;
    }
    .bh-drawer-card {
        padding: 0;
        border: 1px solid var(--bh-border);
        border-radius: var(--bh-radius-sm);
        overflow: hidden;
    }
    .bh-drawer-card__header {
        padding: 10px 14px;
        margin: 0;
        border-bottom: none;
        cursor: pointer;
    }
    .bh-drawer-card--open .bh-drawer-card__header {
        border-bottom: 1px solid var(--bh-slate-100);
        background: var(--bh-slate-50);
    }
    .bh-drawer-card__children {
        padding: 8px 14px 12px;
        background: var(--bh-surface);
    }
    .bh-storefront-shell__main {
        padding-bottom: 72px;
    }
}

@keyframes drawerSlideLeft {
    from {
        transform: translateX(-100%);
    }
    to {
        transform: translateX(0);
    }
}

/* ========================================================================= */
/* 6. GENERAL UTILITIES & MOBILE BOTTOM NAV                                  */
/* ========================================================================= */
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

.bh-storefront-shell__skip {
    position: absolute;
    top: -40px;
    left: 0;
    background: var(--bh-ink);
    color: var(--bh-surface);
    padding: var(--bh-space-2);
    z-index: 100;
    transition: top 0.2s;
}

.bh-storefront-shell__skip:focus {
    top: 0;
}

.bh-storefront-shell__bottom-nav {
    display: none;
}

@media (max-width: 991.98px) {
    .bh-storefront-shell__bottom-nav {
        display: flex;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        height: 60px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-top: 1px solid var(--bh-border);
        z-index: 60;
        justify-content: space-around;
        align-items: center;
        padding: 0 6px;
        box-shadow: 0 -2px 10px rgba(15, 23, 42, 0.06);
    }

    .bh-storefront-shell__bottom-nav a,
    .bh-bottom-nav-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        color: var(--bh-text-soft);
        font-family: var(--bh-font-interface);
        font-size: 11px;
        font-weight: 550;
        text-decoration: none;
        position: relative;
        background: none;
        border: none;
        cursor: pointer;
        padding: 6px var(--bh-space-2);
        min-width: 52px;
        transition: color var(--bh-duration) var(--bh-ease);
    }

    .bh-storefront-shell__bottom-nav a:active,
    .bh-bottom-nav-btn:active {
        transform: scale(0.95);
    }

    .bh-storefront-shell__bottom-nav a i,
    .bh-bottom-nav-btn i {
        font-size: 17px;
    }

    .bh-storefront-shell__bottom-nav a[aria-current="page"] {
        color: var(--bh-brand);
        font-weight: 700;
    }

    .bh-storefront-shell__bottom-nav a[aria-current="page"]::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 22px;
        height: 2.5px;
        background: var(--bh-brand);
        border-radius: 0 0 3px 3px;
    }

    .bh-bottom-cart-wrap {
        position: relative;
        display: inline-flex;
    }

    .bh-storefront-shell__bottom-nav .bh-storefront-shell__badge {
        position: absolute;
        top: -6px;
        right: -8px;
        background: var(--bh-brand);
        color: var(--bh-surface);
        border-radius: var(--bh-radius-pill);
        font-size: 9px;
        font-weight: 700;
        min-width: 15px;
        height: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid var(--bh-surface);
    }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
