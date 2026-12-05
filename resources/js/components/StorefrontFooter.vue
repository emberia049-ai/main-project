<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    routes: {
        type: Object,
        default: () => ({})
    },
    labels: {
        type: Object,
        default: () => ({})
    },
    app: {
        type: Object,
        default: () => ({})
    },
    categories: {
        type: Array,
        default: () => []
    }
})

const defaultRoutes = computed(() => ({
    home: '/',
    categories: '/categories',
    brands: '/brands',
    deals: '/flash-deals',
    terms: '/terms-conditions',
    returns: '/return-policy',
    support: '/support-policy',
    privacy: '/privacy-policy',
    sellerJoin: '/shops/create',
    sellerLogin: '/seller/login',
    trackOrder: '/track-order',
    ...props.routes
}))

const defaultCategories = computed(() => {
    if (props.categories && props.categories.length > 0) {
        return props.categories.slice(0, 6)
    }
    return [
        { name: 'Solar Inverters (Hybrid & On-Grid)', href: '/category/solar-inverter-f9f3f2ae' },
        { name: 'Lithium & Tubular Batteries', href: '/category/batteries-7521abfe' },
        { name: 'Tier-1 Solar PV Modules', href: '/category/solar-panels-07da45a9' },
        { name: 'PV Mounting & Structure Hardware', href: '/category/pv-structure-7c980313' },
        { name: 'Industrial VFDs & Starters', href: '/category/vfds-c4b31a31' },
        { name: 'DC Breakers, Cables & Switchgear', href: '/category/wires-cables-ffae9efc' }
    ]
})
</script>

