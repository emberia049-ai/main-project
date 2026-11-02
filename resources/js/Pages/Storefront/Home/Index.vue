<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'
import ProductCard from '../../../components/catalog/ProductCard.vue'
import QuickViewDialog from '../../../components/catalog/QuickViewDialog.vue'

defineOptions({ layout: StorefrontLayout })

const page = usePage()
const props = defineProps({
    pageTitle: { type: String, default: 'Bighouz marketplace' },
    pageDescription: { type: String, default: '' },
    inverterUrl: { type: String, default: '/search?keyword=inverter' },
    discoveryCategories: { type: Array, default: () => [] },
    precisionImages: { type: Object, default: () => ({}) },
    homeLabels: { type: Object, default: () => ({}) },
    heroSlides: { type: Array, default: () => [] },
    featuredCategories: { type: Array, default: () => [] },
    flashDeal: { type: Object, default: null },
    featuredProducts: { type: Array, default: () => [] },
    todayProducts: { type: Array, default: () => [] },
    bestSellingProducts: { type: Array, default: () => [] },
    categoryCollections: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
})

const labels = computed(() => props.homeLabels || {})
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
const quickViewProductId = ref(null)
const notice = ref(null)

const cardRoutes = computed(() => page.props.routes || {})
const user = computed(() => page.props.auth?.user || null)

const growattSrc = computed(() => props.precisionImages?.inverter || '/assets/img/precision/growatt_6kw.webp')
const huaweiSrc = computed(() => props.precisionImages?.battery || '/assets/img/precision/huawei_battery.webp')
const solarHeroSrc = computed(() => props.precisionImages?.solarHero || '/assets/img/precision/solar_hero.webp')

// Application Sizing Active Tab
const activeAppTab = ref('residential')

const appTabs = [
    {
        id: 'residential',
        title: 'Residential Solar & Backup',
        capacity: '5kW – 15kW Hybrid',
        lead: 'Engineered for homes and private villas. Enjoy seamless 10ms UPS switchover during outages, smart zero-export net metering, and scalable modular LiFePO4 battery storage.',
        image: '/assets/img/precision/solution_home.webp',
        highlights: [
            'Single & 3-Phase Hybrid Inverters',
            'Wall-Mounted 5kWh / 10kWh LiFePO4 ESS',
            'Integrated Zero-Export & Net Metering',
            'Real-Time Mobile App Telemetry'
        ],
        query: 'hybrid+inverter'
    },
    {
        id: 'commercial',
        title: 'Commercial Rooftop & Facilities',
        capacity: '20kW – 100kW Three-Phase',
        lead: 'Designed for corporate offices, commercial plazas, and manufacturing plants. Multi-MPPT inverters with generator synchronization to drastically cut peak electricity tariffs.',
        image: '/assets/img/precision/solution_commercial.webp',
        highlights: [
            'Three-Phase Multi-MPPT Commercial Inverters',
            'High-Voltage Scalable Battery Banks',
            'Diesel Generator Fuel-Save Synchronization',
            'Tier-1 N-Type Bifacial Double-Glass Modules'
        ],
        query: 'solar'
    },
    {
        id: 'industrial',
        title: 'Industrial & Agricultural Power',
        capacity: '100kW+ & Solar VFD Pumping',
        lead: 'Heavy-duty industrial power and agricultural solar pumping systems. Continuous high-torque VFDs built for high-ambient temperatures and continuous inductive motor loads.',
        image: '/assets/img/precision/solution_industrial.webp',
        highlights: [
            'Solar Pumping VFD Inverters (7.5kW – 75kW+)',
            'Utility-Scale String Inverters (100kW – 350kW)',
            'IP65 Heavy-Duty DC Combiner Boxes',
            'Centralized SCADA Monitoring & Control'
        ],
        query: 'electrical'
    }
]

const currentApp = computed(() => appTabs.find(t => t.id === activeAppTab.value) || appTabs[0])

