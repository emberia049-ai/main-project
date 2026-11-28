<script setup>
import { computed, ref } from 'vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'

defineOptions({ layout: StorefrontLayout })

const props = defineProps({
    product: { type: Object, required: true },
    meta: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    sellerActions: { type: Object, default: null },
    topSellingProducts: { type: Array, default: () => [] },
})

const page = usePage()
const selectedImage = ref(props.product.photos?.[0] || props.product.imageUrl)
const activeTab = ref(props.product.description ? 'description' : (props.product.specifications?.length ? 'specifications' : 'reviews'))
const quickViewProductId = ref(null)
const notice = ref(null)
const queryNotice = ref('')
const actionError = ref('')
const queryLoadError = ref('')
const queryLoading = ref(false)
const reviews = ref([...props.product.reviews])
const queries = ref([...props.product.queries])
const ownQueries = ref([...props.product.ownQueries])
const reviewPagination = ref({ ...props.product.reviewPagination })
const queryPagination = ref({ ...props.product.queryPagination })
const reviewForm = useForm({ product_id: props.product.id, rating: '', comment: '', photos: [] })
const queryForm = useForm({ product: props.product.id, question: '' })
const inquiryForm = useForm({ product: props.product.id, quantity: 1, contact: '', required_date: '' })
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const tabs = computed(() => [
    { id: 'description', label: props.labels.description, show: Boolean(props.product.description) },
    { id: 'specifications', label: props.labels.specifications, show: Boolean(props.product.specifications?.length) },
    { id: 'reviews', label: props.labels.reviews, show: true },
    { id: 'video', label: props.labels.video, show: Boolean(props.product.videoUrl) },
].filter((tab) => tab.show))
const modalLabels = computed(() => ({
    ...(page.props.labels || {}),
    quickView: props.product.name,
    close: page.props.labels?.close || 'Close', loading: 'Loading product…', productImages: props.labels.imageGallery,
    showImage: 'Show image', brand: props.labels.brand, seller: props.labels.soldBy, rating: props.labels.reviews,
    reviews: props.labels.reviews, refundInfo: 'Return information', refundable: 'Refundable', notRefundable: 'Not refundable',
    viewPolicy: 'View policy', recentReviews: props.labels.recentReviews, updatingPrice: 'Updating price…', outOfStock: props.labels.outOfStock,
    variantUnavailable: 'Selected option is unavailable', quickViewUnavailable: 'Product options could not be loaded', chooseOptions: 'Choose valid options and quantity',
    customerForCart: 'Sign in with a customer account to use the cart', cartFailed: 'Could not update the cart', addedToCart: 'Added to cart',
    linkCopied: props.labels.linkCopied, shareFailed: props.labels.shareFailed,
}))

function moveTab(event) {
    if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return
    event.preventDefault()
    const buttons = Array.from(document.querySelectorAll('.bh-product-detail__tabs button'))
    const index = buttons.indexOf(event.currentTarget)
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length
    buttons[next]?.focus()
    buttons[next]?.click()
}

function openReviews(event) {
    event.preventDefault()
    activeTab.value = 'reviews'
    requestAnimationFrame(() => document.getElementById('reviews')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))
}

function submitReview() {
    reviewForm.post(page.props.routes?.reviewsStore, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            notice.value = { type: 'success', message: props.labels.reviewSubmitted }
            reviewForm.reset()
        },
    })
}

function submitQuestion() {
    queryForm.post(page.props.routes?.productQueriesStore, {
        preserveScroll: true,
        onSuccess: () => {
            ownQueries.value.unshift({
                question: queryForm.question,
                answer: props.labels.sellerPending || 'Seller did not respond yet',
                date: new Date().toLocaleString(),
            })
            queryNotice.value = props.labels.questionSubmitted
            queryForm.reset('question')
        },
    })
}