<template>
    <footer class="bh-storefront-shell__footer bh-site-footer" role="contentinfo" aria-label="Site footer">
        <!-- Tier 1: Midnight Navy High-Impact B2B Onboarding Banner -->
        <section class="bh-footer-b2b-banner" aria-label="Business partner and contractor onboarding">
            <div class="bh-container">
                <div class="bh-footer-b2b-banner__inner">
                    <div class="bh-footer-b2b-banner__content">
                        <div class="bh-footer-b2b-badge">
                            <span class="bh-footer-b2b-badge__dot" aria-hidden="true"></span>
                            <span>B2B Industrial Marketplace</span>
                        </div>
                        <h2 class="bh-footer-b2b-banner__title">
                            Expand Your Industrial Equipment Distribution Across Pakistan
                        </h2>
                        <p class="bh-footer-b2b-banner__desc">
                            Connect your manufacturing or wholesale inventory directly with verified solar contractors, commercial installers, and engineering procurement teams nationwide.
                        </p>
                    </div>

                    <div class="bh-footer-b2b-banner__actions">
                        <a :href="defaultRoutes.sellerJoin" class="bh-footer-b2b-btn bh-footer-b2b-btn--primary">
                            <span>Become a Verified Seller</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a :href="defaultRoutes.sellerLogin" class="bh-footer-b2b-btn bh-footer-b2b-btn--ghost">
                            <span>Partner Portal Login</span>
                            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        </a>
                        <div class="bh-footer-b2b-banner__note">
                            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                            <span>FBR NTN compliance & distributor verification assistance provided.</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tier 2: 4-Column Deep Slate Content Hub -->
        <div class="bh-footer-main">
            <div class="bh-container">
                <div class="bh-footer-grid">
                    <!-- Column 1: Company & Physical Grounding -->
                    <div class="bh-footer-col bh-footer-col--brand">
                        <div class="bh-footer-brand-wrap">
                            <a :href="defaultRoutes.home" class="bh-footer-brand" aria-label="Bighouz Precision Industrial home">
                                <span class="bh-footer-brand__amp" aria-hidden="true">&amp;</span>
                                <div class="bh-footer-brand__text">
                                    <span class="bh-footer-brand__name">BIGHOUZ</span>
                                    <span class="bh-footer-brand__sub">PRECISION INDUSTRIAL</span>
                                </div>
                            </a>
                            <p class="bh-footer-brand-desc">
                                Pakistan's dedicated industrial marketplace for high-yield solar, battery energy storage, and industrial electrical power distribution.
                            </p>
                        </div>

                        <!-- Physical Coordinates & Direct Lines -->
                        <address class="bh-footer-contact-list">
                            <div class="bh-footer-contact-item">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                <span>M-42-43, Zainab Towers, Link Road Model Town, Lahore 54700</span>
                            </div>
                            <div class="bh-footer-contact-item">
                                <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                <div class="bh-footer-contact-phones">
                                    <a href="tel:+923333120595">+92 333 3120 595</a>
                                    <span class="bh-footer-contact-sep" aria-hidden="true">•</span>
                                    <a href="tel:04235942626">(042) 35942626</a>
                                </div>
                            </div>
                            <div class="bh-footer-contact-item">
                                <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                                <a href="mailto:info@bighouz.com">info@bighouz.com</a>
                            </div>
                        </address>

                        <!-- Raised Tactile Social Channels -->
                        <div class="bh-footer-socials" aria-label="Official Social Channels">
                            <a href="https://www.facebook.com/bighouz/" target="_blank" rel="noopener noreferrer" class="bh-footer-social-btn" aria-label="Bighouz on Facebook">
                                <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
                            </a>
                            <a href="https://www.instagram.com/big_houz" target="_blank" rel="noopener noreferrer" class="bh-footer-social-btn" aria-label="Bighouz on Instagram">
                                <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                            </a>
                            <a href="https://x.com/Big_houz" target="_blank" rel="noopener noreferrer" class="bh-footer-social-btn" aria-label="Bighouz on X">
                                <i class="fa-brands fa-x-twitter" aria-hidden="true"></i>
                            </a>
                            <a href="https://www.youtube.com/@Big_houz" target="_blank" rel="noopener noreferrer" class="bh-footer-social-btn" aria-label="Bighouz on YouTube">
                                <i class="fa-brands fa-youtube" aria-hidden="true"></i>
                            </a>
                            <a href="https://www.pinterest.com/big_houz/" target="_blank" rel="noopener noreferrer" class="bh-footer-social-btn" aria-label="Bighouz on Pinterest">
                                <i class="fa-brands fa-pinterest-p" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Column 2: Equipment Catalog -->
                    <div class="bh-footer-col">
                        <h3 class="bh-footer-heading">Equipment Catalog</h3>
                        <ul class="bh-footer-links">
                            <li v-for="cat in defaultCategories" :key="cat.name">
                                <a :href="cat.href || defaultRoutes.categories">{{ cat.displayName || cat.name }}</a>
                            </li>
                            <li class="bh-footer-links__all">
                                <Link :href="defaultRoutes.categories" class="bh-footer-link--accent">
                                    <span>Browse All Categories</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 3: Support & Logistics -->
                    <div class="bh-footer-col">
                        <h3 class="bh-footer-heading">Support &amp; Logistics</h3>
                        <ul class="bh-footer-links">
                            <li>
                                <a :href="defaultRoutes.trackOrder" class="bh-footer-link--highlight">
                                    <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                                    <span>Track Consignment Order</span>
                                </a>
                            </li>
                            <li><a :href="defaultRoutes.support">Customer Support Policy</a></li>
                            <li><a :href="defaultRoutes.returns">Warranty Claims &amp; Returns</a></li>
                            <li><a :href="defaultRoutes.terms">Terms &amp; Commercial Conditions</a></li>
                            <li><a :href="defaultRoutes.privacy">Privacy &amp; Data Governance</a></li>
                            <li><a :href="defaultRoutes.brands">Authorized Manufacturer Brands</a></li>
                        </ul>
                    </div>

                    <!-- Column 4: Business Services & Updates -->
                    <div class="bh-footer-col">
                        <h3 class="bh-footer-heading">Enterprise &amp; Updates</h3>
                        <ul class="bh-footer-links mb-3">
                            <li><a :href="defaultRoutes.sellerJoin">Distributor &amp; Vendor Registration</a></li>
                            <li><a :href="defaultRoutes.sellerLogin">Partner Portal Dashboard</a></li>
                            <li><a :href="defaultRoutes.deals">Industrial Deals &amp; Overstock</a></li>
                        </ul>

                        <!-- Honest Updates Card (Required by isolated tests) -->
                        <div class="bh-footer-updates-card">
                            <h4 class="bh-footer-updates-title">Marketplace Updates</h4>
                            <p class="bh-footer-updates-desc">
                                Request catalog availability schedules, bulk tender quotes, and wholesale price indices.
                            </p>
                            <a class="bh-footer-cta" href="mailto:info@bighouz.com?subject=Bighouz%20marketplace%20updates">
                                <span>Get marketplace updates</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tier 3: Precision Legal & Settlement Grounding Bar -->
        <div class="bh-footer-bottom">
            <div class="bh-container">
                <div class="bh-footer-bottom__inner">
                    <!-- Copyright -->
                    <div class="bh-footer-bottom__copyright">
                        <p class="mb-0">
                            &copy; 2026 Bighouz Industrial Marketplace. Powered by <strong>NSD SOFT</strong>. All Rights Reserved.
                        </p>
                    </div>

                    <!-- Settlement & Settlement Badges -->
                    <div class="bh-footer-bottom__payments" aria-label="Settlement and payment options">
                        <span class="bh-footer-payment-pill">Raast Instant</span>
                        <span class="bh-footer-payment-pill">Bank Wire</span>
                        <span class="bh-footer-payment-pill">Visa / Master</span>
                        <span class="bh-footer-payment-pill">Cash on Delivery</span>
                    </div>

                    <!-- Operational Status Indicator -->
                    <div class="bh-footer-bottom__status">
                        <span class="bh-footer-status-dot" aria-hidden="true"></span>
                        <span class="bh-footer-status-text">Lahore Engineering Hub Active</span>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</template>