const hardwareFamilies = [
    {
        title: 'Solar Inverters',
        sub: 'On-Grid, Hybrid & Off-Grid',
        spec: '3kW – 150kW',
        href: '/search?keyword=inverter',
        image: '/assets/img/precision/growatt_6kw.webp'
    },
    {
        title: 'Energy Storage Systems',
        sub: 'LiFePO4 Lithium Banks',
        spec: '5kWh – 100kWh+',
        href: '/search?keyword=battery',
        image: '/assets/img/precision/huawei_battery.webp'
    },
    {
        title: 'Solar Panels',
        sub: 'N-Type TOPCon & Bifacial',
        spec: '550W – 700W',
        href: '/search?keyword=solar+panel',
        image: '/assets/img/precision/solar_hero.webp'
    },
    {
        title: 'PV Mounting & Racks',
        sub: 'Anodized Aluminum Structures',
        spec: 'Rooftop & Ground Mount',
        href: '/search?keyword=pv+structure',
        image: '/assets/img/precision/solution_commercial.webp'
    },
    {
        title: 'Wires & DC Solar Cables',
        sub: 'XLPO Dual-Insulated Copper',
        spec: '4mm², 6mm², 10mm²',
        href: '/search?keyword=cables',
        image: '/assets/img/precision/solution_industrial.webp'
    },
    {
        title: 'VFDs & Switchgear',
        sub: 'Solar Pumping & Protection',
        spec: 'SPDs, Breakers & VFDs',
        href: '/search?keyword=vfd',
        image: '/assets/img/precision/solution_home.webp'
    }
]
</script>

