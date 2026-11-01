<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import SellerLayout from '../../../Layouts/SellerLayout.vue'
import ImageAssetPicker from '../../../Components/Seller/ImageAssetPicker.vue'

defineOptions({ layout: SellerLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: '' }, sellerContext: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true }, shop: { type: Object, required: true },
    imageUrls: { type: Object, default: () => ({}) }, features: { type: Object, default: () => ({}) },
    mapApiKey: { type: String, default: '' }, mapDefaults: { type: Object, default: () => ({ latitude: -33.8688, longitude: 151.2195 }) },
    labels: { type: Object, default: () => ({}) },
})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const notice = computed(() => page.props.flash?.success || page.props.flash?.error || '')
const shop = reactive({ ...props.shop })
const mapElement = ref(null)
let mapScript = null
let mapCallback = null
const sections = ref([
    { key: 'slider', title: props.labels.sliderBanners, imageField: 'slider_images', linkField: 'slider_links', rows: makeRows(props.shop.sliderImages, props.shop.sliderLinks) },
    { key: 'wideOne', title: props.labels.wideOne, imageField: 'banner_full_width_1_images', linkField: 'banner_full_width_1_links', rows: makeRows(props.shop.wideOneImages, props.shop.wideOneLinks) },
    { key: 'halfWidth', title: props.labels.halfWidth, imageField: 'banners_half_width_images', linkField: 'banners_half_width_links', rows: makeRows(props.shop.halfWidthImages, props.shop.halfWidthLinks) },
    { key: 'wideTwo', title: props.labels.wideTwo, imageField: 'banner_full_width_2_images', linkField: 'banner_full_width_2_links', rows: makeRows(props.shop.wideTwoImages, props.shop.wideTwoLinks) },
])

function makeRows(images = [], links = []) {
    return images.map((image, index) => ({ image, link: links[index] || '' }))
}

function addRow(section) {
    section.rows.push({ image: '', link: '' })
}

function removeRow(section, index) {
    section.rows.splice(index, 1)
}

function setupMap() {
    if (!props.features.googleMap || !props.mapApiKey || !mapElement.value || !window.google?.maps?.places) return
    const latitude = Number(shop.pickupLatitude) || Number(props.mapDefaults.latitude)
    const longitude = Number(shop.pickupLongitude) || Number(props.mapDefaults.longitude)
    const map = new window.google.maps.Map(mapElement.value, { center: { lat: latitude, lng: longitude }, zoom: 13 })
    const marker = new window.google.maps.Marker({ map, position: { lat: latitude, lng: longitude }, draggable: true })
    const setPosition = (position) => {
        shop.pickupLatitude = position.lat().toString()
        shop.pickupLongitude = position.lng().toString()
        marker.setPosition(position)
        map.panTo(position)
    }
    map.addListener('click', (event) => setPosition(event.latLng))
    marker.addListener('dragend', (event) => setPosition(event.latLng))
    const input = document.getElementById('bh-pickup-search')
    if (input) {
        const autocomplete = new window.google.maps.places.Autocomplete(input)
        autocomplete.bindTo('bounds', map)
        autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace()
            if (!place.geometry?.location) return
            if (place.geometry.viewport) map.fitBounds(place.geometry.viewport)
            else { map.setCenter(place.geometry.location); map.setZoom(17) }
            setPosition(place.geometry.location)
        })
    }
}

