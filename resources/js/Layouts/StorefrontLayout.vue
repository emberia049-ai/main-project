<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import SearchSuggestions from '../components/catalog/SearchSuggestions.vue'
import NotificationDrawer from '../Components/NotificationDrawer.vue'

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

// Logical department order for Solar & Electrical marketplace
const preferredCategoryOrder = [
    'solar panels',
    'inverters',
    'batteries',
    'vfd',
    'wire and cables',
    'wire & cables',
    'electrical accessories',
    'led lights',
    'tools and hardware',
    'pv structure',
]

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
    })
})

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

onMounted(() => {
    window.addEventListener('bighouz:cart-count', updateCartCount)
    document.addEventListener('pointerdown', closeSearchOnOutside)
    document.addEventListener('pointerdown', closeAccountOnOutside)
    window.addEventListener('scroll', handleScroll, { passive: true })
    handleScroll()
})

onBeforeUnmount(() => {
    window.removeEventListener('bighouz:cart-count', updateCartCount)
    document.removeEventListener('pointerdown', closeSearchOnOutside)
    document.removeEventListener('pointerdown', closeAccountOnOutside)
    window.removeEventListener('scroll', handleScroll)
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

function openCategoryDialog() {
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
                <!-- Location indicator -->
                <a class="bh-utility-bar__location" :href="routes.search || '/shop'">
                    <span class="bh-util-icon-glow">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    </span>
                    <span>{{ labels.deliveryLocation || 'Deliver to Pakistan' }}</span>
                </a>

                <!-- Utility Actions -->
                <nav class="nsd-topbar-util bh-utility-bar__links" :aria-label="labels.utilityNavigation || 'Utility navigation'">
                    <!-- Live Helpline -->
                    <a href="tel:+923333120595" class="bh-utility-bar__link bh-utility-bar__phone">
                        <span class="bh-live-indicator" aria-hidden="true">
                            <span class="bh-live-dot"></span>
                        </span>
                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        <span>{{ labels.helpline || 'Helpline' }}: <strong>+92 333 3120595</strong></span>
                    </a>

                    <!-- Track Order -->
                    <a :href="routes.trackOrder" class="bh-utility-bar__link">
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        <span>{{ labels.trackOrder || 'Track Order' }}</span>
                    </a>

                    <!-- Currency Pill -->
                    <div class="nsd-region-pill bh-utility-bar__currency">
                        <span>{{ app.currency || 'PKR (Rs.)' }}</span>
                    </div>

                    <!-- Become a Seller Pill -->
                    <a :href="routes.sellerJoin" class="nsd-seller-badge bh-utility-bar__seller">
                        <i class="fa-solid fa-store" aria-hidden="true"></i>
                        <span>{{ labels.becomeSeller || 'Become a Seller' }}</span>
                    </a>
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
                            <img v-if="logoUrl" :src="logoUrl" :alt="appName" class="bh-header-logo-img">
                            <span v-else class="bh-brand-mark">
                                <span class="bh-brand-amp">&amp;</span>
                                <span class="bh-brand-text">
                                    <strong>BIGHOUZ</strong>
                                    <small>House of Brands</small>
                                </span>
                            </span>
                        </a>
                    </div>

                    <!-- Interactive Live Search Bar -->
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
                                :placeholder="labels.search || 'Search products, brands, models or SKUs...'"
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

                            <!-- Berry Submit Button with Hover Glow -->
                            <button type="submit" class="bh-header-search__submit" :aria-label="labels.searchButton || 'Search'">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            </button>

                            <!-- Live Autocomplete Panel -->
                            <SearchSuggestions
                                id="bh-header-search-suggestions"
                                :open="searchSuggestionsOpen"
                                :loading="searchSuggestionsLoading"
                                :failed="searchSuggestionsFailed"
                                :results="searchSuggestions"
                                :labels="labels"
                                @navigate="closeSearchSuggestions"
                            />
                        </form>
                    </div>

                    <!-- Header Tools (Account, Notification Drawer, Wishlist, Cart) -->
                    <div class="bh-site-header__tools">
                        <div class="bh-site-header__tools-inner">
                            <!-- Account Dropdown with Avatar/Greeting -->
                            <details ref="accountDetails" class="bh-header-account">
                                <summary class="bh-header-tool bh-header-tool--account">
                                    <span v-if="user?.avatarUrl" class="bh-header-avatar-wrap">
                                        <img :src="user.avatarUrl" :alt="user.name" class="bh-header-avatar">
                                    </span>
                                    <span v-else class="bh-tool-icon-box">
                                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                                    </span>
                                    <div class="bh-header-user-text">
                                        <span class="bh-user-greeting">{{ user ? 'Hello,' : 'Welcome,' }}</span>
                                        <span class="bh-user-title">
                                            <strong>{{ user?.name ? user.name.split(' ')[0] : (labels.account || 'Account') }}</strong>
                                            <i class="fa-solid fa-chevron-down bh-chevron" aria-hidden="true"></i>
                                        </span>
                                    </div>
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

                            <!-- Notification Drawer -->
                            <NotificationDrawer
                                v-if="user"
                                endpoint="/notifications/drawer"
                                mark-read-endpoint="/notifications/mark-all-read"
                                all-notifications-url="/all-notifications"
                            />

                            <!-- Wishlist Tool -->
                            <a class="bh-header-tool" :href="routes.wishlist" :aria-label="labels.wishlist || 'Wishlist'">
                                <span class="bh-tool-icon-box">
                                    <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                </span>
                                <span class="bh-header-tool__text">{{ labels.wishlist || 'Wishlist' }}</span>
                            </a>

                            <!-- Cart Tool with Spring Bounce Animation -->
                            <a
                                v-if="$page.props.showCart !== false"
                                class="bh-header-tool bh-header-action"
                                :class="{ 'bh-cart-pop': cartBump }"
                                :href="routes.cart"
                                :aria-label="labels.cart || 'Cart'"
                            >
                                <span class="bh-header-cart-icon-wrap">
                                    <span class="bh-tool-icon-box bh-tool-icon-box--cart">
                                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                                    </span>
                                    <b v-if="cartCount" class="nsd-header-action-badge">{{ cartCount }}</b>
                                </span>
                                <span class="bh-header-tool__text">{{ labels.cart || 'Cart' }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mobile Top Bar (< 992px) -->
            <div class="bh-storefront-shell__mobile-top">
                <button
                    class="bh-storefront-shell__menu"
                    type="button"
                    :aria-label="labels.allCategories || 'Open all categories'"
                    @click="openCategoryDialog"
                >
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <a class="bh-storefront-shell__brand" :href="routes.home || '/'">
                    <img v-if="logoUrl" :src="logoUrl" :alt="appName">
                    <span v-else class="bh-brand-mark"><span class="bh-brand-amp">&amp;</span> {{ appName }}</span>
                </a>
                <div class="bh-mobile-top-tools">
                    <a :href="routes.wishlist" class="bh-mobile-top-icon" :aria-label="labels.wishlist || 'Wishlist'">
                        <i class="fa-regular fa-heart" aria-hidden="true"></i>
                    </a>
                    <a v-if="$page.props.showCart !== false" :href="routes.cart" class="bh-mobile-top-icon bh-mobile-cart-icon" :aria-label="labels.cart || 'Cart'">
                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                        <b v-if="cartCount" class="nsd-header-action-badge">{{ cartCount }}</b>
                    </a>
                    <a class="bh-storefront-shell__mobile-account bh-mobile-top-icon" :href="user?.accountUrl || routes.login" :aria-label="labels.myAccount || 'My account'">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <!-- Mobile Dedicated Search Bar -->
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
                    :placeholder="labels.search || 'Search products, brands, SKUs...'"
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
                <SearchSuggestions
                    id="bh-mobile-search-suggestions"
                    :open="searchSuggestionsOpen"
                    :loading="searchSuggestionsLoading"
                    :failed="searchSuggestionsFailed"
                    :results="searchSuggestions"
                    :labels="labels"
                    @navigate="closeSearchSuggestions"
                />
            </form>

            <!-- Mobile Horizontal Swipeable Category Chips Strip -->
            <div class="bh-mobile-category-strip" role="navigation" aria-label="Quick Departments">
                <div class="bh-mobile-category-strip__inner">
                    <!-- Deals Flash Chip -->
                    <a :href="routes.deals" class="bh-mobile-chip bh-mobile-chip--deal">
                        <i class="fa-solid fa-bolt bh-deal-pulse-fast" aria-hidden="true"></i>
                        <span>{{ labels.deals || 'Deals' }}</span>
                    </a>
                    <!-- Ordered Department Chips -->
                    <a
                        v-for="category in orderedCategories"
                        :key="category.id"
                        :href="category.href"
                        class="bh-mobile-chip"
                    >
                        {{ category.name }}
                    </a>
                    <!-- Brands Chip -->
                    <a :href="routes.brands" class="bh-mobile-chip bh-mobile-chip--brands">
                        {{ labels.brands || 'Brands' }}
                    </a>
                </div>
            </div>

            <!-- Slide-Out Category & Utility Drawer Hub -->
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

                    <!-- Drawer Utility Touch Rows -->
                    <div class="bh-drawer-quick-hub">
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
                    <div class="bh-drawer-body">
                        <div class="bh-drawer-body__title">
                            <i class="fa-solid fa-layer-group"></i>
                            <span>Marketplace Departments</span>
                        </div>
                        <div class="bh-drawer-grid">
                            <div
                                v-for="category in $page.props.navigationCategoryTree || []"
                                :key="category.id"
                                class="bh-drawer-card"
                            >
                                <div class="bh-drawer-card__header">
                                    <a :href="category.href" class="bh-drawer-card__title" @click="closeCategoryDialog">
                                        <i class="fa-solid fa-folder-open bh-folder-icon" aria-hidden="true"></i>
                                        <span>{{ category.name }}</span>
                                    </a>
                                    <span v-if="category.children?.length" class="bh-drawer-count-badge">
                                        {{ category.children.length }}
                                    </span>
                                </div>

                                <!-- Child Categories -->
                                <div v-if="category.children?.length" class="bh-drawer-card__children">
                                    <div
                                        v-for="child in category.children"
                                        :key="child.id"
                                        class="bh-drawer-child-item"
                                    >
                                        <a :href="child.href" class="bh-drawer-child-link" @click="closeCategoryDialog">
                                            <i class="fa-solid fa-chevron-right bh-child-chevron" aria-hidden="true"></i>
                                            <span>{{ child.name }}</span>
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
        </header>

        <!-- ========================================================================= -->
        <!-- TIER 3: Modern Glassmorphic Sticky Navbar                                 -->
        <!-- ========================================================================= -->
        <nav
            class="bh-primary-nav bh-storefront-shell__primary"
            :class="{ 'bh-primary-nav--sticky': true, 'bh-primary-nav--scrolled': isScrolled }"
            aria-label="Primary navigation"
        >
            <div class="bh-header-shell bh-primary-nav__inner bh-storefront-shell__primary-inner">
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
                        <!-- Logically Ordered Categories -->
                        <li v-for="category in orderedCategories" :key="category.id">
                            <a :href="category.href" class="bh-nav-link">
                                <span>{{ category.name }}</span>
                            </a>
                        </li>

                        <!-- Brands Showcase Link -->
                        <li class="bh-primary-nav__utility">
                            <a :href="routes.brands" class="bh-nav-link bh-nav-link--brand">
                                <span>{{ labels.brands || 'Brands' }}</span>
                            </a>
                        </li>

                        <!-- Dedicated Flash Deals Highlight Pill with Pulsing Beacon -->
                        <li class="bh-primary-nav__deal">
                            <a :href="routes.deals" class="bh-nav-deal-pill">
                                <span class="bh-deal-beacon" aria-hidden="true">
                                    <span class="bh-deal-beacon__dot"></span>
                                </span>
                                <i class="fa-solid fa-bolt bh-deal-bolt" aria-hidden="true"></i>
                                <span>{{ labels.deals || 'Deals' }}</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Sticky Quick Actions (Reveals only on scroll) -->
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
        </nav>

        <!-- Main Content Slot -->
        <main id="main-content" class="bh-storefront-shell__main" tabindex="-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="bh-storefront-shell__footer">
            <nav aria-label="Footer navigation">
                <a :href="routes.home">{{ labels.home || 'Home' }}</a>
                <Link :href="routes.categories">{{ labels.categories || 'Categories' }}</Link>
                <a :href="routes.brands">{{ labels.brands || 'Brands' }}</a>
                <a :href="routes.terms">{{ labels.terms || 'Terms and conditions' }}</a>
                <a :href="routes.returns">{{ labels.returns || 'Return policy' }}</a>
                <a :href="routes.support">{{ labels.support || 'Support policy' }}</a>
                <a :href="routes.privacy">{{ labels.privacy || 'Privacy policy' }}</a>
            </nav>
        </footer>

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
/* CSS VARIABLES & DESIGN TOKENS                                             */
/* ========================================================================= */
:root {
    --bh-navy: #13263c;
    --bh-navy-dark: #0b1726;
    --bh-berry: #a91560;
    --bh-berry-bright: #be185d;
    --bh-berry-deep: #881337;
    --bh-slate: #1e293b;
    --bh-muted: #64748b;
    --bh-border: #e2e8f0;
    --bh-canvas: #f8fafc;
}

/* ========================================================================= */
/* GLOBAL SHELL ALIGNMENT (1320px STRICT CONTRACT)                           */
/* ========================================================================= */
.bh-header-shell {
    width: min(1320px, calc(100% - 64px));
    margin-inline: auto;
}

/* Focus Dimming Backdrop Overlay */
.bh-search-backdrop {
    position: fixed;
    inset: 0;
    z-index: 18;
    background: rgba(11, 23, 38, 0.45);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

/* ========================================================================= */
/* 1. TIER 1: PRECISION UTILITY BAR                                          */
/* ========================================================================= */
.bh-utility-bar {
    background: #13263c !important;
    color: rgba(255, 255, 255, 0.92);
    font-size: 11.5px;
    letter-spacing: 0.01em;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    position: relative;
    z-index: 22;
}

.bh-utility-bar__inner {
    min-height: 34px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.bh-utility-bar__location {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: rgba(255, 255, 255, 0.92) !important;
    text-decoration: none;
    font-weight: 550;
    transition: color 0.18s ease;
}

.bh-utility-bar__location:hover {
    color: #ffffff !important;
}

.bh-util-icon-glow {
    display: inline-flex;
    color: #f472b6;
    font-size: 11px;
    filter: drop-shadow(0 0 4px rgba(244, 114, 182, 0.45));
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
    gap: 7px;
    color: rgba(255, 255, 255, 0.85) !important;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.18s ease;
}

.bh-utility-bar__link:hover {
    color: #ffffff !important;
}

.bh-utility-bar__phone {
    color: #ffffff !important;
}

.bh-utility-bar__phone i {
    color: #818cf8;
    font-size: 11px;
}

/* Live Status Pulse Dot */
.bh-live-indicator {
    position: relative;
    width: 6px;
    height: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.bh-live-dot {
    width: 6px;
    height: 6px;
    background: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 6px #10b981;
    animation: livePulse 2s infinite;
}

@keyframes livePulse {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1.1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.bh-utility-bar__currency {
    display: inline-flex;
    align-items: center;
    padding: 2px 10px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.92) !important;
    letter-spacing: 0.02em;
}

.bh-utility-bar__seller {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 12px;
    background: rgba(169, 21, 96, 0.25);
    border: 1px solid rgba(169, 21, 96, 0.5);
    border-radius: 9999px;
    color: #ffd2e7 !important;
    font-size: 11px;
    font-weight: 650;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 2px 6px rgba(169, 21, 96, 0.2);
}

.bh-utility-bar__seller:hover {
    background: rgba(169, 21, 96, 0.45);
    color: #ffffff !important;
    border-color: rgba(169, 21, 96, 0.8);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(169, 21, 96, 0.35);
}

@media (max-width: 900px) {
    .bh-utility-bar {
        display: none !important;
    }
}

/* ========================================================================= */
/* 2. TIER 2: BRAND EXPERIENCE HEADER                                        */
/* ========================================================================= */
.bh-site-header {
    background: #ffffff !important;
    border-bottom: 1px solid #e5e7eb;
    position: relative;
    z-index: 25;
}

.bh-site-header__main {
    display: grid;
    grid-template-columns: 200px minmax(0, 1fr) auto;
    align-items: center;
    gap: 32px;
    min-height: 76px;
}

/* Brand Logo */
.bh-site-header__brand {
    display: flex;
    align-items: center;
    min-width: 0;
}

.bh-site-header__logo {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
    min-height: 48px;
}

.bh-header-logo-img {
    width: auto;
    max-width: 175px;
    max-height: 48px;
    object-fit: contain;
}

.bh-brand-mark {
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.bh-brand-amp {
    font-size: 27px;
    font-weight: 800;
    color: #a91560;
    line-height: 1;
}

.bh-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
}

.bh-brand-text strong {
    font-size: 19px;
    font-weight: 900;
    letter-spacing: -0.02em;
    color: #13263c;
}

.bh-brand-text small {
    font-size: 9px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: #64748b;
}

/* Interactive Search Bar */
.bh-site-header__search {
    position: relative;
    min-width: 0;
}

.bh-header-search {
    box-sizing: border-box;
    position: relative;
    display: grid;
    grid-template-columns: 46px minmax(0, 1fr) auto 52px;
    align-items: center;
    width: 100%;
    height: 46px;
    margin: 0;
    padding: 0;
    border: 1.5px solid #d8dee4;
    border-radius: 8px;
    background: #f8fafc;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 20;
}

.bh-header-search--focused {
    border-color: #a91560 !important;
    background: #ffffff !important;
    box-shadow: 0 0 0 4px rgba(169, 21, 96, 0.14), 0 8px 24px -4px rgba(19, 38, 60, 0.1) !important;
}

.bh-header-search__lead {
    display: grid;
    place-items: center;
    color: #64748b;
    font-size: 15px;
}

.bh-header-search__input {
    width: 100%;
    height: 100%;
    border: none;
    background: transparent;
    outline: none;
    padding: 0 8px 0 0;
    color: #13263c;
    font-size: 13.5px;
    font-family: inherit;
}

.bh-header-search__input::placeholder {
    color: #94a3b8;
    transition: color 0.18s ease;
}

.bh-header-search--focused .bh-header-search__input::placeholder {
    color: #cbd5e1;
}

.bh-header-search__clear {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: none;
    background: #e2e8f0;
    color: #64748b;
    font-size: 12px;
    display: grid;
    place-items: center;
    cursor: pointer;
    margin-right: 8px;
    transition: all 0.18s ease;
}

.bh-header-search__clear:hover {
    background: #cbd5e1;
    color: #1e293b;
}

.bh-header-search__submit {
    display: grid;
    place-items: center;
    width: 52px;
    height: 46px;
    margin: -1.5px;
    border: none;
    border-radius: 0 7px 7px 0;
    background: linear-gradient(135deg, #a91560 0%, #8c104f 100%);
    color: #ffffff;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.bh-header-search__submit:hover {
    background: linear-gradient(135deg, #be185d 0%, #a91560 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.35);
}

/* Tools (Account, Notification Drawer, Wishlist, Cart) */
.bh-site-header__tools {
    min-width: 0;
}

.bh-site-header__tools-inner {
    display: flex;
    align-items: center;
    gap: 20px;
}

.bh-header-tool {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: #13263c !important;
    text-decoration: none;
    font-weight: 600;
    font-size: 13px;
    padding: 6px 4px;
    cursor: pointer;
    transition: color 0.18s ease;
    user-select: none;
}

.bh-header-tool:hover {
    color: #a91560 !important;
}

.bh-tool-icon-box {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #1e293b;
    display: grid;
    place-items: center;
    font-size: 16px;
    transition: all 0.2s ease;
}

.bh-header-tool:hover .bh-tool-icon-box {
    border-color: rgba(169, 21, 96, 0.25);
    background: #fdf2f8;
    color: #a91560;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(169, 21, 96, 0.12);
}

/* Account Details Menu */
.bh-header-account {
    position: relative;
}

.bh-header-tool--account {
    list-style: none;
}

.bh-header-tool--account::-webkit-details-marker {
    display: none;
}

.bh-header-avatar-wrap {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    overflow: hidden;
    border: 1.5px solid #cbd5e1;
    display: inline-flex;
}

.bh-header-avatar {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.bh-header-user-text {
    display: flex;
    flex-direction: column;
    text-align: left;
    line-height: 1.2;
}

.bh-user-greeting {
    font-size: 10.5px;
    font-weight: 500;
    color: #64748b;
}

.bh-user-title {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 13px;
    font-weight: 700;
    color: #13263c;
}

.bh-chevron {
    font-size: 9.5px;
    color: #94a3b8;
    transition: transform 0.2s ease;
}

details[open] .bh-chevron {
    transform: rotate(180deg);
}

.bh-header-account-menu {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    min-width: 210px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.14), 0 8px 10px -6px rgba(15, 23, 42, 0.08);
    padding: 8px 6px;
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 3px;
    animation: fadeIn 0.18s ease-out;
}

.bh-account-user-info {
    padding: 6px 12px 8px;
    display: flex;
    flex-direction: column;
}

.bh-account-user-info strong {
    font-size: 13px;
    color: #13263c;
}

.bh-account-user-info small {
    font-size: 11px;
    color: #64748b;
}

.bh-account-menu-divider {
    height: 1px;
    background: #e2e8f0;
    margin: 4px 6px;
}

.bh-account-menu-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 6px;
    color: #334155;
    font-size: 13px;
    font-weight: 550;
    text-decoration: none;
    transition: background 0.15s, color 0.15s;
}

.bh-account-menu-item i {
    font-size: 14px;
    color: #64748b;
    width: 16px;
    text-align: center;
}

.bh-account-menu-item:hover {
    background: #fdf2f8;
    color: #a91560;
}

.bh-account-menu-item:hover i {
    color: #a91560;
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
    background: #fef2f2;
    color: #dc2626;
}

.bh-logout-btn:hover i {
    color: #dc2626;
}

/* Cart Tool & Badges */
.bh-header-cart-icon-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
}

.bh-tool-icon-box--cart {
    background: #ffffff;
}

.nsd-header-action-badge {
    position: absolute;
    top: -6px;
    right: -7px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    background: #a91560;
    color: #ffffff;
    border-radius: 9999px;
    font-size: 10px;
    font-weight: 750;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 5px rgba(169, 21, 96, 0.35);
}

/* Spring Bounce on Cart Update */
.bh-cart-pop .nsd-header-action-badge {
    animation: badgePop 0.38s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes badgePop {
    0% { transform: scale(1); }
    50% { transform: scale(1.4); }
    100% { transform: scale(1); }
}

/* ========================================================================= */
/* 3. TIER 3: MODERN GLASSMORPHIC STICKY NAVBAR                              */
/* ========================================================================= */
.bh-primary-nav {
    position: sticky;
    top: 0;
    z-index: 40;
    width: 100%;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(14px) saturate(180%);
    -webkit-backdrop-filter: blur(14px) saturate(180%);
    border-top: 1px solid rgba(237, 242, 247, 0.9);
    border-bottom: 1px solid rgba(226, 232, 240, 0.9);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 2px 10px rgba(19, 38, 60, 0.03);
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.bh-primary-nav--scrolled {
    background: rgba(255, 255, 255, 0.88) !important;
    backdrop-filter: blur(16px) saturate(200%) !important;
    -webkit-backdrop-filter: blur(16px) saturate(200%) !important;
    border-bottom-color: rgba(203, 213, 225, 0.75) !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95), 0 8px 24px -4px rgba(19, 38, 60, 0.1), 0 2px 6px -1px rgba(19, 38, 60, 0.05) !important;
}

.bh-primary-nav__inner {
    display: flex;
    align-items: center;
    gap: 16px;
    min-height: 48px;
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
    padding-right: 12px;
    border-right: 1.5px solid #e2e8f0;
}

.bh-sticky-brand__amp {
    font-size: 21px;
    font-weight: 800;
    color: #a91560;
    line-height: 1;
}

.bh-sticky-brand__name {
    font-size: 15px;
    font-weight: 900;
    color: #13263c;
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

/* High-Gloss Berry "All Categories" Button */
.bh-nav-categories {
    position: relative;
    overflow: hidden;
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-height: 38px;
    padding: 0 18px;
    border: none;
    border-radius: 7px;
    background: linear-gradient(135deg, #be185d 0%, #a91560 55%, #881337 100%);
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.45), inset 0 -1px 2px rgba(0, 0, 0, 0.2), 0 4px 14px rgba(169, 21, 96, 0.28);
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Specular Light-Beam Sweep Animation */
.bh-nav-categories::before {
    content: '';
    position: absolute;
    top: 0;
    left: -120%;
    width: 60%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
    transform: skewX(-25deg);
    transition: left 0.65s ease;
}

.bh-nav-categories:hover {
    background: linear-gradient(135deg, #d91b72 0%, #be185d 50%, #a91560 100%);
    box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.65), 0 6px 18px rgba(169, 21, 96, 0.38);
    transform: translateY(-1px);
}

.bh-nav-categories:hover::before {
    left: 170%;
}

.bh-nav-categories:active {
    transform: translateY(0);
}

.bh-nav-cat-chevron {
    font-size: 10px;
    opacity: 0.85;
}

/* Department Links Track */
.bh-primary-nav__track {
    flex: 1;
    min-width: 0;
    overflow-x: auto;
    scrollbar-width: none;
    -ms-overflow-style: none;
    mask-image: linear-gradient(90deg, black calc(100% - 24px), transparent 100%);
    -webkit-mask-image: linear-gradient(90deg, black calc(100% - 24px), transparent 100%);
}

.bh-primary-nav__track::-webkit-scrollbar {
    display: none;
}

.bh-primary-nav__list {
    display: flex;
    align-items: center;
    gap: 4px;
    list-style: none;
    margin: 0;
    padding: 0;
    white-space: nowrap;
}

.bh-primary-nav__list li {
    flex: 0 0 auto;
}

.bh-nav-link {
    display: inline-flex;
    align-items: center;
    min-height: 34px;
    padding: 6px 11px;
    border-radius: 7px;
    border: 1px solid transparent;
    color: #1e293b;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
}

.bh-nav-link:hover {
    color: #a91560;
    background: rgba(169, 21, 96, 0.06);
    border-color: rgba(169, 21, 96, 0.14);
    box-shadow: 0 2px 6px rgba(169, 21, 96, 0.08);
    transform: translateY(-1px);
}

.bh-nav-link--brand {
    font-weight: 650;
    color: #334155;
}

/* Flash Deals Capsule Pill with Pulsing Beacon */
.bh-nav-deal-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 32px;
    padding: 4px 14px;
    border-radius: 9999px;
    background: linear-gradient(135deg, rgba(225, 29, 72, 0.09) 0%, rgba(169, 21, 96, 0.12) 100%);
    border: 1px solid rgba(225, 29, 72, 0.24);
    color: #e11d48 !important;
    font-size: 12.5px;
    font-weight: 750;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(225, 29, 72, 0.1);
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    margin-left: 4px;
}

.bh-nav-deal-pill:hover {
    background: linear-gradient(135deg, #e11d48 0%, #a91560 100%);
    color: #ffffff !important;
    border-color: transparent;
    box-shadow: 0 4px 16px rgba(225, 29, 72, 0.35);
    transform: translateY(-1px);
}

.bh-deal-bolt {
    font-size: 11.5px;
    color: #e11d48;
    transition: color 0.18s ease;
}

.bh-nav-deal-pill:hover .bh-deal-bolt {
    color: #ffffff;
}

.bh-deal-beacon {
    position: relative;
    width: 6px;
    height: 6px;
    display: inline-flex;
}

.bh-deal-beacon__dot {
    width: 6px;
    height: 6px;
    background: #e11d48;
    border-radius: 50%;
    animation: beaconPulse 1.8s infinite;
}

.bh-nav-deal-pill:hover .bh-deal-beacon__dot {
    background: #ffffff;
}

@keyframes beaconPulse {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.7); }
    70% { transform: scale(1.15); box-shadow: 0 0 0 6px rgba(225, 29, 72, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); }
}

/* Sticky Quick Actions */
.bh-sticky-actions {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 8px;
}

.bh-sticky-action-btn {
    position: relative;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #13263c;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.18s ease;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
}

.bh-sticky-action-btn:hover {
    border-color: #a91560;
    color: #a91560;
    background: #fdf2f8;
    transform: translateY(-1px);
}

.bh-sticky-cart-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    background: #a91560;
    color: #ffffff;
    border-radius: 9999px;
    font-size: 9.5px;
    font-weight: 750;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ffffff;
}

/* ========================================================================= */
/* 4. MOBILE & RESPONSIVE SUITE (< 992px)                                    */
/* ========================================================================= */
.bh-mobile-category-strip {
    display: none;
}

@media (max-width: 991.98px) {
    .bh-site-header__main,
    .bh-primary-nav {
        display: none !important;
    }

    /* Sticky Mobile Top App Bar */
    .bh-storefront-shell__mobile-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 16px;
        background: #ffffff;
        border-bottom: 1px solid #e5e7eb;
    }

    .bh-storefront-shell__menu {
        width: 38px;
        height: 38px;
        border: none;
        background: #f1f5f9;
        color: #13263c;
        border-radius: 8px;
        display: grid;
        place-items: center;
        font-size: 16px;
        cursor: pointer;
    }

    .bh-storefront-shell__brand img {
        max-height: 36px;
        width: auto;
    }

    .bh-mobile-top-tools {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .bh-mobile-top-icon {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        color: #1e293b;
        font-size: 16px;
        text-decoration: none;
        background: #f8fafc;
        border: 1px solid #edf2f7;
    }

    .bh-mobile-cart-icon {
        position: relative;
    }

    /* Dedicated Mobile Search Bar */
    .bh-storefront-shell__mobile-search {
        display: flex;
        align-items: center;
        padding: 8px 16px 6px;
        background: #ffffff;
        position: relative;
    }

    .bh-mobile-search__icon {
        position: absolute;
        left: 28px;
        color: #64748b;
        font-size: 13.5px;
        pointer-events: none;
    }

    .bh-storefront-shell__mobile-search input {
        flex: 1;
        height: 42px;
        border: 1.5px solid #d8dee4;
        border-radius: 8px 0 0 8px;
        padding: 0 10px 0 36px;
        font-size: 13px;
        outline: none;
        background: #f8fafc;
        color: #13263c;
    }

    .bh-storefront-shell__mobile-search input:focus {
        border-color: #a91560;
        background: #ffffff;
    }

    .bh-mobile-search__clear {
        position: absolute;
        right: 68px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: none;
        background: #e2e8f0;
        color: #64748b;
        font-size: 11px;
        display: grid;
        place-items: center;
    }

    .bh-mobile-search__submit {
        width: 48px;
        height: 42px;
        background: #a91560;
        color: #ffffff;
        border: none;
        border-radius: 0 8px 8px 0;
        display: grid;
        place-items: center;
        font-size: 15px;
    }

    /* Swipeable Horizontal Category Chips Strip */
    .bh-mobile-category-strip {
        display: block;
        background: #ffffff;
        border-bottom: 1px solid #edf2f7;
        padding: 6px 12px 10px;
        overflow-x: auto;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }

    .bh-mobile-category-strip::-webkit-scrollbar {
        display: none;
    }

    .bh-mobile-category-strip__inner {
        display: flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .bh-mobile-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
    }

    .bh-mobile-chip--deal {
        background: linear-gradient(135deg, rgba(225, 29, 72, 0.12) 0%, rgba(169, 21, 96, 0.18) 100%);
        border-color: rgba(225, 29, 72, 0.3);
        color: #e11d48;
        font-weight: 750;
    }

    .bh-deal-pulse-fast {
        font-size: 11px;
        color: #e11d48;
    }

    .bh-mobile-chip--brands {
        border-color: #cbd5e1;
    }
}

@media (min-width: 992px) {
    .bh-storefront-shell__mobile-top,
    .bh-storefront-shell__mobile-search,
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
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 25px 50px -12px rgba(19, 38, 60, 0.25), 0 10px 20px -5px rgba(0, 0, 0, 0.08);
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
    padding: 16px 20px;
    border-bottom: 1px solid #edf2f7;
    background: #f8fafc;
}

.bh-drawer-head__user {
    display: flex;
    align-items: center;
    gap: 12px;
}

.bh-drawer-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    overflow: hidden;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    display: grid;
    place-items: center;
    color: #64748b;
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
    font-size: 14.5px;
    color: #13263c;
}

.bh-drawer-email {
    font-size: 11px;
    color: #64748b;
}

.bh-drawer-guest-links {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    margin-top: 2px;
}

.bh-drawer-guest-links a {
    color: #a91560;
    font-weight: 650;
    text-decoration: none;
}

.bh-drawer-close-btn {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #64748b;
    display: grid;
    place-items: center;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.18s ease;
}

.bh-drawer-close-btn:hover {
    background: #f1f5f9;
    color: #13263c;
    border-color: #cbd5e1;
    transform: rotate(90deg);
}

/* Quick Hub Touch Rows in Drawer */
.bh-drawer-quick-hub {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    padding: 12px 18px;
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
}

.bh-drawer-hub-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.18s ease;
}

.bh-drawer-hub-row:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
}

.bh-hub-icon {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    background: #f8fafc;
    color: #1e293b;
    display: grid;
    place-items: center;
    font-size: 13px;
    flex: 0 0 30px;
}

.bh-hub-icon--phone {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
}

.bh-hub-icon--seller {
    background: rgba(169, 21, 96, 0.12);
    color: #a91560;
}

.bh-hub-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
    line-height: 1.15;
}

.bh-hub-info small {
    font-size: 9.5px;
    color: #64748b;
    font-weight: 500;
}

.bh-hub-info strong {
    font-size: 11.5px;
    color: #13263c;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.bh-drawer-body {
    padding: 18px 20px;
    overflow-y: auto;
    scrollbar-width: thin;
    flex: 1;
}

.bh-drawer-body__title {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
    font-size: 13.5px;
    font-weight: 750;
    color: #13263c;
}

.bh-drawer-body__title i {
    color: #a91560;
}

.bh-drawer-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 14px;
}

.bh-drawer-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px;
    background: #ffffff;
    transition: all 0.2s ease;
}

.bh-drawer-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}