<template>
    <Head :title="pageTitle"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-page bh-home" id="main-content">

        <!-- ========================================================================= -->
        <!-- SECTION 1: 3D PRECISION INDUSTRIAL HERO SHOWCASE                          -->
        <!-- ========================================================================= -->
        <section class="bh-hero-showcase bh-equipment-hero" aria-labelledby="bh-home-title">
            <div class="bh-container bh-hero-showcase__grid">
                <!-- Left: Headline, Authority & CTAs -->
                <div class="bh-hero-showcase__copy">
                    <div class="bh-hero-badge">
                        <span class="bh-pulse-dot" aria-hidden="true"></span>
                        <span>Tier-1 Solar &amp; Industrial Power Hub</span>
                    </div>

                    <h1 id="bh-home-title" class="bh-hero-title">
                        Precision Equipment for High-Yield Energy Projects.
                    </h1>

                    <p class="bh-hero-lead">
                        Direct procurement of certified hybrid &amp; on-grid inverters, Tier-1 N-Type TOPCon bifacial panels, and high-voltage lithium ESS storage from verified distributors.
                    </p>

                    <div class="bh-hero-actions">
                        <a :href="inverterUrl" class="bh-hero-btn bh-hero-btn--primary">
                            <span>Explore Inverters &amp; Storage</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a :href="`${cardRoutes.search || '/shop'}?keyword=commercial`" class="bh-hero-btn bh-hero-btn--secondary">
                            <span>Request Bulk Tender Quote</span>
                        </a>
                    </div>

                    <!-- Fast Telemetry Specs & Guidance -->
                    <aside class="bh-hero-telemetry bh-equipment-guide" aria-label="Buying guidance">
                        <div class="bh-telemetry-item">
                            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                            <span>Official Warranties</span>
                        </div>
                        <div class="bh-telemetry-item">
                            <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                            <span>48h Fast Dispatch</span>
                        </div>
                        <div class="bh-telemetry-item">
                            <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                            <span>FBR NTN Invoicing</span>
                        </div>
                    </aside>
                </div>

                <!-- Right: 3D Ambient Hardware Stage with Live Telemetry Badges -->
                <div class="bh-hero-showcase__visual" role="img" aria-label="High-yield solar inverter and battery energy storage equipment">
                    <div class="bh-hero-stage">
                        <div class="bh-stage-glow"></div>
                        <div class="bh-stage-pod">
                            <div class="bh-stage-item bh-stage-item--inverter">
                                <img class="bh-stage-hardware" :src="growattSrc" alt="Growatt Hybrid Inverter" width="220" height="240">
                            </div>
                            <div class="bh-stage-item bh-stage-item--battery">
                                <img class="bh-stage-hardware" :src="huaweiSrc" alt="Huawei Lithium Battery ESS" width="220" height="240">
                            </div>
                        </div>

                        <!-- Floating Live Spec Badges -->
                        <div class="bh-floating-pill bh-floating-pill--top">
                            <div class="bh-floating-pill__icon"><i class="fa-solid fa-bolt" aria-hidden="true"></i></div>
                            <div class="bh-floating-pill__text">
                                <strong>Growatt WIT 20kW</strong>
                                <small>IP66 &bull; Dual MPPT &bull; 99.2% Efficiency</small>
                            </div>
                        </div>

                        <div class="bh-floating-pill bh-floating-pill--bottom">
                            <div class="bh-floating-pill__icon"><i class="fa-solid fa-battery-full" aria-hidden="true"></i></div>
                            <div class="bh-floating-pill__text">
                                <strong>Huawei LUNA2000</strong>
                                <small>LiFePO4 &bull; High-Voltage &bull; 100% DoD</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 2: HIGH-YIELD TRUST & TELEMETRY RAIL                              -->
        <!-- ========================================================================= -->
        <section class="bh-trust-rail bh-buying-strip" aria-label="Industrial Marketplace Pillars">
            <div class="bh-container">
                <div class="bh-trust-rail__grid">
                    <div class="bh-trust-card">
                        <div class="bh-trust-card__icon"><i class="fa-solid fa-award" aria-hidden="true"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>Hardware Integrity</strong>
                            <p>100% genuine Tier-1 solar equipment with verifiable manufacturer warranties.</p>
                        </div>
                    </div>

                    <div class="bh-trust-card">
                        <div class="bh-trust-card__icon"><i class="fa-solid fa-truck-ramp-box" aria-hidden="true"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>Nationwide Logistics</strong>
                            <p>Secured pallet transport and insured rapid delivery across all Pakistan regions.</p>
                        </div>
                    </div>

                    <div class="bh-trust-card">
                        <div class="bh-trust-card__icon"><i class="fa-solid fa-file-shield" aria-hidden="true"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>Technical Datasheets</strong>
                            <p>Direct access to IEC compliance certificates, dimensional diagrams &amp; specs.</p>
                        </div>
                    </div>

                    <div class="bh-trust-card">
                        <div class="bh-trust-card__icon"><i class="fa-solid fa-building-circle-check" aria-hidden="true"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>B2B Tender Desk</strong>
                            <p>Volume wholesale pricing, FBR tax invoices &amp; dedicated account managers.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 3: INDUSTRIAL DEPARTMENT MATRIX (HARDWARE FAMILIES)               -->
        <!-- ========================================================================= -->
        <section class="bh-dept-matrix bh-discovery bh-family-section" aria-labelledby="bh-matrix-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <div class="bh-kicker">Equipment Matrix</div>
                        <h2 id="bh-matrix-title" class="bh-section-title">Hardware Families &amp; Power Systems</h2>
                        <p class="bh-section-lead">Browse certified solar generation, conversion, storage, and distribution hardware.</p>
                    </div>
                    <a :href="cardRoutes.categories" class="bh-section-link">
                        <span>View All Departments</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- Catalog Finder / Quick Search Contract -->
                <form class="bh-catalog-finder" :action="cardRoutes.search || '/shop'" method="GET" role="search" aria-label="Find equipment">
                    <input type="hidden" name="category_id" value="">
                    <input type="hidden" name="keyword" value="">
                </form>

                <div class="bh-dept-grid">
                    <a
                        v-for="(dept, i) in hardwareFamilies"
                        :key="i"
                        :href="dept.href"
                        class="bh-dept-card"
                    >
                        <div class="bh-dept-card__visual">
                            <img :src="dept.image" :alt="dept.title" loading="lazy">
                        </div>
                        <div class="bh-dept-card__content">
                            <span class="bh-dept-card__spec">{{ dept.spec }}</span>
                            <h3 class="bh-dept-card__name">{{ dept.title }}</h3>
                            <p class="bh-dept-card__sub">{{ dept.sub }}</p>
                            <span class="bh-dept-card__action">
                                <span>Browse Catalog</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </span>
                        </div>
                    </a>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 4: INTERACTIVE APPLICATION & SYSTEM SIZING HUB                     -->
        <!-- ========================================================================= -->
        <section class="bh-app-hub bh-application-section" aria-labelledby="bh-app-hub-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <div class="bh-kicker">Application Sizing</div>
                        <h2 id="bh-app-hub-title" class="bh-section-title">Engineered Solar Solutions by Scale</h2>
                        <p class="bh-section-lead">Select your installation scale to inspect recommended inverter, storage, and protection equipment.</p>
                    </div>
                </div>

                <!-- Interactive Switcher Tabs -->
                <div class="bh-app-tabs" role="tablist">
                    <button
                        v-for="tab in appTabs"
                        :key="tab.id"
                        type="button"
                        class="bh-app-tab"
                        :class="{ 'is-active': activeAppTab === tab.id }"
                        role="tab"
                        :aria-selected="activeAppTab === tab.id"
                        @click="activeAppTab = tab.id"
                    >
                        <i :class="tab.id === 'residential' ? 'fa-solid fa-house' : (tab.id === 'commercial' ? 'fa-solid fa-building' : 'fa-solid fa-industry')"></i>
                        <span>{{ tab.title }}</span>
                        <small class="bh-tab-badge">{{ tab.capacity }}</small>
                    </button>
                </div>

                <!-- Active Tab Showcase Card -->
                <div class="bh-app-showcase">
                    <div class="bh-app-showcase__content">
                        <div class="bh-app-capacity-tag">{{ currentApp.capacity }}</div>
                        <h3 class="bh-app-title">{{ currentApp.title }}</h3>
                        <p class="bh-app-lead">{{ currentApp.lead }}</p>

                        <div class="bh-app-checklist">
                            <div v-for="(item, idx) in currentApp.highlights" :key="idx" class="bh-checklist-item">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ item }}</span>
                            </div>
                        </div>

                        <div class="bh-app-actions">
                            <a :href="`${cardRoutes.search || '/shop'}?keyword=${currentApp.query}`" class="bh-hero-btn bh-hero-btn--primary">
                                <span>View Recommended BOM Equipment</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>

                    <div class="bh-app-showcase__visual">
                        <img :src="currentApp.image" :alt="currentApp.title" loading="lazy">
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 5: CURATED POWER EQUIPMENT (FEATURED & TODAY'S DEALS)              -->
        <!-- ========================================================================= -->
        <section v-if="featuredProducts.length || todayProducts.length" class="bh-catalog-section" aria-labelledby="bh-catalog-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <div class="bh-kicker">Marketplace Catalog</div>
                        <h2 id="bh-catalog-title" class="bh-section-title">{{ labels.featuredProducts || 'Certified Equipment Catalog' }}</h2>
                        <p class="bh-section-lead">{{ labels.featuredDescription || 'High-efficiency inverters, storage batteries, and solar hardware available for immediate order.' }}</p>
                    </div>
                    <a :href="cardRoutes.search" class="bh-section-link">
                        <span>{{ labels.exploreProducts || 'Explore All Products' }}</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- Products Grid -->
                <div class="bh-catalog-grid">
                    <ProductCard
                        v-for="product in (featuredProducts.length ? featuredProducts : todayProducts)"
                        :key="product.id"
                        :product="product"
                        :routes="cardRoutes"
                        :labels="labels"
                        :user="user"
                        :csrf-token="csrfToken"
                        @quick-view="quickViewProductId = $event"
                        @notice="notice = $event"
                    />
                </div>
            </div>
        </section>

        <!-- Best Selling Section (if available) -->
        <section v-if="bestSellingProducts.length" class="bh-catalog-section bh-catalog-section--alt" aria-labelledby="bh-best-selling-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <div class="bh-kicker">High-Demand Equipment</div>
                        <h2 id="bh-best-selling-title" class="bh-section-title">{{ labels.bestSelling || 'Top Performing Commercial Hardware' }}</h2>
                        <p class="bh-section-lead">High-yield solar equipment trusted by commercial contractors and EPC installers across Pakistan.</p>
                    </div>
                    <a :href="`${cardRoutes.search || '/shop'}?sort_by=popular`" class="bh-section-link">
                        <span>View All High-Yield Hardware</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bh-catalog-grid">
                    <ProductCard
                        v-for="product in bestSellingProducts"
                        :key="product.id"
                        :product="product"
                        :routes="cardRoutes"
                        :labels="labels"
                        :user="user"
                        :csrf-token="csrfToken"
                        @quick-view="quickViewProductId = $event"
                        @notice="notice = $event"
                    />
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 6: HIGH-CONTRAST MIDNIGHT NAVY B2B PROCUREMENT DESK               -->
        <!-- ========================================================================= -->
        <section class="bh-b2b-desk" aria-labelledby="bh-b2b-desk-title">
            <div class="bh-container">
                <div class="bh-b2b-desk__inner">
                    <div class="bh-b2b-desk__copy">
                        <div class="bh-b2b-badge">
                            <span class="bh-pulse-dot" aria-hidden="true"></span>
                            <span>Enterprise &amp; EPC Contracting Desk</span>
                        </div>
                        <h2 id="bh-b2b-desk-title" class="bh-b2b-title">
                            Supplying a Commercial Solar Project, Factory or Housing Society?
                        </h2>
                        <p class="bh-b2b-lead">
                            Connect directly with authorized manufacturer distribution channels. Submit your Bill of Quantities (BOQ) for wholesale tier pricing, verified FBR sales tax invoices, and priority container logistics.
                        </p>
                    </div>

                    <div class="bh-b2b-desk__actions">
                        <a :href="cardRoutes.sellers || '/seller/login'" class="bh-hero-btn bh-hero-btn--primary">
                            <span>Submit BOQ &amp; Request Tender Pricing</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a :href="cardRoutes.support || '/support'" class="bh-hero-btn bh-hero-btn--secondary">
                            <span>B2B Engineering Assistance</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 7: AUTHORIZED TIER-1 MANUFACTURER BRAND HUB                        -->
        <!-- ========================================================================= -->
        <section v-if="brands.length" class="bh-brand-hub" aria-labelledby="bh-brand-hub-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <div class="bh-kicker">Distribution Network</div>
                        <h2 id="bh-brand-hub-title" class="bh-section-title">Authorized Manufacturer Partners</h2>
                        <p class="bh-section-lead">Genuine global Tier-1 manufacturers with certified sales warranties and technical support in Pakistan.</p>
                    </div>
                    <a :href="cardRoutes.brands" class="bh-section-link">
                        <span>View All Brands</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bh-brand-grid">
                    <a
                        v-for="brand in brands"
                        :key="brand.id"
                        :href="brand.href"
                        class="bh-brand-card"
                    >
                        <div class="bh-brand-card__image">
                            <img :src="brand.imageUrl" :alt="brand.name" loading="lazy" decoding="async">
                        </div>
                        <div class="bh-brand-card__meta">
                            <span class="bh-brand-card__name">{{ brand.name }}</span>
                            <span class="bh-brand-card__status">
                                <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                                <span>Authorized Partner</span>
                            </span>
                        </div>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <QuickViewDialog
        :product-id="quickViewProductId"
        :routes="cardRoutes"
        :labels="labels"
        @close="quickViewProductId = null"
        @cart-added="count => window.dispatchEvent(new CustomEvent('bighouz:cart-count', { detail: count }))"
    />
    <p v-if="notice" class="bh-home__notice" :class="`bh-home__notice--${notice.type}`" role="status" aria-live="polite">{{ notice.message }}</p>
</template>

<style scoped>
/* ========================================================================= */
/* SHARED CONTAINERS & TYPOGRAPHY TOKENS                                     */
/* ========================================================================= */
.bh-home {
    background: #F8FAFC;
    color: #0F172A;
    font-family: var(--bh-font-interface, 'Inter', system-ui, sans-serif);
    overflow-x: clip;
}

.bh-container {
    width: min(1320px, calc(100% - 32px));
    margin-inline: auto;
    box-sizing: border-box;
}

.bh-section-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.bh-kicker {
    display: inline-block;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--bh-brand, #a91560);
    margin-bottom: 6px;
}

.bh-section-title {
    margin: 0;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: clamp(22px, 2.2vw, 30px);
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.02em;
    line-height: 1.2;
}

.bh-section-lead {
    margin: 6px 0 0;
    font-size: 14px;
    color: #64748B;
    max-width: 620px;
    line-height: 1.5;
}

.bh-section-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--bh-brand, #a91560);
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    transition: transform 0.15s ease;
}