<style scoped>
/* ==========================================================================
   Storefront Precision Industrial Footer
   ========================================================================== */

.bh-site-footer {
    position: relative;
    width: 100% !important;
    max-width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
    margin-top: auto !important;
    font-family: var(--bh-font-interface, 'Inter', system-ui, sans-serif);
    color: #94a3b8;
    background: #0f172a;
    border: none !important;
    overflow-x: clip;
}

.bh-site-footer .bh-container,
.bh-site-footer :deep(.bh-container) {
    inline-size: min(100% - 2rem, var(--bh-container, 82.5rem)) !important;
    max-width: var(--bh-container, 82.5rem) !important;
    margin-inline: auto !important;
    padding-inline: 0 !important;
    box-sizing: border-box !important;
}

/* --------------------------------------------------------------------------
   Tier 1: Midnight Navy B2B Onboarding Banner (#081b33)
   -------------------------------------------------------------------------- */
.bh-footer-b2b-banner {
    width: 100%;
    background: #081b33;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    padding: 2.25rem 0;
    color: #ffffff;
    box-sizing: border-box;
    overflow-x: clip;
}

.bh-footer-b2b-banner__inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
    flex-wrap: wrap;
    width: 100%;
    box-sizing: border-box;
}

.bh-footer-b2b-banner__content {
    flex: 1 1 36rem;
    min-width: 0;
}

.bh-footer-b2b-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.25rem 0.75rem;
    margin-bottom: 0.75rem;
    border-radius: var(--bh-radius-pill, 9999px);
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.02em;
    color: #cbd5e1;
}

.bh-footer-b2b-badge__dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #e11d48;
}

.bh-footer-b2b-banner__title {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 1.375rem;
    font-weight: 700;
    line-height: 1.3;
    color: #ffffff;
    margin: 0 0 0.5rem 0;
    letter-spacing: -0.01em;
}

.bh-footer-b2b-banner__desc {
    font-size: 0.875rem;
    line-height: 1.5;
    color: #94a3b8;
    margin: 0;
    max-width: 44rem;
}

.bh-footer-b2b-banner__actions {
    flex: 0 0 auto;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
}

.bh-footer-b2b-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.625rem;
    height: 38px;
    padding: 0 1.25rem;
    border-radius: var(--bh-radius-sm, 6px);
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 0.8125rem;
    font-weight: 700;
    text-decoration: none;
    transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease, border-color 0.18s ease;
    white-space: nowrap;
}