function loadMap() {
    if (!props.features.googleMap || !props.mapApiKey) return
    if (window.google?.maps?.places) { setupMap(); return }
    mapCallback = `bhPickupMapReady_${Date.now()}`
    window[mapCallback] = () => { setupMap(); delete window[mapCallback]; mapCallback = null }
    mapScript = document.createElement('script')
    mapScript.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(props.mapApiKey)}&libraries=places&language=en&callback=${mapCallback}`
    mapScript.async = true
    mapScript.onerror = () => { mapScript = null }
    document.head.appendChild(mapScript)
}

onMounted(loadMap)
onBeforeUnmount(() => {
    if (mapCallback && window[mapCallback]) delete window[mapCallback]
    if (mapScript?.parentNode) mapScript.parentNode.removeChild(mapScript)
})
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-shop-settings" aria-labelledby="bh-shop-settings-title">
        <header class="bh-shop-settings__heading">
            <div><p class="bh-kicker">{{ labels.sellerNavigation }}</p><h1 id="bh-shop-settings-title">{{ pageTitle }}</h1></div>
            <a class="bh-btn bh-btn--secondary" :href="routes.visit" target="_blank" rel="noopener noreferrer">{{ labels.visitShop }} ↗</a>
        </header>
        <p v-if="notice" class="bh-shop-settings__notice" role="status">{{ notice }}</p>

        <form class="bh-shop-settings__card" :action="routes.update" method="POST">
            <input type="hidden" name="_token" :value="csrfToken"><input type="hidden" name="shop_id" :value="shop.id">
            <header><p class="bh-kicker">01 / {{ labels.basicInfo }}</p><h2>{{ labels.basicInfo }}</h2></header>
            <div class="bh-shop-settings__grid">
                <label><span>{{ labels.shopName }} *</span><input name="name" :value="shop.name" type="text" required maxlength="255"></label>
                <label><span>{{ labels.shopPhone }} *</span><input name="phone" :value="shop.phone" type="tel" required maxlength="255"></label>
                <label class="bh-shop-settings__wide"><span>{{ labels.shopAddress }} *</span><input name="address" :value="shop.address" type="text" required maxlength="500"></label>
                <label v-if="features.sellerShipping"><span>{{ labels.shippingCost }} *</span><input name="shipping_cost" :value="shop.shippingCost" type="number" min="0" step="any" required></label>
                <label><span>{{ labels.metaTitle }} *</span><input name="meta_title" :value="shop.metaTitle" type="text" required maxlength="255"></label>
                <label class="bh-shop-settings__wide"><span>{{ labels.metaDescription }} *</span><textarea name="meta_description" rows="3" required>{{ shop.metaDescription }}</textarea></label>
                <label class="bh-shop-settings__wide"><span>{{ labels.shopLogo }}</span><ImageAssetPicker v-model="shop.logo" name="logo" :initial-url="imageUrls[shop.logo] || ''" :media-url="routes.media" :labels="labels" :csrf-token="csrfToken" /></label>
            </div>
            <footer><button class="bh-btn bh-btn--primary" type="submit">{{ labels.save }}</button></footer>
        </form>

        <form v-if="features.deliveryPickup" class="bh-shop-settings__card" :action="routes.update" method="POST">
            <input type="hidden" name="_token" :value="csrfToken"><input type="hidden" name="shop_id" :value="shop.id">
            <header><p class="bh-kicker">02 / {{ labels.pickup }}</p><h2>{{ labels.pickup }}</h2></header>
            <p v-if="features.googleMap" class="bh-shop-settings__hint">{{ labels.mapCoordinates }}</p>
            <label v-if="features.googleMap && mapApiKey" class="bh-shop-settings__wide"><span>{{ labels.searchLocation }}</span><input id="bh-pickup-search" type="search" :placeholder="labels.searchLocation" autocomplete="off"></label>
            <div v-if="features.googleMap && mapApiKey" ref="mapElement" class="bh-shop-settings__map" role="application" :aria-label="labels.pickupMap"></div>
            <div class="bh-shop-settings__grid">
                <label><span>{{ labels.longitude }}</span><input name="delivery_pickup_longitude" :value="shop.pickupLongitude" type="text" inputmode="decimal"></label>
                <label><span>{{ labels.latitude }}</span><input name="delivery_pickup_latitude" :value="shop.pickupLatitude" type="text" inputmode="decimal"></label>
            </div>
            <footer><button class="bh-btn bh-btn--primary" type="submit">{{ labels.save }}</button></footer>
        </form>

        <form class="bh-shop-settings__card" :action="routes.bannerUpdate" method="POST">
            <input type="hidden" name="_token" :value="csrfToken"><input type="hidden" name="shop_id" :value="shop.id">
            <header><p class="bh-kicker">03 / {{ labels.bannerSettings }}</p><h2>{{ labels.bannerSettings }}</h2></header>
            <section class="bh-shop-settings__top-banner" aria-labelledby="bh-top-banner-title">
                <div><h3 id="bh-top-banner-title">{{ labels.topBanner }}</h3><p>{{ labels.bannerCropNote }}</p></div>
                <ImageAssetPicker v-model="shop.topBannerImage" name="top_banner_image" :initial-url="imageUrls[shop.topBannerImage] || ''" :media-url="routes.media" :labels="labels" :csrf-token="csrfToken" />
                <label><span>{{ labels.link }}</span><input name="top_banner_link" :value="shop.topBannerLink" type="url"></label>
            </section>
            <section v-for="section in sections" :key="section.key" class="bh-shop-settings__banner-group">
                <header><h3>{{ section.title }}</h3><button class="bh-btn bh-btn--secondary" type="button" @click="addRow(section)">＋ {{ labels.addNew }}</button></header>
                <div v-for="(row, index) in section.rows" :key="`${section.key}-${index}`" class="bh-shop-settings__banner-row">
                    <ImageAssetPicker v-model="row.image" :name="`${section.imageField}[]`" :initial-url="imageUrls[row.image] || ''" :media-url="routes.media" :labels="labels" :csrf-token="csrfToken" />
                    <label><span>{{ labels.link }}</span><input :name="`${section.linkField}[]`" v-model="row.link" type="url" placeholder="https://"></label>
                    <button class="bh-btn bh-btn--danger" type="button" :aria-label="`${labels.remove} ${section.title} ${index + 1}`" @click="removeRow(section, index)">{{ labels.remove }}</button>
                </div>
                <p v-if="!section.rows.length" class="bh-shop-settings__empty">{{ labels.noBanners }}</p>
            </section>
            <footer><button class="bh-btn bh-btn--primary" type="submit">{{ labels.save }}</button></footer>
        </form>

        <form class="bh-shop-settings__card" :action="routes.update" method="POST">
            <input type="hidden" name="_token" :value="csrfToken"><input type="hidden" name="shop_id" :value="shop.id">
            <header><p class="bh-kicker">04 / {{ labels.socialLinks }}</p><h2>{{ labels.socialLinks }}</h2></header>
            <div class="bh-shop-settings__grid">
                <label v-for="key in ['facebook', 'instagram', 'twitter', 'google', 'youtube']" :key="key"><span>{{ labels[key] }}</span><input :name="key" :value="shop[key]" type="url" placeholder="https://"><small>{{ labels.insertHttps }}</small></label>
            </div>
            <footer><button class="bh-btn bh-btn--primary" type="submit">{{ labels.save }}</button></footer>
        </form>
    </section>
</template>