.bh-section-link:hover {
    text-decoration: underline;
    transform: translateX(2px);
}

.bh-pulse-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #10B981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
    display: inline-block;
}

/* ========================================================================= */
/* 0. CONTRACT OVERRIDES & FULL-BLEED CANVASES                              */
/* ========================================================================= */
:global(body.bh-homepage .bh-storefront-shell__main),
:global(.bh-homepage .bh-storefront-shell__main) {
    width: 100% !important;
    max-width: 100% !important;
    margin-inline: 0 !important;
    padding-inline: 0 !important;
    padding-block-start: 0 !important;
}

.bh-discovery {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    border-radius: 0 !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
}

.bh-hero-telemetry.bh-equipment-guide {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    border-top: 1px solid rgba(255, 255, 255, 0.12) !important;
    padding: 20px 0 0 !important;
    margin: 0 !important;
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 20px !important;
    border-radius: 0 !important;
}

.bh-trust-rail.bh-buying-strip {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    background: #FFFFFF !important;
    border: none !important;
    border-bottom: 1px solid #E2E8F0 !important;
    border-radius: 0 !important;
    padding: 28px 0 !important;
    box-shadow: none !important;
}

.bh-catalog-finder {
    display: none !important;
}

/* ========================================================================= */
/* 1. HERO SHOWCASE                                                          */
/* ========================================================================= */
.bh-hero-showcase.bh-equipment-hero {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    border-radius: 0 !important;
    background: linear-gradient(135deg, #061529 0%, #081B33 50%, #0D264A 100%) !important;
    border: none !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    box-shadow: none !important;
}

.bh-hero-showcase {
    background: linear-gradient(135deg, #061529 0%, #081B33 50%, #0D264A 100%);
    color: #FFFFFF;
    padding: clamp(36px, 4.5vw, 64px) 0;
    position: relative;
    overflow: hidden;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.bh-hero-showcase__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: clamp(32px, 4vw, 64px);
    align-items: center;
}

.bh-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.16);
    padding: 6px 14px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 650;
    color: #E2E8F0;
    margin-bottom: 18px;
    backdrop-filter: blur(8px);
}