.bh-footer-b2b-btn:focus-visible {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

.bh-footer-b2b-btn--primary {
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%));
    border: 1px solid rgba(130, 13, 68, 0.4);
    color: #ffffff;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1), 0 2px 4px rgba(130, 13, 68, 0.2);
}

.bh-footer-b2b-btn--primary:hover {
    background: var(--bh-gradient-action-hover, linear-gradient(135deg, #c41a70 0%, #a8145d 52%, #8d0e4a 100%));
    transform: translateY(-1px);
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15), 0 4px 8px rgba(130, 13, 68, 0.26);
    color: #ffffff;
}

.bh-footer-b2b-btn--primary:active {
    transform: translateY(1px);
}

.bh-footer-b2b-btn--ghost {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #e2e8f0;
}

.bh-footer-b2b-btn--ghost:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.25);
    color: #ffffff;
    transform: translateY(-1px);
}

.bh-footer-b2b-banner__note {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.6875rem;
    color: #64748b;
}

.bh-footer-b2b-banner__note i {
    color: #10b981;
}

/* --------------------------------------------------------------------------
   Tier 2: 4-Column Deep Slate Content Hub (#0f172a)
   -------------------------------------------------------------------------- */
.bh-footer-main {
    width: 100%;
    padding: 3.5rem 0 3rem 0;
    background: #0f172a;
    box-sizing: border-box;
    overflow-x: clip;
}

.bh-footer-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr) minmax(0, 1.1fr) minmax(0, 1.2fr);
    gap: 2.5rem;
    width: 100%;
    box-sizing: border-box;
}

.bh-footer-col {
    display: flex;
    flex-direction: column;
}

/* Brand block */
.bh-footer-brand-wrap {
    margin-bottom: 1.5rem;
}

.bh-footer-brand {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    margin-bottom: 0.75rem;
}

.bh-footer-brand__amp {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 1.75rem;
    font-weight: 800;
    color: #e11d48;
    line-height: 1;
}

.bh-footer-brand__text {
    display: flex;
    flex-direction: column;
}

.bh-footer-brand__name {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 1.125rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: #ffffff;
    line-height: 1.1;
}

.bh-footer-brand__sub {
    font-family: var(--bh-font-interface, 'Inter', sans-serif);
    font-size: 0.5625rem;
    font-weight: 700;
    letter-spacing: 0.15em;
    color: #94a3b8;
    line-height: 1.2;
}

.bh-footer-brand-desc {
    font-size: 0.8125rem;
    line-height: 1.55;
    color: #94a3b8;
    margin: 0;
    max-width: 22rem;
}

/* Contact list */
.bh-footer-contact-list {
    font-style: normal;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin: 0 0 1.5rem 0;
    font-size: 0.8125rem;
}

.bh-footer-contact-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    color: #cbd5e1;
    line-height: 1.45;
}

.bh-footer-contact-item i {
    flex-shrink: 0;
    margin-top: 0.2rem;
    font-size: 0.875rem;
    color: #e11d48;
    width: 14px;
    text-align: center;
}

.bh-footer-contact-item a {
    color: #cbd5e1;
    text-decoration: none;
    transition: color 0.15s ease;
}

.bh-footer-contact-item a:hover {
    color: #ffffff;
    text-decoration: underline;
}

.bh-footer-contact-item a:focus-visible {
    outline: 2px solid #e11d48;
    outline-offset: 2px;
}