.bh-drawer-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 6px;
    padding-bottom: 6px;
    border-bottom: 1px solid #f1f5f9;
}

.bh-drawer-card__title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #13263c !important;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    transition: color 0.15s ease;
}

.bh-drawer-card__title:hover {
    color: #a91560 !important;
}

.bh-folder-icon {
    font-size: 13px;
    color: #a91560;
}

.bh-drawer-count-badge {
    padding: 2px 7px;
    background: #f1f5f9;
    color: #64748b;
    border-radius: 9999px;
    font-size: 10.5px;
    font-weight: 650;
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
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #475569 !important;
    font-size: 12px;
    font-weight: 550;
    text-decoration: none;
    padding: 3px 6px;
    border-radius: 4px;
    transition: all 0.15s ease;
}

.bh-drawer-child-link:hover {
    background: #fdf2f8;
    color: #a91560 !important;
}

.bh-child-chevron {
    font-size: 8.5px;
    color: #94a3b8;
}

.bh-drawer-grandchild-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    padding-left: 16px;
    margin-top: 2px;
}

.bh-drawer-grandchild-chip {
    padding: 2px 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    color: #64748b !important;
    font-size: 10.5px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.15s ease;
}

.bh-drawer-grandchild-chip:hover {
    background: #fdf2f8;
    border-color: #fbcfe8;
    color: #a91560 !important;
}