.bh-hero-title {
    margin: 0;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: clamp(32px, 3.4vw, 48px);
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -0.025em;
    color: #FFFFFF;
}

.bh-hero-lead {
    margin: 16px 0 24px;
    font-size: clamp(14px, 1.1vw, 16px);
    line-height: 1.6;
    color: #94A3B8;
    max-width: 540px;
}

.bh-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 28px;
}

.bh-hero-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 44px;
    padding: 0 22px;
    border-radius: 8px;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
}

.bh-hero-btn--primary {
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%));
    color: #FFFFFF !important;
    border: 1px solid rgba(130, 13, 68, 0.35);
    box-shadow: 0 4px 14px rgba(169, 21, 96, 0.35);
}

.bh-hero-btn--primary:hover {
    background: var(--bh-gradient-action-hover, linear-gradient(135deg, #c41a70 0%, #a8145d 52%, #8d0e4a 100%));
    box-shadow: 0 6px 20px rgba(169, 21, 96, 0.45);
    transform: translateY(-1px);
}

.bh-hero-btn--secondary {
    background: rgba(255, 255, 255, 0.08);
    color: #FFFFFF !important;
    border: 1px solid rgba(255, 255, 255, 0.20);
    backdrop-filter: blur(8px);
}

.bh-hero-btn--secondary:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.35);
    transform: translateY(-1px);
}