.bh-footer-contact-phones {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.bh-footer-contact-sep {
    color: #475569;
}

/* Social Buttons */
.bh-footer-socials {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.bh-footer-social-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: var(--bh-radius-sm, 6px);
    background: #1e293b;
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #cbd5e1;
    font-size: 0.875rem;
    text-decoration: none;
    transition: transform 0.15s ease, background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.bh-footer-social-btn:hover {
    background: #e11d48;
    color: #ffffff;
    border-color: #e11d48;
    transform: translateY(-2px);
}

.bh-footer-social-btn:focus-visible {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

/* Column Headings */
.bh-footer-heading {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 0.9375rem;
    font-weight: 700;
    color: #ffffff;
    letter-spacing: -0.01em;
    margin: 0 0 1.25rem 0;
}

/* Navigation Links */
.bh-footer-links {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.625rem;
}

.bh-footer-links li a {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.8125rem;
    color: #94a3b8;
    text-decoration: none;
    transition: color 0.15s ease, transform 0.15s ease;
}

.bh-footer-links li a:hover {
    color: #ffffff;
    transform: translateX(2px);
}

.bh-footer-links li a:focus-visible {
    outline: 2px solid #e11d48;
    outline-offset: 2px;
}

.bh-footer-links__all {
    margin-top: 0.375rem;
    padding-top: 0.625rem;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.bh-footer-link--accent {
    color: #fb7185 !important;
    font-weight: 600;
}

.bh-footer-link--accent:hover {
    color: #fda4af !important;
}

.bh-footer-link--highlight {
    color: #e2e8f0 !important;
    font-weight: 600;
}

.bh-footer-link--highlight i {
    color: #38bdf8;
}

/* Updates card */
.bh-footer-updates-card {
    margin-top: 1.25rem;
    padding: 1.125rem;
    border-radius: var(--bh-radius-md, 8px);
    background: #141f33;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.bh-footer-updates-title {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 0.8125rem;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 0.375rem 0;
}

.bh-footer-updates-desc {
    font-size: 0.75rem;
    line-height: 1.45;
    color: #94a3b8;
    margin: 0 0 0.75rem 0;
}

.bh-footer-cta {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.85rem;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: var(--bh-radius-sm, 6px);
    font-size: 0.75rem;
    font-weight: 600;
    color: #ffffff;
    text-decoration: none;
    transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
}

.bh-footer-cta:hover {
    background: rgba(255, 255, 255, 0.12);
    border-color: rgba(255, 255, 255, 0.2);
    transform: translateY(-1px);
    color: #ffffff;
}

.bh-footer-cta:focus-visible {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

/* --------------------------------------------------------------------------
   Tier 3: Precision Legal & Settlement Grounding Bar
   -------------------------------------------------------------------------- */
.bh-footer-bottom {
    width: 100%;
    background: #090e1a;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    padding: 1.25rem 0;
    font-size: 0.75rem;
    box-sizing: border-box;
    overflow-x: clip;
}

.bh-footer-bottom__inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    flex-wrap: wrap;
    width: 100%;
    box-sizing: border-box;
}

.bh-footer-bottom__copyright {
    color: #64748b;
}

.bh-footer-bottom__copyright strong {
    color: #94a3b8;
    font-weight: 600;
}

.bh-footer-bottom__payments {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.bh-footer-payment-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.08);
    font-size: 0.6875rem;
    color: #94a3b8;
    font-weight: 500;
}

.bh-footer-bottom__status {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: #94a3b8;
    font-size: 0.6875rem;
}

.bh-footer-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 8px rgba(16, 185, 129, 0.6);
}

/* --------------------------------------------------------------------------
   Responsive Adaptations
   -------------------------------------------------------------------------- */
@media (max-width: 1024px) {
    .bh-footer-grid {
        grid-template-columns: 1fr 1fr;
        gap: 2.5rem;
    }

    .bh-footer-col--brand {
        grid-column: span 2;
    }

    .bh-footer-b2b-banner__inner {
        flex-direction: column;
        align-items: flex-start;
    }

    .bh-footer-b2b-banner__actions {
        width: 100%;
        flex-direction: row;
        flex-wrap: wrap;
    }
}

@media (max-width: 768px) {
    .bh-footer-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    .bh-footer-col--brand {
        grid-column: span 1;
    }

    .bh-footer-b2b-banner__actions {
        flex-direction: column;
        width: 100%;
    }

    .bh-footer-b2b-btn {
        width: 100%;
        box-sizing: border-box;
    }

    .bh-footer-bottom__inner {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }

    /* Provide generous bottom padding on mobile so fixed bottom nav never overlaps */
    .bh-site-footer {
        padding-bottom: 72px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .bh-footer-b2b-btn,
    .bh-footer-social-btn,
    .bh-footer-links li a,
    .bh-footer-cta {
        transition: none !important;
        transform: none !important;
    }
}
</style>

