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

onMounted(() => {
    window.addEventListener('bighouz:cart-count', updateCartCount)
    document.addEventListener('pointerdown', closeSearchOnOutside)
})
onBeforeUnmount(() => {
    window.removeEventListener('bighouz:cart-count', updateCartCount)
    document.removeEventListener('pointerdown', closeSearchOnOutside)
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
    if (!event.target.closest('.bh-storefront-shell__search, .bh-storefront-shell__mobile-search')) closeSearchSuggestions()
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

        <!-- Professional Storefront Utility Top Bar -->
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

        <header class="bh-storefront-shell__header">
            <div class="bh-storefront-shell__bar">
                <button class="bh-storefront-shell__menu" type="button" :aria-label="labels.allCategories || 'Open all categories'" @click="openCategoryDialog">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
                </button>
                <a class="bh-storefront-shell__brand" :href="routes.home || '/'"><img v-if="logoUrl" :src="logoUrl" :alt="appName"><span v-else class="bh-storefront-shell__brand-mark" aria-hidden="true">B</span></a>
                <form class="bh-storefront-shell__search" :action="routes.search || '/shop'" method="GET" role="search" @submit="closeSearchSuggestions">
                    <label class="bh-visually-hidden" for="bh-header-search">{{ labels.search || 'Search products' }}</label>
                    <input id="bh-header-search" type="search" name="keyword" :value="searchKeyword" :placeholder="labels.search || 'Search products, brands, models or SKUs'" autocomplete="off" aria-controls="bh-header-search-suggestions" :aria-expanded="searchSuggestionsOpen" @input="handleSearchInput" @focus="searchKeyword && handleSearchInput({ target: $event.target })" @keydown.esc.prevent="closeSearchSuggestions">
                    <button type="submit" :aria-label="labels.searchButton || 'Search'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
                    <SearchSuggestions id="bh-header-search-suggestions" :open="searchSuggestionsOpen" :loading="searchSuggestionsLoading" :failed="searchSuggestionsFailed" :results="searchSuggestions" :labels="labels" @navigate="closeSearchSuggestions" />
                </form>
                <div class="bh-storefront-shell__tools">
                    <details class="bh-storefront-shell__account">
                        <summary><img v-if="user?.avatarUrl" :src="user.avatarUrl" alt=""><span v-else aria-hidden="true">♙</span><span>{{ user?.name ? `${labels.myAccount || 'My Account'} · ${user.name.split(' ')[0]}` : (labels.account || 'Account') }}</span></summary>
                        <div class="bh-storefront-shell__account-menu">
                            <template v-if="user">
                                <a :href="user.accountUrl">{{ labels.myAccount || 'My Account' }}</a>
                                <a :href="routes.orders">{{ labels.orders || 'Orders' }}</a>
                                <form method="post" :action="routes.logout"><input type="hidden" name="_token" :value="csrfToken"><button type="submit">{{ labels.logout || 'Log Out' }}</button></form>
                            </template>
                            <template v-else>
                                <a :href="routes.login">{{ labels.login || 'Login' }}</a>
                                <a :href="routes.register">{{ labels.register || 'Register' }}</a>
                            </template>
                        </div>
                    </details>
                    <NotificationDrawer v-if="user" endpoint="/notifications/drawer" mark-read-endpoint="/notifications/mark-all-read" all-notifications-url="/all-notifications" />
                    <a class="bh-storefront-shell__tool" :href="routes.wishlist" :aria-label="labels.wishlist || 'Wishlist'"><span aria-hidden="true">♡</span><span>{{ labels.wishlist || 'Wishlist' }}</span></a>
                    <a v-if="$page.props.showCart !== false" class="bh-storefront-shell__tool bh-storefront-shell__cart" :href="routes.cart" :aria-label="labels.cart || 'Cart'">
                        <span aria-hidden="true">▱</span><span>{{ labels.cart || 'Cart' }}</span><b v-if="cartCount" class="bh-storefront-shell__badge">{{ cartCount }}</b>
                    </a>
                </div>
            </div>
            <nav class="bh-storefront-shell__primary" aria-label="Primary navigation">
                <div class="bh-storefront-shell__primary-inner">
                    <button type="button" @click="openCategoryDialog"><span aria-hidden="true">☰</span>{{ labels.allCategories || 'All Categories' }}</button>
                    <a v-for="category in $page.props.navigationCategories || []" :key="category.id" :href="category.href">{{ category.name }}</a>
                    <a :href="routes.brands">{{ labels.brands || 'Brands' }}</a>
                    <a :href="routes.deals">{{ labels.deals || 'Deals' }}</a>
                </div>
            </nav>

            <div class="bh-storefront-shell__mobile-top">
                <button class="bh-storefront-shell__menu" type="button" :aria-label="labels.allCategories || 'Open all categories'" @click="openCategoryDialog"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg></button>
                <a class="bh-storefront-shell__brand" :href="routes.home || '/'"><img v-if="logoUrl" :src="logoUrl" :alt="appName"><span v-else class="bh-storefront-shell__brand-mark" aria-hidden="true">B</span></a>
                <a class="bh-storefront-shell__mobile-account" :href="user?.accountUrl || routes.login" :aria-label="labels.myAccount || 'My account'">♙</a>
            </div>
            <form class="bh-storefront-shell__mobile-search" :action="routes.search || '/shop'" method="GET" role="search" @submit="closeSearchSuggestions">
                <label class="bh-visually-hidden" for="bh-mobile-search">{{ labels.search || 'Search products' }}</label>
                <input id="bh-mobile-search" type="search" name="keyword" :value="searchKeyword" :placeholder="labels.search || 'Search products'" autocomplete="off" aria-controls="bh-mobile-search-suggestions" :aria-expanded="searchSuggestionsOpen" @input="handleSearchInput" @focus="searchKeyword && handleSearchInput({ target: $event.target })" @keydown.esc.prevent="closeSearchSuggestions">
                <button type="submit" :aria-label="labels.searchButton || 'Search'">⌕</button>
                <SearchSuggestions id="bh-mobile-search-suggestions" :open="searchSuggestionsOpen" :loading="searchSuggestionsLoading" :failed="searchSuggestionsFailed" :results="searchSuggestions" :labels="labels" @navigate="closeSearchSuggestions" />
            </form>
            <dialog ref="categoryDialog" class="bh-storefront-shell__category-dialog" aria-labelledby="bh-storefront-category-dialog-title" @click="closeDialogOnBackdrop">
                <div class="bh-storefront-shell__dialog-head"><h2 id="bh-storefront-category-dialog-title">{{ labels.allCategories || 'All Categories' }}</h2><button type="button" :aria-label="labels.close || 'Close'" @click="closeCategoryDialog">×</button></div>
                <ul><li v-for="category in $page.props.navigationCategoryTree || []" :key="category.id"><a :href="category.href" @click="closeCategoryDialog">{{ category.name }}</a><ul v-if="category.children?.length"><li v-for="child in category.children" :key="child.id"><a :href="child.href" @click="closeCategoryDialog">{{ child.name }}</a><ul v-if="child.children?.length"><li v-for="grandchild in child.children" :key="grandchild.id"><a :href="grandchild.href" @click="closeCategoryDialog">{{ grandchild.name }}</a></li></ul></li></ul></li></ul>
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
            <a :href="routes.home" :aria-current="currentPath === '/' ? 'page' : undefined"><span aria-hidden="true">⌂</span>{{ labels.home || 'Home' }}</a>
            <Link :href="routes.categories" :aria-current="currentPath === '/categories' ? 'page' : undefined"><span aria-hidden="true">▦</span>{{ labels.categories || 'Categories' }}</Link>
            <a v-if="$page.props.showCart !== false" :href="routes.cart"><span aria-hidden="true">▱</span>{{ labels.cart || 'Cart' }}<b v-if="cartCount" class="bh-storefront-shell__badge">{{ cartCount }}</b></a>
            <a :href="user?.accountUrl || routes.login"><span aria-hidden="true">♙</span>{{ labels.account || 'Account' }}</a>
        </nav>
    </div>
</template>

<style scoped>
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
</style>