.bh-hero-telemetry {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.10);
}

.bh-telemetry-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: #CBD5E1;
}

.bh-telemetry-item i {
    color: #38BDF8;
    font-size: 13px;
}

/* 3D Hardware Stage */
.bh-hero-stage {
    position: relative;
    min-height: 420px;
    display: flex;
    align-items: center;
    justify-content: center;
    isolation: isolate;
}

.bh-stage-glow {
    position: absolute;
    inset: -15% -15%;
    background: radial-gradient(circle at center, rgba(56, 189, 248, 0.22) 0%, rgba(13, 38, 74, 0.45) 45%, transparent 70%);
    filter: blur(45px);
    z-index: 1;
}

.bh-stage-pod {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 16px;
    padding: 24px;
    backdrop-filter: blur(16px);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 1px rgba(255, 255, 255, 0.15);
}

.bh-stage-item {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.25);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.bh-stage-item:hover {
    transform: translateY(-4px) scale(1.02);
}

.bh-stage-hardware {
    max-height: 240px;
    max-width: 200px;
    width: auto;
    height: auto;
    object-fit: contain;
    display: block;
}

.bh-floating-pill {
    position: absolute;
    z-index: 10;
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(8, 27, 51, 0.85);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 8px;
    padding: 8px 14px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
    animation: bh-float 4s ease-in-out infinite alternate;
}

.bh-floating-pill--top {
    top: 20px;
    left: -10px;
}

.bh-floating-pill--bottom {
    bottom: 25px;
    right: -10px;
    animation-delay: 2s;
}

.bh-floating-pill__icon {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    background: rgba(169, 21, 96, 0.3);
    color: #F43F5E;
    display: grid;
    place-items: center;
    font-size: 13px;
}

.bh-floating-pill--bottom .bh-floating-pill__icon {
    background: rgba(16, 185, 129, 0.25);
    color: #10B981;
}

.bh-floating-pill__text strong {
    display: block;
    font-size: 12px;
    color: #FFFFFF;
}

.bh-floating-pill__text small {
    display: block;
    font-size: 10.5px;
    color: #94A3B8;
}

