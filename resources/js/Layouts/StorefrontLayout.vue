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
const categoryDialog = ref(null)
const accountDetails = ref(null)
const cartCount = ref(Number(page.props.cartCount || 0))
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const searchSuggestions = ref({ keywords: [], categories: [], products: [], shops: [] })
const searchSuggestionsOpen = ref(false)
const searchSuggestionsLoading = ref(false)
const searchSuggestionsFailed = ref(false)
let searchTimer = null
let searchController = null

function updateCartCount(event) {
    cartCount.value = Number(event.detail || 0)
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
})

onBeforeUnmount(() => {
    window.removeEventListener('bighouz:cart-count', updateCartCount)
    document.removeEventListener('pointerdown', closeSearchOnOutside)
    document.removeEventListener('pointerdown', closeAccountOnOutside)
    closeSearchSuggestions()
})

watch(() => page.props.cartCount, (count) => { cartCount.value = Number(count || 0) })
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

        <!-- 1. Top Utility Bar -->
        <div class="bh-utility-bar nsd-topbar bh-storefront-shell__utility">
            <div class="bh-header-shell bh-utility-bar__inner bh-storefront-shell__utility-inner">
                <a class="bh-utility-bar__location" :href="routes.search || '/shop'">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span>{{ labels.deliveryLocation || 'Deliver to Pakistan' }}</span>
                </a>
                <nav class="nsd-topbar-util bh-utility-bar__links" :aria-label="labels.utilityNavigation || 'Utility navigation'">
                    <a href="tel:+923333120595" class="bh-utility-bar__link bh-utility-bar__phone">
                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        <span>{{ labels.helpline || 'Helpline' }}: +92 333 3120595</span>
                    </a>
                    <a :href="routes.trackOrder" class="bh-utility-bar__link">
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        <span>{{ labels.trackOrder || 'Track Order' }}</span>
                    </a>
                    <div class="nsd-region-pill bh-utility-bar__currency">
                        <span>{{ app.currency || 'PKR (Rs.)' }}</span>
                    </div>
                    <a :href="routes.sellerJoin" class="nsd-seller-badge bh-utility-bar__seller">
                        <i class="fa-solid fa-store" aria-hidden="true"></i>
                        <span>{{ labels.becomeSeller || 'Become a Seller' }}</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- 2. Brand Header Bar & Primary Navigation -->
        <header class="bh-site-header bh-storefront-shell__header">
            <div class="bh-header-shell bh-site-header__inner">
                <!-- Desktop Main Header Row -->
                <div class="bh-site-header__main">
                    <!-- Brand Logo -->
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

                    <!-- Live Search Bar -->
                    <div class="bh-site-header__search">
                        <form class="bh-header-search" :action="routes.search || '/shop'" method="GET" role="search" @submit="closeSearchSuggestions">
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
                                @focus="searchKeyword && handleSearchInput({ target: $event.target })"
                                @keydown.esc.prevent="closeSearchSuggestions"
                            >
                            <button type="submit" class="bh-header-search__submit" :aria-label="labels.searchButton || 'Search'">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            </button>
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

                    <!-- Right Tools: Account, Notifications, Wishlist, Cart -->
                    <div class="bh-site-header__tools">
                        <div class="bh-site-header__tools-inner">
                            <!-- Account Dropdown -->
                            <details ref="accountDetails" class="bh-header-account">
                                <summary class="bh-header-tool bh-header-tool--account">
                                    <span v-if="user?.avatarUrl" class="bh-header-avatar-wrap">
                                        <img :src="user.avatarUrl" :alt="user.name" class="bh-header-avatar">
                                    </span>
                                    <i v-else class="fa-regular fa-user bh-header-tool__icon" aria-hidden="true"></i>
                                    <span class="bh-header-tool__text">
                                        {{ user?.name ? `${labels.myAccount || 'Account'} · ${user.name.split(' ')[0]}` : (labels.account || 'Account') }}
                                    </span>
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

                            <!-- Notification Drawer -->
                            <NotificationDrawer
                                v-if="user"
                                endpoint="/notifications/drawer"
                                mark-read-endpoint="/notifications/mark-all-read"
                                all-notifications-url="/all-notifications"
                            />

                            <!-- Wishlist -->
                            <a class="bh-header-tool" :href="routes.wishlist" :aria-label="labels.wishlist || 'Wishlist'">
                                <i class="fa-regular fa-heart bh-header-tool__icon" aria-hidden="true"></i>
                                <span class="bh-header-tool__text">{{ labels.wishlist || 'Wishlist' }}</span>
                            </a>

                            <!-- Cart -->
                            <a v-if="$page.props.showCart !== false" class="bh-header-tool bh-header-action" :href="routes.cart" :aria-label="labels.cart || 'Cart'">
                                <span class="bh-header-cart-icon-wrap">
                                    <i class="fa-solid fa-cart-shopping bh-header-tool__icon" aria-hidden="true"></i>
                                    <b v-if="cartCount" class="nsd-header-action-badge">{{ cartCount }}</b>
                                </span>
                                <span class="bh-header-tool__text">{{ labels.cart || 'Cart' }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Primary Navigation -->
                <nav class="bh-primary-nav bh-storefront-shell__primary" aria-label="Primary navigation">
                    <div class="bh-primary-nav__inner bh-storefront-shell__primary-inner">
                        <button type="button" class="bh-nav-categories" @click="openCategoryDialog">
                            <i class="fa-solid fa-bars" aria-hidden="true"></i>
                            <span>{{ labels.allCategories || 'All Categories' }}</span>
                        </button>
                        <ul class="bh-primary-nav__list">
                            <li v-for="category in $page.props.navigationCategories || []" :key="category.id">
                                <a :href="category.href">{{ category.name }}</a>
                            </li>
                            <li class="bh-primary-nav__utility"><a :href="routes.brands">{{ labels.brands || 'Brands' }}</a></li>
                            <li class="bh-primary-nav__deal"><a :href="routes.deals">{{ labels.deals || 'Deals' }}</a></li>
                        </ul>
                    </div>
                </nav>
            </div>

            <!-- Mobile Top & Search -->
            <div class="bh-storefront-shell__mobile-top">
                <button class="bh-storefront-shell__menu" type="button" :aria-label="labels.allCategories || 'Open all categories'" @click="openCategoryDialog">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <a class="bh-storefront-shell__brand" :href="routes.home || '/'">
                    <img v-if="logoUrl" :src="logoUrl" :alt="appName">
                    <span v-else class="bh-brand-mark"><span class="bh-brand-amp">&amp;</span> {{ appName }}</span>
                </a>
                <a class="bh-storefront-shell__mobile-account" :href="user?.accountUrl || routes.login" :aria-label="labels.myAccount || 'My account'">
                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                </a>
            </div>
            <form class="bh-storefront-shell__mobile-search" :action="routes.search || '/shop'" method="GET" role="search" @submit="closeSearchSuggestions">
                <label class="bh-visually-hidden" for="bh-mobile-search">{{ labels.search || 'Search products' }}</label>
                <input id="bh-mobile-search" type="search" name="keyword" :value="searchKeyword" :placeholder="labels.search || 'Search products'" autocomplete="off" aria-controls="bh-mobile-search-suggestions" :aria-expanded="searchSuggestionsOpen" @input="handleSearchInput" @focus="searchKeyword && handleSearchInput({ target: $event.target })" @keydown.esc.prevent="closeSearchSuggestions">
                <button type="submit" :aria-label="labels.searchButton || 'Search'"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                <SearchSuggestions id="bh-mobile-search-suggestions" :open="searchSuggestionsOpen" :loading="searchSuggestionsLoading" :failed="searchSuggestionsFailed" :results="searchSuggestions" :labels="labels" @navigate="closeSearchSuggestions" />
            </form>
            <dialog ref="categoryDialog" class="bh-storefront-shell__category-dialog" aria-labelledby="bh-storefront-category-dialog-title" @click="closeDialogOnBackdrop">
                <div class="bh-storefront-shell__dialog-head">
                    <h2 id="bh-storefront-category-dialog-title">{{ labels.allCategories || 'All Categories' }}</h2>
                    <button type="button" :aria-label="labels.close || 'Close'" @click="closeCategoryDialog">×</button>
                </div>
                <ul>
                    <li v-for="category in $page.props.navigationCategoryTree || []" :key="category.id">
                        <a :href="category.href" @click="closeCategoryDialog">{{ category.name }}</a>
                        <ul v-if="category.children?.length">
                            <li v-for="child in category.children" :key="child.id">
                                <a :href="child.href" @click="closeCategoryDialog">{{ child.name }}</a>
                                <ul v-if="child.children?.length">
                                    <li v-for="grandchild in child.children" :key="grandchild.id">
                                        <a :href="grandchild.href" @click="closeCategoryDialog">{{ grandchild.name }}</a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ul>
            </dialog>
        </header>

        <main id="main-content" class="bh-storefront-shell__main" tabindex="-1">
            <slot />
        </main>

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

        <nav class="bh-storefront-shell__bottom-nav" aria-label="Mobile navigation">
            <a :href="routes.home" :aria-current="currentPath === '/' ? 'page' : undefined">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>{{ labels.home || 'Home' }}</span>
            </a>
            <Link :href="routes.categories" :aria-current="currentPath === '/categories' ? 'page' : undefined">
                <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                <span>{{ labels.categories || 'Categories' }}</span>
            </Link>
            <a v-if="$page.props.showCart !== false" :href="routes.cart">
                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                <span>{{ labels.cart || 'Cart' }}</span>
                <b v-if="cartCount" class="bh-storefront-shell__badge">{{ cartCount }}</b>
            </a>
            <a :href="user?.accountUrl || routes.login">
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <span>{{ labels.account || 'Account' }}</span>
            </a>
        </nav>
    </div>
</template>

<style scoped>
/* 1. Utility Bar */
.bh-utility-bar {
    background: #13263c !important;
    color: rgba(255, 255, 255, 0.9);
    font-size: 11.5px;
    letter-spacing: 0.01em;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
}
.bh-utility-bar__inner {
    min-height: 33px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.bh-utility-bar__location {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: rgba(255, 255, 255, 0.92) !important;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.18s ease;
}
.bh-utility-bar__location:hover {
    color: #ffffff !important;
}
.bh-utility-bar__location i {
    color: #a91560;
    font-size: 11px;
}
.bh-utility-bar__links {
    display: flex;
    align-items: center;
    gap: 16px;
    white-space: nowrap;
}
.bh-utility-bar__link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: rgba(255, 255, 255, 0.82) !important;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.18s ease;
}
.bh-utility-bar__link:hover {
    color: #ffffff !important;
}
.bh-utility-bar__phone i {
    color: #818cf8;
    font-size: 11px;
}
.bh-utility-bar__currency {
    display: inline-flex;
    align-items: center;
    padding: 2px 10px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.88) !important;
    letter-spacing: 0.02em;
}
.bh-utility-bar__seller {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 11px;
    background: rgba(169, 21, 96, 0.22);
    border: 1px solid rgba(169, 21, 96, 0.45);
    border-radius: 9999px;
    color: #ffd2e7 !important;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}
.bh-utility-bar__seller:hover {
    background: rgba(169, 21, 96, 0.4);
    color: #ffffff !important;
    border-color: rgba(169, 21, 96, 0.7);
    transform: translateY(-1px);
}
@media (max-width: 900px) {
    .bh-utility-bar {
        display: none !important;
    }
}

/* 2. Brand Site Header */
.bh-site-header {
    background: #ffffff !important;
    border-bottom: 1px solid #e5e7eb;
    position: relative;
    z-index: 25;
}
.bh-header-shell {
    width: min(1320px, calc(100% - 64px));
    margin-inline: auto;
}
.bh-site-header__main {
    display: grid;
    grid-template-columns: 190px minmax(0, 1fr) auto;
    align-items: center;
    gap: 32px;
    min-height: 76px;
}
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
    font-size: 26px;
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

/* Live Search Input & Berry Action Button */
.bh-site-header__search {
    position: relative;
    min-width: 0;
}
.bh-header-search {
    box-sizing: border-box;
    position: relative;
    display: grid;
    grid-template-columns: 44px minmax(0, 1fr) 52px;
    align-items: center;
    width: 100%;
    height: 46px;
    margin: 0;
    padding: 0;
    border: 1.5px solid #d8dee4;
    border-radius: 8px;
    background: #f8fafc;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.bh-header-search:focus-within {
    border-color: #a91560;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(169, 21, 96, 0.12);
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
    padding: 0 12px 0 0;
    color: #13263c;
    font-size: 13.5px;
    font-family: inherit;
}
.bh-header-search__input::placeholder {
    color: #94a3b8;
}
.bh-header-search__submit {
    display: grid;
    place-items: center;
    width: 52px;
    height: 46px;
    margin: -1px;
    border: none;
    border-radius: 0 7px 7px 0;
    background: linear-gradient(135deg, #a91560 0%, #8c104f 100%);
    color: #ffffff;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.18s ease;
}
.bh-header-search__submit:hover {
    background: linear-gradient(135deg, #bd186c 0%, #a91560 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

/* Tools (Account, Notification Drawer, Wishlist, Cart) */
.bh-site-header__tools {
    min-width: 0;
}
.bh-site-header__tools-inner {
    display: flex;
    align-items: center;
    gap: 22px;
}
.bh-header-tool {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #13263c !important;
    text-decoration: none;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: color 0.18s ease;
    user-select: none;
}
.bh-header-tool:hover {
    color: #a91560 !important;
}
.bh-header-tool__icon {
    font-size: 18px;
    color: #13263c;
    transition: color 0.18s ease;
}
.bh-header-tool:hover .bh-header-tool__icon {
    color: #a91560;
}
.bh-header-tool__text {
    font-size: 13px;
    font-weight: 600;
    letter-spacing: -0.01em;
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
    width: 28px;
    height: 28px;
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
.bh-chevron {
    font-size: 10px;
    color: #94a3b8;
    margin-left: 2px;
    transition: transform 0.2s ease;
}
details[open] .bh-chevron {
    transform: rotate(180deg);
}
.bh-header-account-menu {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    min-width: 200px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12), 0 8px 10px -6px rgba(15, 23, 42, 0.08);
    padding: 8px 6px;
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 3px;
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
    font-weight: 500;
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

/* Cart Tool & Badge */
.bh-header-cart-icon-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
}
.nsd-header-action-badge {
    position: absolute;
    top: -8px;
    right: -10px;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    background: #a91560;
    color: #ffffff;
    border-radius: 9999px;
    font-size: 10px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 4px rgba(169, 21, 96, 0.25);
}

/* Primary Navigation in Header */
.bh-primary-nav {
    border-top: 1px solid #edf2f7;
}
.bh-primary-nav__inner {
    display: flex;
    align-items: center;
    gap: 20px;
    min-height: 52px;
}
.bh-nav-categories {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-height: 40px;
    padding: 0 18px;
    border: none;
    border-radius: 6px;
    background: linear-gradient(135deg, #a91560 0%, #8c104f 100%);
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.32), 0 4px 12px rgba(169, 21, 96, 0.2);
    transition: background 0.2s;
}
.bh-nav-categories:hover {
    background: linear-gradient(135deg, #bd186c 0%, #a91560 100%);
}
.bh-primary-nav__list {
    display: flex;
    align-items: center;
    gap: 20px;
    list-style: none;
    margin: 0;
    padding: 0;
    overflow-x: auto;
    scrollbar-width: thin;
    flex: 1;
}
.bh-primary-nav__list li {
    flex: 0 0 auto;
}
.bh-primary-nav__list a {
    display: flex;
    align-items: center;
    min-height: 40px;
    color: #13263c;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: color 0.15s ease;
}
.bh-primary-nav__list a:hover,
.bh-primary-nav__deal a {
    color: #a91560;
}
.bh-primary-nav__deal a {
    font-weight: 700;
}

/* Mobile & Responsive Rules */
@media (max-width: 991.98px) {
    .bh-site-header__main,
    .bh-primary-nav {
        display: none !important;
    }
}
@media (min-width: 992px) {
    .bh-storefront-shell__mobile-top,
    .bh-storefront-shell__mobile-search {
        display: none !important;
    }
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
    }
    .bh-storefront-shell__bottom-nav a {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
        color: #64748b;
        font-size: 11px;
        text-decoration: none;
        position: relative;
    }
    .bh-storefront-shell__bottom-nav a i {
        font-size: 18px;
    }
    .bh-storefront-shell__bottom-nav a[aria-current="page"] {
        color: #a91560;
    }
    .bh-storefront-shell__mobile-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 16px;
        background: #ffffff;
    }
    .bh-storefront-shell__mobile-search {
        display: flex;
        padding: 0 16px 10px;
        position: relative;
    }
    .bh-storefront-shell__mobile-search input {
        flex: 1;
        height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: 6px 0 0 6px;
        padding: 0 12px;
        font-size: 13px;
        outline: none;
    }
    .bh-storefront-shell__mobile-search button {
        width: 44px;
        height: 40px;
        background: #a91560;
        color: #ffffff;
        border: none;
        border-radius: 0 6px 6px 0;
        display: grid;
        place-items: center;
    }
}
</style>