async function loadPage(kind, number) {
    const pageKey = kind === 'review' ? 'review_page' : 'query_page'
    const list = kind === 'review' ? reviews : queries
    const pagination = kind === 'review' ? reviewPagination : queryPagination
    queryLoading.value = true
    actionError.value = ''
    try {
        const url = new URL(window.location.href)
        url.searchParams.delete('page')
        url.searchParams.set(pageKey, String(number))
        url.searchParams.set('type', kind === 'review' ? 'review' : 'query')
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Bighouz-Structured': '1' },
        })
        if (!response.ok) throw new Error('page')
        const result = await response.json()
        list.value = result.items || []
        pagination.value = result.pagination || pagination.value
        url.searchParams.delete('type')
        window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}#${kind === 'review' ? 'reviews' : 'product-queries'}`)
    } catch {
        if (kind === 'review') actionError.value = props.labels.reviewLoadFailed
        else queryLoadError.value = props.labels.questionLoadFailed
    } finally {
        queryLoading.value = false
    }
}

const importUpstream = ref('')
const importStorePrice = ref('')
function moneyOk(value) {
    return /^\d+(\.\d{1,2})?$/.test(String(value ?? '').trim())
}
async function importProduct() {
    if (!moneyOk(importUpstream.value) || !moneyOk(importStorePrice.value)) {
        actionError.value = props.labels.priceInvalid || 'Enter upstream and store prices in rupees, with up to 2 decimals.'
        return
    }
    const body = new FormData()
    const productId = String(props.product.id)
    body.append('_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
    body.append('product_ids[]', productId)
    body.append(`prices[${productId}][upstream]`, importUpstream.value.trim())
    body.append(`prices[${productId}][store]`, importStorePrice.value.trim())
    if (props.product.productSkin) body.append(`skin_codes[${productId}]`, props.product.productSkin)
    actionError.value = ''
    try {
        const response = await fetch(page.props.routes?.productImport, {
            method: 'POST', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body,
        })
        if (!response.ok) throw new Error('import')
        const result = await response.json()
        if (!result.success) throw new Error('import')
        window.location.assign(page.props.routes?.checkout || '/checkout')
    } catch {
        actionError.value = props.labels.importFailed
    }
}

async function addSellerListing() {
    const body = new URLSearchParams({
        _token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        product_id: String(props.product.id), skin_code: props.product.productSkin || '', quantity: '1',
    })
    actionError.value = ''
    try {
        const response = await fetch(page.props.routes?.customCartAdd, {
            method: 'POST', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' }, body,
        })
        if (!response.ok) throw new Error('listing')
        const result = await response.json()
        if (!result.success) throw new Error('listing')
        updateCartCount(Array.isArray(result.cart) ? result.cart.length : 0)
        notice.value = { type: 'success', message: props.labels.listingAdded }
    } catch {
        actionError.value = props.labels.listingFailed || props.labels.importFailed
    }
}

function updateCartCount(count) {
    window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))
}

function submitInquiry() {
    inquiryForm.post(page.props.routes?.productQueriesStore, {
        preserveScroll: true,
        onSuccess: () => {
            queryNotice.value = props.labels.questionSubmitted
            inquiryForm.reset('quantity', 'contact', 'required_date')
        },
    })
}

async function shareProduct() {
    try {
        if (navigator.share) {
            await navigator.share({ title: props.product.name, url: props.meta.url || window.location.href })
            return
        }
        await navigator.clipboard.writeText(props.meta.url || window.location.href)
        notice.value = { type: 'success', message: props.labels.linkCopied }
    } catch (error) {
        if (error?.name !== 'AbortError') notice.value = { type: 'error', message: props.labels.shareFailed }
    }
}
</script>