@keyframes bh-float {
    from { transform: translateY(0); }
    to { transform: translateY(-8px); }
}

/* ========================================================================= */
/* 2. HIGH-YIELD TRUST RAIL                                                  */
/* ========================================================================= */
.bh-trust-rail {
    background: #FFFFFF;
    border-bottom: 1px solid #E2E8F0;
    padding: 24px 0;
}

.bh-trust-rail__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

.bh-trust-card {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 8px;
}

.bh-trust-card__icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #F1F5F9;
    color: #081B33;
    display: grid;
    place-items: center;
    font-size: 17px;
    flex-shrink: 0;
    transition: background 0.2s ease, color 0.2s ease;
}

.bh-trust-card:hover .bh-trust-card__icon {
    background: #081B33;
    color: #FFFFFF;
}

.bh-trust-card__body strong {
    display: block;
    font-size: 13.5px;
    font-weight: 750;
    color: #0F172A;
    margin-bottom: 3px;
}

.bh-trust-card__body p {
    margin: 0;
    font-size: 12px;
    line-height: 1.45;
    color: #64748B;
}

/* ========================================================================= */
/* 3. INDUSTRIAL DEPARTMENT MATRIX                                           */
/* ========================================================================= */
.bh-dept-matrix {
    padding: 56px 0;
    background: #F8FAFC;
}

.bh-dept-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 16px;
}

.bh-dept-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.04);
}

.bh-dept-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px -6px rgba(8, 27, 51, 0.10);
    border-color: rgba(169, 21, 96, 0.35);
}

.bh-dept-card__visual {
    height: 120px;
    background: #F1F5F9;
    display: grid;
    place-items: center;
    padding: 12px;
    overflow: hidden;
}

.bh-dept-card__visual img {
    max-height: 96px;
    max-width: 90%;
    object-fit: contain;
    transition: transform 0.25s ease;
}

.bh-dept-card:hover .bh-dept-card__visual img {
    transform: scale(1.06);
}

.bh-dept-card__content {
    padding: 14px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.bh-dept-card__spec {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 700;
    color: var(--bh-brand, #a91560);
    margin-bottom: 4px;
}

.bh-dept-card__name {
    margin: 0 0 4px;
    font-size: 13.5px;
    font-weight: 750;
    color: #0F172A;
    line-height: 1.3;
}

.bh-dept-card__sub {
    margin: 0 0 12px;
    font-size: 11.5px;
    color: #64748B;
    line-height: 1.35;
}

.bh-dept-card__action {
    margin-top: auto;
    font-size: 11.5px;
    font-weight: 700;
    color: #0F172A;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: color 0.15s ease;
}

.bh-dept-card:hover .bh-dept-card__action {
    color: var(--bh-brand, #a91560);
}

/* ========================================================================= */
/* 4. INTERACTIVE APPLICATION SIZING HUB                                     */
/* ========================================================================= */
.bh-app-hub {
    padding: 56px 0;
    background: #FFFFFF;
    border-top: 1px solid #E2E8F0;
    border-bottom: 1px solid #E2E8F0;
}

.bh-app-tabs {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}

.bh-app-tab {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    background: #F8FAFC;
    border: 1.5px solid #E2E8F0;
    border-radius: 8px;
    cursor: pointer;
    text-align: left;
    transition: all 0.2s ease;
}

.bh-app-tab i {
    font-size: 18px;
    color: #64748B;
}

.bh-app-tab span {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
    flex: 1;
}

.bh-tab-badge {
    font-size: 11px;
    font-weight: 650;
    color: #64748B;
    background: #E2E8F0;
    padding: 3px 8px;
    border-radius: 4px;
}

.bh-app-tab.is-active {
    background: #081B33;
    border-color: #081B33;
    box-shadow: 0 4px 12px rgba(8, 27, 51, 0.15);
}

.bh-app-tab.is-active i {
    color: #38BDF8;
}

.bh-app-tab.is-active span {
    color: #FFFFFF;
}

.bh-app-tab.is-active .bh-tab-badge {
    background: rgba(56, 189, 248, 0.2);
    color: #38BDF8;
}

.bh-app-showcase {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.8fr);
    gap: 36px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 36px;
    align-items: center;
}

.bh-app-capacity-tag {
    display: inline-block;
    font-size: 12px;
    font-weight: 750;
    color: var(--bh-brand, #a91560);
    background: rgba(169, 21, 96, 0.08);
    padding: 3px 10px;
    border-radius: 4px;
    margin-bottom: 12px;
}

.bh-app-title {
    margin: 0 0 12px;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: 24px;
    font-weight: 800;
    color: #0F172A;
}

.bh-app-lead {
    margin: 0 0 20px;
    font-size: 14.5px;
    line-height: 1.6;
    color: #475569;
}

.bh-app-checklist {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 28px;
}

.bh-checklist-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #1E293B;
}

.bh-checklist-item i {
    color: #10B981;
    font-size: 14px;
}

.bh-app-showcase__visual {
    height: 260px;
    border-radius: 8px;
    overflow: hidden;
    background: #E2E8F0;
}

.bh-app-showcase__visual img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* ========================================================================= */
/* 5. CATALOG GRIDS                                                          */
/* ========================================================================= */
.bh-catalog-section {
    padding: 56px 0;
}

.bh-catalog-section--alt {
    background: #FFFFFF;
    border-top: 1px solid #E2E8F0;
}

.bh-catalog-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

/* ========================================================================= */
/* 6. HIGH-CONTRAST B2B PROCUREMENT DESK                                     */
/* ========================================================================= */
.bh-b2b-desk {
    background: #081B33;
    color: #FFFFFF;
    padding: 56px 0;
    position: relative;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.bh-b2b-desk__inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 40px;
    flex-wrap: wrap;
}

.bh-b2b-desk__copy {
    max-width: 680px;
}

.bh-b2b-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.16);
    padding: 4px 12px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 700;
    color: #E2E8F0;
    margin-bottom: 14px;
}

