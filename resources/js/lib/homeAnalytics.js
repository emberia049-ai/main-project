const hasWindow = typeof window !== 'undefined'

function pushDataLayer(event, payload = {}) {
    if (!hasWindow) return
  window.dataLayer = window.dataLayer || []
    window.dataLayer.push({ event, page: 'home', ...payload })
}

export function trackHomeView() {
    pushDataLayer('home_view')
}

export function trackHeroCta(label, href) {
    pushDataLayer('hero_cta_click', { label, href })
}

export function trackCategoryTile(name, href) {
    pushDataLayer('category_tile_click', { name, href })
}

export function trackPartnerCta(role, href) {
    pushDataLayer('partner_cta_click', { role, href })
}

export function trackSkinLearn(href) {
    pushDataLayer('skin_learn_click', { href })
}

export function trackFeaturedProduct(id, name) {
    pushDataLayer('featured_product_click', { product_id: id, name })
}

export function trackBrandTile(name, href) {
    pushDataLayer('brand_tile_click', { name, href })
}

export function trackHowItWorksView() {
    pushDataLayer('how_it_works_view')
}

export function trackCompareHintClick(href) {
    pushDataLayer('compare_hint_click', { href })
}

export function trackCompareHeaderClick(href) {
    pushDataLayer('compare_header_click', { href })
}