.bh-drawer-footer {
    padding: 12px 20px;
    border-top: 1px solid #edf2f7;
    background: #f8fafc;
}

.bh-drawer-footer__links {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 20px;
    flex-wrap: wrap;
}

.bh-drawer-footer__link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #475569 !important;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    transition: color 0.15s ease;
}

.bh-drawer-footer__link:hover {
    color: #a91560 !important;
}

.bh-drawer-footer__link--deal {
    color: #e11d48 !important;
}

@media (max-width: 991.98px) {
    .bh-drawer-grid {
        grid-template-columns: 1fr;
    }
    .bh-drawer-quick-hub {
        grid-template-columns: 1fr;
        gap: 6px;
    }
    .bh-category-drawer {
        width: 100vw;
        max-width: 100vw;
        height: 100vh;
        max-height: 100vh;
        border-radius: 0;
        margin: 0;
    }
    .bh-drawer-container {
        max-height: 100vh;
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
    background: #13263c;
    color: white;
    padding: 8px;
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
        background: #ffffff;
        border-top: 1px solid #e5e7eb;
        z-index: 50;
        justify-content: space-around;
        padding: 6px 0;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
    }

    .bh-storefront-shell__bottom-nav a,
    .bh-bottom-nav-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
        color: #64748b;
        font-size: 11px;
        text-decoration: none;
        position: relative;
        background: none;
        border: none;
        cursor: pointer;
        font-family: inherit;
    }

    .bh-storefront-shell__bottom-nav a i,
    .bh-bottom-nav-btn i {
        font-size: 17px;
    }

    .bh-storefront-shell__bottom-nav a[aria-current="page"] {
        color: #a91560;
    }

    .bh-bottom-cart-wrap {
        position: relative;
        display: inline-flex;
    }

    .bh-storefront-shell__bottom-nav .bh-storefront-shell__badge {
        position: absolute;
        top: -6px;
        right: -8px;
        background: #a91560;
        color: white;
        border-radius: 9999px;
        font-size: 9px;
        font-weight: 700;
        min-width: 15px;
        height: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid #ffffff;
    }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