.bh-b2b-title {
    margin: 0 0 12px;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: clamp(22px, 2.3vw, 32px);
    font-weight: 800;
    line-height: 1.25;
    color: #FFFFFF;
}

.bh-b2b-lead {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.6;
    color: #94A3B8;
}

.bh-b2b-desk__actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    flex-shrink: 0;
}

/* ========================================================================= */
/* 7. AUTHORIZED BRAND HUB                                                   */
/* ========================================================================= */
.bh-brand-hub {
    padding: 56px 0 64px;
    background: #F8FAFC;
    border-top: 1px solid #E2E8F0;
}

.bh-brand-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.bh-brand-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px 20px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.04);
}

.bh-brand-card:hover {
    transform: translateY(-2px);
    border-color: rgba(169, 21, 96, 0.35);
    box-shadow: 0 8px 16px -4px rgba(8, 27, 51, 0.08);
}

.bh-brand-card__image {
    width: 64px;
    height: 48px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.bh-brand-card__image img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.bh-brand-card__meta {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.bh-brand-card__name {
    font-size: 14px;
    font-weight: 750;
    color: #0F172A;
}

.bh-brand-card__status {
    font-size: 11px;
    color: #10B981;
    font-weight: 650;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* ========================================================================= */
/* RESPONSIVE DESIGN (< 1200px, < 992px, < 640px)                            */
/* ========================================================================= */
@media (max-width: 1199.98px) {
    .bh-dept-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .bh-brand-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 991.98px) {
    .bh-hero-showcase__grid {
        grid-template-columns: 1fr;
    }
    .bh-hero-showcase__visual {
        min-height: 280px;
        order: -1;
    }
    .bh-hero-stage {
        min-height: 280px;
    }
    .bh-stage-hardware--inverter {
        max-height: 220px;
    }
    .bh-stage-hardware--battery {
        max-height: 240px;
    }
    .bh-trust-rail__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .bh-app-tabs {
        grid-template-columns: 1fr;
    }
    .bh-app-showcase {
        grid-template-columns: 1fr;
        padding: 24px;
    }
    .bh-app-showcase__visual {
        height: 200px;
    }
    .bh-catalog-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .bh-b2b-desk__actions {
        width: 100%;
        flex-direction: row;
        flex-wrap: wrap;
    }
    .bh-brand-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 639.98px) {
    .bh-dept-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .bh-trust-rail__grid {
        grid-template-columns: 1fr;
    }
    .bh-app-checklist {
        grid-template-columns: 1fr;
    }
    .bh-catalog-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .bh-hero-actions {
        flex-direction: column;
    }
    .bh-hero-btn {
        width: 100%;
    }
    .bh-b2b-desk__actions {
        flex-direction: column;
    }
    .bh-b2b-desk__actions .bh-hero-btn {
        width: 100%;
    }
    .bh-floating-pill {
        display: none;
    }
}
</style>