<template>
    <Head>
        <title>{{ meta.title || product.name }}</title>
        <meta v-if="meta.description" head-key="description" name="description" :content="meta.description">
        <meta v-if="meta.keywords" head-key="keywords" name="keywords" :content="meta.keywords">
        <meta head-key="og:title" property="og:title" :content="meta.title || product.name">
        <meta v-if="meta.description" head-key="og:description" property="og:description" :content="meta.description">
        <meta v-if="meta.image" head-key="og:image" property="og:image" :content="meta.image">
        <meta head-key="og:url" property="og:url" :content="meta.url">
        <meta head-key="og:type" property="og:type" content="product">
        <meta head-key="twitter:card" name="twitter:card" content="summary_large_image">
        <meta head-key="twitter:title" name="twitter:title" :content="meta.title || product.name">
    </Head>

    <section class="bh-product-detail bh-page-shell" aria-labelledby="bh-product-title">
        <nav class="bh-product-detail__breadcrumb" :aria-label="labels.breadcrumb || 'Breadcrumb'">
            <a :href="page.props.routes?.home || '/'">{{ labels.home }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ product.name }}</span>
        </nav>

        <div class="bh-product-detail__hero">
            <section class="bh-product-detail__gallery" :aria-label="labels.imageGallery">
                <div class="bh-product-detail__main-image"><img :src="selectedImage || product.imageUrl" :alt="product.name"></div>
                <div v-if="product.photos?.length > 1" class="bh-product-detail__thumbnails">
                    <button v-for="(photo, index) in product.photos" :key="`${photo}-${index}`" type="button" :aria-label="`${labels.showImage || 'Show image'} ${index + 1}`" :aria-pressed="selectedImage === photo" @click="selectedImage = photo"><img :src="photo" alt="" loading="lazy"></button>
                </div>
            </section>

            <section class="bh-product-detail__summary">
                <p v-if="product.brand" class="bh-product-detail__eyebrow"><a :href="product.brand.href">{{ product.brand.name }}</a></p>
                <h1 id="bh-product-title">{{ product.name }}</h1>
                <p v-if="product.unit" class="bh-product-detail__unit">{{ product.unit }}</p>
                <a class="bh-product-detail__rating" href="#reviews" :aria-label="`${product.rating.toFixed(1)} ${labels.reviews}, ${product.reviewCount}`" @click="openReviews">
                    <span aria-hidden="true">★★★★★</span><strong>{{ product.rating.toFixed(1) }}</strong><span>({{ product.reviewCount }} {{ labels.reviews }})</span>
                </a>
                <div v-if="product.offerType !== 'b2b_inquiry'" class="bh-product-detail__price"><strong>{{ product.price }}</strong><del v-if="product.discountPercent > 0">{{ product.basePrice }}</del><span v-if="product.discountPercent > 0" class="bh-product-detail__discount">{{ product.discountPercent }}% off</span></div>
                <p v-else class="bh-product-detail__intro">{{ labels.b2bInquiryHint }}</p>
                <p v-if="product.shortDescription" class="bh-product-detail__intro">{{ product.shortDescription }}</p>

                <dl class="bh-product-detail__provenance">
                    <div v-if="product.seller"><dt>{{ labels.soldBy }}</dt><dd><a :href="product.seller.href">{{ product.seller.name }}</a></dd></div>
                    <div v-if="product.brand"><dt>{{ labels.brand }}</dt><dd><a :href="product.brand.href">{{ product.brand.name }}</a></dd></div>
                    <div><dt>{{ labels.availability }}</dt><dd :class="product.stock > 0 ? 'is-available' : 'is-unavailable'"><span aria-hidden="true">●</span>{{ product.stock > 0 ? (product.stockVisibility === 'quantity' ? `${product.stock} ${labels.quantity}` : labels.inStock) : labels.outOfStock }}</dd></div>
                    <div v-if="product.refundable !== null"><dt>{{ labels.returnInfo || 'Return information' }}</dt><dd>{{ product.refundable ? labels.refundable || 'Refundable' : labels.notRefundable || 'Not refundable' }}<a :href="page.props.routes?.returns">{{ labels.viewPolicy || 'Policy' }}</a></dd></div>
                </dl>
                <p v-if="product.refundNote" class="bh-product-detail__refund-note">{{ product.refundNote }}</p>

                <a v-if="product.externalUrl" class="bh-product-detail__primary" :href="product.externalUrl" target="_blank" rel="noopener noreferrer">{{ product.externalLabel || labels.externalAction }}</a>
                <div v-else-if="sellerActions && page.props.showCart === false" class="bh-product-detail__seller-actions">
                    <template v-if="sellerActions.canImport && !sellerActions.alreadyImported && sellerActions.canGenerateSkin">
                        <label :for="`bh-import-upstream-${product.id}`" :htmlFor="`bh-import-upstream-${product.id}`">{{ labels.upstreamPrice }}</label>
                        <input :id="`bh-import-upstream-${product.id}`" v-model="importUpstream" inputmode="decimal" autocomplete="off">
                        <label :for="`bh-import-store-${product.id}`" :htmlFor="`bh-import-store-${product.id}`">{{ labels.storePrice }}</label>
                        <input :id="`bh-import-store-${product.id}`" v-model="importStorePrice" inputmode="decimal" autocomplete="off">
                        <button class="bh-product-detail__primary" type="button" @click="importProduct">{{ labels.importProduct }}</button>
                    </template>
                    <button v-else-if="sellerActions.canImport && sellerActions.alreadyImported" class="bh-product-detail__primary" type="button" disabled>{{ labels.alreadyImported }}</button>
                    <button v-else-if="sellerActions.canImport" class="bh-product-detail__primary" type="button" disabled>{{ labels.importUnavailable }}</button>
                    <button v-if="sellerActions.canAddListing" class="bh-product-detail__secondary-action" type="button" @click="addSellerListing">{{ labels.newListing }}</button>
                </div>
                <form v-else-if="product.offerType === 'b2b_inquiry'" class="bh-product-detail__inquiry" @submit.prevent="submitInquiry">
                    <template v-if="page.props.auth?.user">
                        <label for="bh-inquiry-quantity">{{ labels.inquiryQuantity }}</label>
                        <input id="bh-inquiry-quantity" v-model="inquiryForm.quantity" name="quantity" type="number" min="1" required>
                        <label for="bh-inquiry-contact">{{ labels.inquiryContact }}</label>
                        <input id="bh-inquiry-contact" v-model="inquiryForm.contact" name="contact" type="text" maxlength="255" required>
                        <label for="bh-inquiry-date">{{ labels.inquiryRequiredDate }}</label>
                        <input id="bh-inquiry-date" v-model="inquiryForm.required_date" name="required_date" type="date" required>
                        <button class="bh-product-detail__primary" type="submit" :disabled="inquiryForm.processing">{{ labels.sendInquiry }}</button>
                    </template>
                    <a v-else class="bh-product-detail__primary" :href="page.props.routes?.login">{{ labels.sendInquiry }}</a>
                </form>
                <button v-else-if="product.productSkin && page.props.showCart !== false" class="bh-product-detail__primary" type="button" @click="addSellerListing">Add to cart</button>
                <a v-else-if="product.skinQrUrl" class="bh-product-detail__secondary-action" :href="product.skinQrUrl" download>{{ labels.downloadSkinQr }}</a>
                <button v-else-if="page.props.showCart !== false" class="bh-product-detail__primary" type="button" :disabled="product.stock <= 0 && !product.digital" @click="quickViewProductId = product.id">{{ labels.chooseOptions }}</button>
                <p v-else class="bh-product-detail__cart-note">{{ labels.cartAccountRequired || 'Sign in with a customer account to purchase.' }}</p>
                <p v-if="actionError" class="bh-product-detail__form-error" role="alert">{{ actionError }}</p>
                <button class="bh-product-detail__share" type="button" @click="shareProduct">{{ labels.share }}</button>
            </section>
        </div>

        <section class="bh-product-detail__information" aria-label="Product information">
            <div class="bh-product-detail__tabs" :aria-label="labels.technicalDetails">
                <button v-for="tab in tabs" :key="tab.id" :id="`bh-tab-${tab.id}`" type="button" :aria-pressed="activeTab === tab.id" @keydown="moveTab" @click="activeTab = tab.id">{{ tab.label }} <span v-if="tab.id === 'reviews'">({{ product.reviewCount }})</span></button>
            </div>
            <section v-if="activeTab === 'description'" class="bh-product-detail__panel"><h2>{{ labels.description }}</h2><p>{{ product.description }}</p></section>
            <section v-else-if="activeTab === 'specifications'" class="bh-product-detail__panel"><h2>{{ labels.specifications }}</h2><dl class="bh-product-detail__specs"><div v-for="(spec, index) in product.specifications" :key="`${spec.label}-${index}`"><dt>{{ spec.label }}</dt><dd>{{ spec.value }}</dd></div></dl></section>
            <section v-else-if="activeTab === 'reviews'" id="reviews" class="bh-product-detail__panel" tabindex="0">
                <div class="bh-product-detail__review-heading"><div><h2>{{ labels.reviews }}</h2><p>{{ product.reviewCount }} {{ labels.reviews }}</p></div></div>
                <p v-if="product.existingReview && !product.existingReview.status" class="bh-product-detail__review-note" role="status">{{ labels.reviewPending }}</p>
                <p v-if="!product.canReview && page.props.auth?.user?.user_type === 'customer' && !product.hasReviewed" class="bh-product-detail__review-note">{{ labels.reviewPurchaseRequired }}</p>
                <form v-if="product.canReview && !product.hasReviewed" class="bh-product-detail__review-form" @submit.prevent="submitReview">
                    <h3>{{ labels.writeReview }}</h3>
                    <fieldset><legend>{{ labels.yourRating }}</legend><label v-for="rating in 5" :key="rating"><input v-model="reviewForm.rating" type="radio" name="rating" :value="rating" required><span aria-hidden="true">{{ rating }}★</span><span class="bh-visually-hidden">{{ rating }} of 5</span></label></fieldset>
                    <p v-if="reviewForm.errors.rating" class="bh-product-detail__form-error" role="alert">{{ reviewForm.errors.rating }}</p>
                    <label for="bh-review-comment">{{ labels.yourReview }}</label>
                    <textarea id="bh-review-comment" v-model="reviewForm.comment" name="comment" rows="4" maxlength="5000" required></textarea>
                    <p v-if="reviewForm.errors.comment" class="bh-product-detail__form-error" role="alert">{{ reviewForm.errors.comment }}</p>
                    <label for="bh-review-photos">{{ labels.reviewPhotos }}</label>
                    <input id="bh-review-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple @change="reviewForm.photos = Array.from($event.target.files || []).slice(0, 5)">
                    <small>{{ labels.reviewPhotoHelp }}</small>
                    <p v-if="reviewForm.errors.photos || reviewForm.errors['photos.0']" class="bh-product-detail__form-error" role="alert">{{ reviewForm.errors.photos || reviewForm.errors['photos.0'] }}</p>
                    <button class="bh-product-detail__primary" type="submit" :disabled="reviewForm.processing">{{ reviewForm.processing ? labels.submitting : labels.submitReview }}</button>
                </form>
                <p v-if="product.hasReviewed && product.existingReview?.status" class="bh-product-detail__review-note">{{ labels.reviewAlreadySubmitted }}</p>
                <div v-if="page.props.auth?.user?.user_type !== 'customer' && !page.props.auth?.user" class="bh-product-detail__review-note"><a :href="page.props.routes?.login">{{ labels.loginToReview }}</a></div>
                <article v-for="(review, index) in reviews" :key="`${review.reviewer}-${review.date}-${index}`" class="bh-product-detail__review"><div class="bh-product-detail__review-author"><img :src="review.reviewerImage" alt="" loading="lazy"><div><strong>{{ review.reviewer }}</strong><span>{{ review.rating }}/5 · {{ review.date }}</span></div></div><p>{{ review.comment }}</p><p v-if="review.variation" class="bh-product-detail__review-variation">{{ labels.variation }} {{ review.variation }}</p><div v-if="review.photos?.length" class="bh-product-detail__review-photos"><a v-for="(photo, photoIndex) in review.photos" :key="`${photo}-${photoIndex}`" :href="photo" target="_blank" rel="noopener noreferrer"><img :src="photo" :alt="`${labels.reviewPhotos} ${photoIndex + 1}`" loading="lazy"></a></div></article>
                <p v-if="!reviews.length" class="bh-product-detail__empty">{{ labels.noReviews }}</p>
                <p v-if="actionError" class="bh-product-detail__form-error" role="alert">{{ actionError }}</p>
                <nav v-if="reviewPagination.lastPage > 1" class="bh-product-detail__pagination" :aria-label="labels.reviewPages || 'Review pages'"><button v-if="reviewPagination.currentPage > 1" type="button" @click="loadPage('review', reviewPagination.currentPage - 1)">{{ labels.previous }}</button><button v-for="number in reviewPagination.lastPage" :key="number" type="button" :aria-current="number === reviewPagination.currentPage ? 'page' : undefined" :disabled="queryLoading" @click="loadPage('review', number)">{{ number }}</button><button v-if="reviewPagination.currentPage < reviewPagination.lastPage" type="button" @click="loadPage('review', reviewPagination.currentPage + 1)">{{ labels.next }}</button></nav>
            </section>
            <section v-else class="bh-product-detail__panel"><h2>{{ labels.video }}</h2><a :href="product.videoUrl" target="_blank" rel="noopener noreferrer">{{ labels.openVideo || 'Open product video' }}</a></section>
        </section>
        <section v-if="product.queryEnabled" id="product-queries" class="bh-product-detail__information bh-product-detail__queries" aria-labelledby="bh-product-queries-title">
            <header><h2 id="bh-product-queries-title">{{ labels.queries }}</h2><p>{{ queryPagination.total }}</p></header>
            <form v-if="page.props.auth?.user" class="bh-product-detail__query-form" @submit.prevent="submitQuestion">
                <label for="bh-product-question">{{ labels.askQuestion }}</label>
                <textarea id="bh-product-question" v-model="queryForm.question" name="question" rows="3" maxlength="2000" :placeholder="labels.questionPlaceholder" required></textarea>
                <p v-if="queryForm.errors.question" class="bh-product-detail__form-error" role="alert">{{ queryForm.errors.question }}</p>
                <button class="bh-product-detail__secondary-action" type="submit" :disabled="queryForm.processing">{{ labels.submitQuestion }}</button>
            </form>
            <p v-else class="bh-product-detail__query-login">{{ labels.queryLogin }} <a :href="page.props.routes?.login">{{ page.props.labels?.login }}</a> · <a :href="page.props.routes?.register">{{ page.props.labels?.register }}</a></p>
            <p v-if="queryNotice" role="status" class="bh-product-detail__review-note">{{ queryNotice }}</p>
            <section v-if="ownQueries.length" class="bh-product-detail__own-queries" aria-labelledby="bh-own-queries-title"><h3 id="bh-own-queries-title">{{ labels.myQuestions }}</h3><article v-for="(query, index) in ownQueries" :key="`${query.date}-${index}`"><strong>Q</strong><div><p>{{ query.question }}</p><small>{{ query.date }}</small><p><b>A</b> {{ query.answer }}</p></div></article></section>
            <h3>{{ labels.otherQuestions }}</h3>
            <p v-if="queryLoading" role="status">{{ labels.loading }}</p>
            <article v-for="(query, index) in queries" :key="`${query.date}-${index}`" class="bh-product-detail__query-item"><span aria-hidden="true">Q</span><div><p>{{ query.question }}</p><small>{{ query.asker }} · {{ query.date }}</small><p><b>A</b> {{ query.answer }} <small>· {{ query.seller }}</small></p></div></article>
            <p v-if="!queries.length" class="bh-product-detail__empty">{{ labels.noQuestions }}</p>
            <p v-if="queryLoadError" class="bh-product-detail__form-error" role="alert">{{ queryLoadError }}</p>
            <nav v-if="queryPagination.lastPage > 1" class="bh-product-detail__pagination" :aria-label="labels.questionPages"><button v-if="queryPagination.currentPage > 1" type="button" :disabled="queryLoading" @click="loadPage('query', queryPagination.currentPage - 1)">{{ labels.previous }}</button><button v-for="number in queryPagination.lastPage" :key="number" type="button" :aria-current="number === queryPagination.currentPage ? 'page' : undefined" :disabled="queryLoading" @click="loadPage('query', number)">{{ number }}</button><button v-if="queryPagination.currentPage < queryPagination.lastPage" type="button" :disabled="queryLoading" @click="loadPage('query', queryPagination.currentPage + 1)">{{ labels.next }}</button></nav>
        </section>
        <section v-if="topSellingProducts.length" class="bh-product-detail__recommendations" aria-labelledby="bh-top-selling-title">
            <header><p>{{ labels.recommendationEyebrow || 'From this seller' }}</p><h2 id="bh-top-selling-title">{{ labels.topSellingProducts }}</h2></header>
            <div class="bh-product-detail__recommendation-grid">
                <ProductCard v-for="item in topSellingProducts" :key="item.id" :product="item" :routes="page.props.routes || {}" :labels="labels" :user="page.props.auth?.user || null" :csrf-token="csrfToken" @quick-view="quickViewProductId = $event" @notice="notice = $event" />
            </div>
        </section>
        <p v-if="notice" class="bh-product-detail__notice" :class="`bh-product-detail__notice--${notice.type}`" role="status" aria-live="polite">{{ notice.message }}</p>
        <QuickViewDialog :product-id="quickViewProductId" :routes="page.props.routes || {}" :labels="modalLabels" @close="quickViewProductId = null" @cart-added="updateCartCount" />
    </section>
</template>
