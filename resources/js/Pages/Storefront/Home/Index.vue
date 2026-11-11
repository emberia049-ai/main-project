<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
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
const heroPowerStageSrc = computed(() => props.precisionImages?.heroPowerStage || '/assets/img/precision/hero_power_stage.png')

// =========================================================================
// HERO 3-SLIDE INTERACTIVE PRECISION CAROUSEL
// =========================================================================
const activeSlideIndex = ref(0)
const isPaused = ref(false)
let heroTimer = null
let touchStartX = 0

const carouselSlides = [
    {
        id: 'inverters-storage',
        badge: 'Tier-1 Solar & Industrial Power Hub',
        badgeDotClass: 'bh-pulse-dot--cyan',
        titlePrefix: 'Precision Equipment for ',
        titleHighlight: 'High-Yield Energy',
        titleSuffix: ' Projects.',
        lead: 'Direct procurement of certified hybrid & on-grid inverters, Tier-1 N-Type TOPCon bifacial panels, and high-voltage lithium ESS storage from verified distributors.',
        primaryCtaText: 'Explore Inverters & Storage',
        primaryCtaHref: props.inverterUrl || '/search?keyword=inverter',
        primaryCtaIcon: 'fa-solid fa-arrow-right',
        secondaryCtaText: 'Request Bulk Tender Quote',
        secondaryCtaHref: `${cardRoutes.value.search || '/shop'}?keyword=commercial`,
        secondaryCtaIcon: 'fa-regular fa-file-lines',
        pillars: [
            { icon: 'fa-solid fa-shield-halved', title: 'Official Warranty', sub: 'Manufacturer-backed' },
            { icon: 'fa-solid fa-truck-fast', title: '48h Fast Dispatch', sub: 'Eligible orders' },
            { icon: 'fa-solid fa-file-invoice-dollar', title: 'FBR NTN Invoicing', sub: 'Business-ready billing' }
        ],
        image: '/assets/img/precision/hero_power_stage.png',
        imageAlt: 'Tier-1 Hybrid Solar Inverter and Lithium Battery Storage System with 99.2% Efficiency, IP66 Rating, and IEC Certification',
        imageWidth: 1024,
        imageHeight: 629,
        imageBlend: 'normal',
        themeClass: 'bh-hero-theme--inverter',
        glowColor: 'rgba(0, 242, 254, 0.38)',
        pedestalGlow: 'rgba(0, 242, 254, 0.58)'
    },
    {
        id: 'bifacial-modules',
        badge: 'N-Type TOPCon & Bifacial Generation',
        badgeDotClass: 'bh-pulse-dot--teal',
        titlePrefix: 'Tier-1 Solar Modules for ',
        titleHighlight: 'Maximum Lifetime Yield',
        titleSuffix: '.',
        lead: 'Procure certified double-glass bifacial panels with up to 22.8% module efficiency, zero PID degradation, and verified 30-year linear performance warranties.',
        primaryCtaText: 'Browse Solar Panels',
        primaryCtaHref: '/search?keyword=solar+panel',
        primaryCtaIcon: 'fa-solid fa-solar-panel',
        secondaryCtaText: 'Download Tech Datasheets',
        secondaryCtaHref: `${cardRoutes.value.search || '/shop'}?keyword=pv+structure`,
        secondaryCtaIcon: 'fa-solid fa-file-pdf',
        pillars: [
            { icon: 'fa-solid fa-bolt', title: '22.8% Efficiency', sub: 'N-Type Half-Cut' },
            { icon: 'fa-solid fa-shield-virus', title: 'Dual-Glass IP68', sub: 'Hail & storm rated' },
            { icon: 'fa-solid fa-certificate', title: '30-Yr Warranty', sub: 'Linear power guarantee' }
        ],
        image: '/assets/img/precision/hero_solar_stage.png',
        imageAlt: 'Tier-1 N-Type TOPCon Bifacial Double-Glass Solar Panel with 22.8% Efficiency and 30-Year Performance Warranty',
        imageWidth: 1024,
        imageHeight: 745,
        imageBlend: 'normal',
        themeClass: 'bh-hero-theme--solar',
        glowColor: 'rgba(56, 189, 248, 0.40)',
        pedestalGlow: 'rgba(56, 189, 248, 0.60)'
    },
    {
        id: 'lithium-ess',
        badge: 'High-Voltage Lithium Storage Systems',
        badgeDotClass: 'bh-pulse-dot--indigo',
        titlePrefix: 'Commercial LiFePO4 ESS for ',
        titleHighlight: 'Unbroken Resiliency',
        titleSuffix: '.',
        lead: 'Industrial-grade modular battery cabinets from 50kWh to 1MWh+. Built with Tier-1 cells, active aerosol fire suppression, and intelligent cloud BMS telemetry.',
        primaryCtaText: 'Explore Battery Banks',
        primaryCtaHref: '/search?keyword=battery',
        primaryCtaIcon: 'fa-solid fa-car-battery',
        secondaryCtaText: 'Calculate Storage Capacity',
        secondaryCtaHref: `${cardRoutes.value.search || '/shop'}?keyword=inverter`,
        secondaryCtaIcon: 'fa-solid fa-calculator',
        pillars: [
            { icon: 'fa-solid fa-battery-full', title: '6,000+ Cycles', sub: '90% DoD rated' },
            { icon: 'fa-solid fa-microchip', title: 'Active BMS 1C', sub: '10ms UPS switchover' },
            { icon: 'fa-solid fa-cubes-stacked', title: 'Modular 1MWh+', sub: 'Utility scalable' }
        ],
        image: '/assets/img/precision/hero_battery_stage.png',
        imageAlt: 'High-Voltage Commercial Lithium LiFePO4 Battery Energy Storage Cabinet with 6000+ Cycles and Active 1C BMS',
        imageWidth: 1024,
        imageHeight: 682,
        imageBlend: 'normal',
        themeClass: 'bh-hero-theme--battery',
        glowColor: 'rgba(6, 182, 212, 0.42)',
        pedestalGlow: 'rgba(6, 182, 212, 0.58)'
    }
]

const currentSlide = computed(() => carouselSlides[activeSlideIndex.value] || carouselSlides[0])

const nextSlide = () => {
    activeSlideIndex.value = (activeSlideIndex.value + 1) % carouselSlides.length
}

const prevSlide = () => {
    activeSlideIndex.value = (activeSlideIndex.value - 1 + carouselSlides.length) % carouselSlides.length
}

const goToSlide = (idx) => {
    activeSlideIndex.value = idx
}

const pauseHero = () => {
    isPaused.value = true
}

const resumeHero = () => {
    isPaused.value = false
}

const onHeroTouchStart = (e) => {
    touchStartX = e.changedTouches?.[0]?.screenX || 0
}

const onHeroTouchEnd = (e) => {
    const endX = e.changedTouches?.[0]?.screenX || 0
    const diff = endX - touchStartX
    if (Math.abs(diff) > 45) {
        if (diff > 0) prevSlide()
        else nextSlide()
    }
}

onMounted(() => {
    heroTimer = setInterval(() => {
        if (!isPaused.value) {
            nextSlide()
        }
    }, 7000)
})

onUnmounted(() => {
    if (heroTimer) clearInterval(heroTimer)
})

// Application Sizing Active Tab
const activeAppTab = ref('residential')

const appTabs = [
    {
        id: 'residential',
        title: 'Residential Solar & Backup',
        capacity: '5kW – 15kW Hybrid',
        lead: 'Engineered for villas and homes. Enjoy seamless 10ms UPS switchover during outages, smart zero-export net metering, and scalable modular LiFePO4 battery storage.',
        query: 'hybrid+inverter',
        systemImage: '/assets/img/precision/hero_power_stage.png',
        systemAlt: 'Residential Hybrid Inverter and Battery System',
        systemSubtitle: 'Hybrid Inverter + Modular LiFePO4 ESS System',
        credentialBadge1: '10ms UPS Switchover',
        credentialBadge2: 'Net Metering Export Ready',
        bom: [
            {
                category: 'Hybrid Inverter',
                title: '6kW / 10kW Hybrid Inverter',
                desc: 'Dual-MPPT string input, 48V/51.2V DC bus, pure sine wave 230V/400V UPS output.',
                chip: 'Browse Inverters',
                query: 'hybrid+inverter',
                icon: 'fa-solid fa-bolt-lightning'
            },
            {
                category: 'Energy Storage (ESS)',
                title: '10.24kWh LiFePO4 Wall ESS',
                desc: '51.2V 200Ah wall-mount battery with integrated smart BMS, 6,000+ lifecycle rating.',
                chip: 'Browse Batteries',
                query: 'battery',
                icon: 'fa-solid fa-car-battery'
            },
            {
                category: 'PV Generation',
                title: '12–16× 585W TOPCon Bifacial Panels',
                desc: 'Tier-1 dual-glass monocrystalline modules delivering 7kWp – 9.3kWp total array yield.',
                chip: 'Browse Solar Panels',
                query: 'solar+panel',
                icon: 'fa-solid fa-solar-panel'
            },
            {
                category: 'Protection & Switchgear',
                title: 'DC/AC Breakers & Lightning SPD',
                desc: '600V DC lightning arrestor SPD, 32A DC isolator, AC Type-B RCCB and manual bypass.',
                chip: 'Browse Protection',
                query: 'switchgear',
                icon: 'fa-solid fa-shield-halved'
            }
        ],
        telemetry: [
            { label: 'Peak Efficiency', value: '98.4%', sub: 'Euro Weighted Efficiency' },
            { label: 'UPS Switchover', value: '< 10ms', sub: 'Zero IT Load Interruption' },
            { label: 'Daily Yield Est.', value: '28 – 45 kWh', sub: 'Based on 4.5 Peak Sun Hours' }
        ],
        schematic: {
            pvVoc: '600V DC Max',
            pvSub: 'Dual MPPT Strings · 12–16 Panels',
            busVoltage: '51.2V DC Low-Voltage Bus',
            engineTitle: 'Power Conversion Hub',
            enginePower: '6kW – 10kW Hybrid Inverter',
            engineStatus: 'Active MPPT Tracking',
            storageTitle: 'Storage & Net Metering',
            storageSub: '10.24kWh LiFePO4 · Export Ready',
            loadsTitle: 'Protected Target Loads',
            loadsSub: 'Villa AC, Refrigeration & Lighting',
            dcPill: 'DC Power · 600V',
            essPill: 'Bidirectional Bus',
            acPill: 'AC Output · 230V'
        }
    },
    {
        id: 'commercial',
        title: 'Commercial Rooftop & Facilities',
        capacity: '20kW – 100kW Three-Phase',
        lead: 'Designed for corporate offices, commercial plazas, and manufacturing plants. Multi-MPPT inverters with generator synchronization to drastically cut peak electricity tariffs.',
        query: 'three+phase',
        systemImage: '/assets/img/precision/hero_battery_stage.png',
        systemAlt: 'Commercial Multi-MPPT Inverter and High-Voltage Storage System',
        systemSubtitle: 'Three-Phase Commercial Inverter + High-Voltage ESS',
        credentialBadge1: 'Multi-MPPT String',
        credentialBadge2: 'DG Generator Sync',
        bom: [
            {
                category: 'Commercial Inverter',
                title: '30kW – 100kW Three-Phase Inverter',
                desc: 'Quad-MPPT commercial string architecture, 1100V DC input, generator fuel-save synchronization.',
                chip: 'Browse Inverters',
                query: 'three+phase',
                icon: 'fa-solid fa-bolt-lightning'
            },
            {
                category: 'High-Voltage Storage',
                title: '30kWh – 60kWh Rackmount LiFePO4 ESS',
                desc: 'Modular high-voltage battery cabinets, active balancing BMS, scalable to 200kWh+.',
                chip: 'Browse Batteries',
                query: 'battery',
                icon: 'fa-solid fa-car-battery'
            },
            {
                category: 'Commercial PV Array',
                title: '60–180× 585W / 710W Dual-Glass Panels',
                desc: 'Heavy-duty industrial bifacial arrays delivering 35kWp – 105kWp high-yield generation.',
                chip: 'Browse Solar Panels',
                query: 'solar+panel',
                icon: 'fa-solid fa-solar-panel'
            },
            {
                category: 'Distribution & ATS Sync',
                title: '1000V DC Combiner + Auto Changeover ATS',
                desc: 'Class-I surge protection, motorized breaker changeovers, smart RS485 SCADA monitoring.',
                chip: 'Browse Switchgear',
                query: 'switchgear',
                icon: 'fa-solid fa-shield-halved'
            }
        ],
        telemetry: [
            { label: 'Peak Efficiency', value: '98.8%', sub: 'Quad MPPT Tracking' },
            { label: 'Diesel Displacement', value: 'Up to 75%', sub: 'Generator Synchronization' },
            { label: 'Daily Yield Est.', value: '140 – 480 kWh', sub: 'Commercial Scale Output' }
        ],
        schematic: {
            pvVoc: '1100V DC High-Voltage Array',
            pvSub: 'Quad MPPT Strings · 60–180 Panels',
            busVoltage: 'HV Modular ESS (400V–800V)',
            engineTitle: 'Power Conversion Hub',
            enginePower: '50kW – 100kW Three-Phase Inverter',
            engineStatus: 'Active MPPT & DG Sync',
            storageTitle: 'Storage & Microgrid Integration',
            storageSub: 'Dual Grid Sync · Diesel Displacement',
            loadsTitle: 'Protected Target Loads',
            loadsSub: 'Factory Machinery, HVAC & Plazas',
            dcPill: 'DC Power · 1000V',
            essPill: 'Bidirectional Bus',
            acPill: 'AC Output · 400V 3Ø'
        }
    },
    {
        id: 'industrial',
        title: 'Industrial & Agricultural Power',
        capacity: '100kW+ & Solar VFD Pumping',
        lead: 'Heavy-duty industrial power and agricultural solar pumping systems. Continuous high-torque VFDs built for high-ambient temperatures and continuous inductive motor loads.',
        query: 'vfd',
        systemImage: '/assets/img/precision/dept_vfd_switchgear.png',
        systemAlt: 'Industrial Solar VFD Pumping Drive and Switchgear',
        systemSubtitle: 'IP65 Inductive Solar Pumping Drive & Protection Cabinet',
        credentialBadge1: 'IP65 Ambient 55°C',
        credentialBadge2: '150% Starting Torque',
        bom: [
            {
                category: 'Solar Pumping VFD',
                title: '11kW – 75kW (15HP – 100HP) IP65 VFD Drive',
                desc: 'Sensorless vector pump controller, dynamic MPPT tracking, soft-start inductive motor protection.',
                chip: 'Browse VFD Drives',
                query: 'vfd',
                icon: 'fa-solid fa-bolt-lightning'
            },
            {
                category: 'Power Architecture',
                title: 'Direct Solar Drive + Grid Bypass',
                desc: 'Continuous day pumping directly from solar PV array without expensive battery degradation.',
                chip: 'Browse Power Systems',
                query: 'industrial',
                icon: 'fa-solid fa-car-battery'
            },
            {
                category: 'Heavy-Duty Ground Array',
                title: '24–150× 585W Heavy-Duty Modules',
                desc: 'Elevated hot-dip galvanized Zn-Al-Mg structures engineered for agricultural terrain and canal banks.',
                chip: 'Browse Mounting Racks',
                query: 'structure',
                icon: 'fa-solid fa-solar-panel'
            },
            {
                category: 'Agricultural Protection',
                title: 'IP65 Weatherproof Switchgear & Dry-Run Sensor',
                desc: 'Well-level water probe sensors, lightning SPD arrestors, auto solar/grid changeover cabinet.',
                chip: 'Browse Protection',
                query: 'protection',
                icon: 'fa-solid fa-shield-halved'
            }
        ],
        telemetry: [
            { label: 'Starting Torque', value: '150% Rated', sub: 'Deep Well Submersible Drive' },
            { label: 'Enclosure Rating', value: 'IP65 Ambient 55°C', sub: 'Field Dust & Storm Proof' },
            { label: 'Irrigation Runtime', value: '7 – 9 hrs/day', sub: 'Zero Fuel Operating Cost' }
        ],
        schematic: {
            pvVoc: '800V DC Optimized PV Array',
            pvSub: 'Direct High-Torque Pumping Strings',
            busVoltage: 'Direct Solar Bus (Battery-free)',
            engineTitle: 'Power Conversion Hub',
            enginePower: '15HP – 100HP Solar VFD Pumping Drive',
            engineStatus: 'Dynamic MPPT & Soft Start',
            storageTitle: 'Dual Input Auto Cabinet',
            storageSub: 'Solar + Grid Changeover Bypass',
            loadsTitle: 'Protected Target Loads',
            loadsSub: 'Submersible & Turbine Tubewell Motors',
            dcPill: 'DC Power · 800V',
            essPill: 'Grid Bypass Line',
            acPill: 'VFD Output · 380V/440V'
        }
    }
]

const currentApp = computed(() => appTabs.find(t => t.id === activeAppTab.value) || appTabs[0])

// =========================================================================
// SECTION 3: UNIVERSAL DYNAMIC EQUIPMENT CATEGORY MATRIX (OPTION 2)
// =========================================================================
const categoryTaxonomyMetadata = {
    'inverter': {
        title: 'Solar Inverters',
        sub: 'On-Grid, Hybrid & Commercial Systems',
        spec: '3kW – 150kW+ · 295+ Models',
        image: '/assets/img/precision/hero_power_stage.png',
        defaultChips: [
            { label: 'Hybrid Inverters', href: '/search?keyword=hybrid+inverter' },
            { label: 'On-Grid String', href: '/search?keyword=on+grid+inverter' },
            { label: 'Commercial 3-Phase', href: '/search?keyword=three+phase' }
        ]
    },
    'batter': {
        title: 'Energy Storage Systems',
        sub: 'High-Voltage LiFePO4 Battery Banks',
        spec: '5kWh – 100kWh+ · 59+ Models',
        image: '/assets/img/precision/hero_battery_stage.png',
        defaultChips: [
            { label: 'Wall-Mount ESS', href: '/search?keyword=lithium+battery' },
            { label: 'Server Rack 48V', href: '/search?keyword=rack+battery' },
            { label: 'High-Voltage Cabinets', href: '/search?keyword=high+voltage' }
        ]
    },
    'solar': {
        title: 'Tier-1 Solar Modules',
        sub: 'N-Type TOPCon & Bifacial Generation',
        spec: '550W – 710W · Dual-Glass',
        image: '/assets/img/precision/hero_solar_stage.png',
        defaultChips: [
            { label: 'N-Type TOPCon', href: '/search?keyword=topcon' },
            { label: 'Bifacial Double-Glass', href: '/search?keyword=bifacial' },
            { label: 'Mono Half-Cut', href: '/search?keyword=solar+panel' }
        ]
    },
    'vfd': {
        title: 'Solar VFDs & Drives',
        sub: 'Inductive Motor Pumping Drives & Soft-Starters',
        spec: 'IP65 Pumping · 7.5kW – 75kW+',
        image: '/assets/img/precision/dept_vfd_switchgear.png',
        defaultChips: [
            { label: 'Solar Pump VFDs', href: '/search?keyword=vfd' },
            { label: 'MPPT Controllers', href: '/search?keyword=mppt' },
            { label: 'PWM Inverters', href: '/search?keyword=pwm' }
        ]
    },
    'wire': {
        title: 'Wires & DC Solar Cables',
        sub: 'XLPO Dual-Insulated Copper & MC4 Couplers',
        spec: '1500V DC TUV · 4mm² & 6mm²',
        image: '/assets/img/precision/dept_solar_cables.png',
        defaultChips: [
            { label: '4mm² Solar Cable', href: '/search?keyword=4mm+cable' },
            { label: '6mm² Heavy-Duty', href: '/search?keyword=6mm+cable' },
            { label: 'MC4 Connectors', href: '/search?keyword=mc4' }
        ]
    },
    'structure': {
        title: 'PV Mounting & Racks',
        sub: 'Anodized Aluminum & Ground Mount Systems',
        spec: 'Storm & Hail Rated · Alum. 6005-T5',
        image: '/assets/img/precision/dept_pv_structure.png',
        defaultChips: [
            { label: 'Aluminum L2/L3', href: '/search?keyword=pv+structure' },
            { label: 'Ground Mount', href: '/search?keyword=ground+mount' },
            { label: 'Mid & End Clamps', href: '/search?keyword=clamp' }
        ]
    },
    'electrical': {
        title: 'Electrical Accessories & Protection',
        sub: 'DC Breakers, Surge SPDs & Combiner Boxes',
        spec: 'IEC 60947 · 1000V DC Protection',
        image: '/uploads/all/g2yVyIKvYh1Aei6fU5PTvl84qcwwxyVT0KqI8MDP.png',
        defaultChips: [
            { label: 'AC Protection', href: '/search?keyword=ac+breaker' },
            { label: 'DC Isolators', href: '/search?keyword=dc+breaker' },
            { label: 'Surge SPDs', href: '/search?keyword=spd' }
        ]
    },
    'light': {
        title: 'LED & Industrial Lighting',
        sub: 'Solar Streetlights, High-Bay & Commercial Floods',
        spec: 'IP66 Waterproof · 50W – 300W',
        image: '/uploads/all/TB1agGBY6Q3KEJRLp1LfJRPetUWONvC2meHhEOUZ.png',
        defaultChips: [
            { label: 'Solar Streetlights', href: '/search?keyword=solar+light' },
            { label: 'Industrial High-Bay', href: '/search?keyword=high+bay' },
            { label: 'LED Floodlights', href: '/search?keyword=flood+light' }
        ]
    },
    'tool': {
        title: 'Tools & Installation Hardware',
        sub: 'MC4 Crimpers, Solar Multimeters & Fasteners',
        spec: 'Contractor Grade Field Hardware',
        image: '/uploads/all/W4PJdZU80rgIn2JAK9WQAW5wN4sYHRvpA1WHLsU0.png',
        defaultChips: [
            { label: 'MC4 Crimpers', href: '/search?keyword=crimper' },
            { label: 'Solar Multimeters', href: '/search?keyword=multimeter' },
            { label: 'Torque Wrenches', href: '/search?keyword=torque' }
        ]
    }
}

const findTaxonomyMeta = (name) => {
    const lower = (name || '').toLowerCase()
    for (const [key, conf] of Object.entries(categoryTaxonomyMetadata)) {
        if (lower.includes(key)) return { ...conf, taxonomyKey: key }
    }
    return null
}

const hardwareFamilies = computed(() => {
    const cats = props.discoveryCategories || []
    if (!cats.length) {
        return Object.values(categoryTaxonomyMetadata).map(conf => ({
            id: conf.title,
            taxonomyKey: conf.title.toLowerCase(),
            title: conf.title,
            sub: conf.sub,
            spec: conf.spec,
            href: conf.defaultChips[0]?.href || '/shop',
            image: conf.image,
            chips: conf.defaultChips
        }))
    }

    const mapped = cats.map(cat => {
        const conf = findTaxonomyMeta(cat.name)
        const subChips = (cat.subcategories && cat.subcategories.length)
            ? cat.subcategories.slice(0, 3).map(sc => ({ label: sc.name, href: sc.href }))
            : (conf?.defaultChips || [])

        return {
            id: cat.id,
            taxonomyKey: conf?.taxonomyKey || 'other',
            title: conf?.title || cat.name,
            sub: conf?.sub || 'Certified Industrial Equipment Category',
            spec: conf?.spec || 'Verified Equipment Classification',
            href: cat.href,
            image: conf?.image || cat.iconUrl || '/assets/img/precision/solution_commercial.webp',
            chips: subChips
        }
    })

    const orderPriority = ['inverter', 'batter', 'solar', 'vfd', 'wire', 'structure', 'electrical', 'light', 'tool']
    mapped.sort((a, b) => {
        const aIdx = orderPriority.indexOf(a.taxonomyKey)
        const bIdx = orderPriority.indexOf(b.taxonomyKey)
        return (aIdx === -1 ? 99 : aIdx) - (bIdx === -1 ? 99 : bIdx)
    })

    return mapped
})

const sortedDiscoveryCategories = computed(() => {
    const list = [...(props.discoveryCategories || [])]
    const orderPriority = ['inverter', 'batter', 'solar', 'vfd', 'wire', 'structure', 'electrical', 'light', 'tool']
    list.sort((a, b) => {
        const aKey = (a.name || '').toLowerCase()
        const bKey = (b.name || '').toLowerCase()
        const aIdx = orderPriority.findIndex(k => aKey.includes(k))
        const bIdx = orderPriority.findIndex(k => bKey.includes(k))
        return (aIdx === -1 ? 99 : aIdx) - (bIdx === -1 ? 99 : bIdx)
    })
    return list
})

// Marketplace story & SKIN visuals — drop transparent PNGs at these paths (see asset brief in mission notes).
const marketplaceAssets = {
    platformOrbit: '/assets/img/marketplace/platform-laptop-orbit.png',
    skinChip: '/assets/img/marketplace/skin-chip-glow.png',
}
const marketplaceAssetMissing = ref({ platform: false, skin: false })
const markMarketplaceAssetMissing = (key) => {
    marketplaceAssetMissing.value[key] = true
}

/** Precision-industrial sections stay in code but off the fold until explicitly enabled. */
const showIndustrialDepth = ref(false)

const platformRibbon = [
    { icon: 'fa-solid fa-sitemap', title: 'Structured Product Information', sub: 'SKIN™ catalog identity' },
    { icon: 'fa-solid fa-network-wired', title: 'Connected Business Network', sub: 'Brands · sellers · stores' },
    { icon: 'fa-solid fa-layer-group', title: 'Multi-Tier Commerce', sub: 'Retail & wholesale paths' },
    { icon: 'fa-solid fa-chart-line', title: 'Business Growth for All', sub: 'More channels & customers' },
]

const growPartnerCards = computed(() => [
    {
        id: 'brands',
        title: 'For Brands',
        lead: 'Publish structured SKIN product lines, control lineage, and reach verified sellers nationwide.',
        href: cardRoutes.value.becomePartner || cardRoutes.value.sellers || '/seller/login',
        icon: 'fa-solid fa-award',
    },
    {
        id: 'sellers',
        title: 'For Sellers',
        lead: 'Import upstream catalogs, set store pricing, and fulfill with transparent commission rules.',
        href: cardRoutes.value.sellers || '/seller/login',
        icon: 'fa-solid fa-store',
    },
    {
        id: 'stores',
        title: 'For Stores',
        lead: 'Retail-ready storefronts with mapped inventory, delivery partners, and buyer trust signals.',
        href: cardRoutes.value.stores || cardRoutes.value.search || '/shop',
        icon: 'fa-solid fa-shop',
    },
])

const skinChecklist = [
    'Structured Product Information',
    'Connected Product Lineage',
    'Multi-Tier Commerce',
    'Greater Trust & Efficiency',
]

const ecosystemCtaPillars = [
    { icon: 'fa-solid fa-users', title: 'More Customers', sub: 'Reach verified buyers across Pakistan' },
    { icon: 'fa-solid fa-share-nodes', title: 'More Channels', sub: 'Mapped sellers, stores, and brands' },
    { icon: 'fa-solid fa-arrow-trend-up', title: 'More Growth', sub: 'Transparent SKIN-linked catalog margins' },
]

// =========================================================================
// SECTION 5: THE UNIFIED POWER EQUIPMENT HUB COMPUTED LOGIC (OPTION 1)
// =========================================================================
const activeCatalogTab = ref('all')

const allCatalogProducts = computed(() => {
    const list = [...props.featuredProducts]
    const seen = new Set(list.map(p => p.id))
    for (const p of props.bestSellingProducts) {
        if (!seen.has(p.id)) {
            list.push(p)
            seen.add(p.id)
        }
    }
    return list
})

const storageProducts = computed(() => {
    return allCatalogProducts.value.filter(p => {
        const name = (p.name || '').toLowerCase()
        const isBattery = name.includes('battery') || name.includes('luna') || name.includes('lifepo4') || name.includes('ess') || name.includes('lynx') || name.includes('lfp')
        return isBattery && !name.includes('inverter')
    })
})

const inverterProducts = computed(() => {
    return allCatalogProducts.value.filter(p => {
        const name = (p.name || '').toLowerCase()
        const isBattery = (name.includes('battery') || name.includes('luna') || name.includes('lifepo4') || name.includes('ess') || name.includes('lynx') || name.includes('lfp')) && !name.includes('inverter')
        if (isBattery) return false
        return name.includes('inverter') || name.includes('spe ') || name.includes('sun2000') || name.includes('gw') || name.includes('solis') || name.includes('growatt')
    })
})

const solarPanelProducts = computed(() => {
    return allCatalogProducts.value.filter(p => {
        const name = (p.name || '').toLowerCase()
        return name.includes('panel') || name.includes('bifacial') || name.includes('topcon') || name.includes('canadian')
    })
})

const dealProducts = computed(() => {
    if (props.todayProducts.length) return props.todayProducts
    return allCatalogProducts.value.filter(p => (p.discountPercent && p.discountPercent > 0) || p.isWholesale)
})

const catalogTabs = computed(() => {
    const tabs = [
        { id: 'all', label: 'All Equipment', count: allCatalogProducts.value.length },
    ]
    if (props.todayProducts.length > 0 || dealProducts.value.length > 0) {
        tabs.push({
            id: 'deals',
            label: "⚡ Today's Deals",
            count: dealProducts.value.length,
            isHot: true
        })
    }
    if (inverterProducts.value.length > 0) {
        tabs.push({ id: 'inverters', label: 'Inverters & Drives', count: inverterProducts.value.length })
    }
    if (storageProducts.value.length > 0) {
        tabs.push({ id: 'storage', label: 'Battery ESS Storage', count: storageProducts.value.length })
    }
    if (solarPanelProducts.value.length > 0) {
        tabs.push({ id: 'panels', label: 'Solar Modules', count: solarPanelProducts.value.length })
    }
    if (props.bestSellingProducts.length > 0) {
        tabs.push({ id: 'commercial', label: 'High-Demand Commercial', count: props.bestSellingProducts.length })
    }
    return tabs
})

const displayedCatalogProducts = computed(() => {
    if (activeCatalogTab.value === 'deals') {
        return dealProducts.value.slice(0, 12)
    }
    if (activeCatalogTab.value === 'inverters') {
        return inverterProducts.value.slice(0, 12)
    }
    if (activeCatalogTab.value === 'storage') {
        return storageProducts.value.slice(0, 12)
    }
    if (activeCatalogTab.value === 'panels') {
        return solarPanelProducts.value.slice(0, 12)
    }
    if (activeCatalogTab.value === 'commercial') {
        return props.bestSellingProducts.slice(0, 12)
    }
    return allCatalogProducts.value.slice(0, 12)
})

const hasCatalogProducts = computed(() => allCatalogProducts.value.length > 0)
const totalCatalogCount = computed(() => allCatalogProducts.value.length)

// =========================================================================
// SECTION 7: AUTHORIZED TIER-1 MANUFACTURER BRAND HUB METADATA
// =========================================================================
const brandMetaMap = {
    'Trina Solar': { domain: 'Tier-1 PV Modules & Cells', badge: 'Tier-1 Module OEM' },
    'Solis': { domain: 'String & Commercial Inverters', badge: 'Authorized Partner' },
    'SolarMax': { domain: 'Hybrid Inverters & PV Solutions', badge: 'Verified Partner' },
    'Pakistan Cables': { domain: '99.9% Electrolytic Copper Cables', badge: 'Certified Cable Partner' },
    'Jinko Solar': { domain: 'N-Type TOPCon Bifacial Panels', badge: 'Tier-1 Solar OEM' },
    'Inverex': { domain: 'Hybrid Inverters & Energy Storage', badge: 'Authorized Partner' },
    'Growatt': { domain: 'Hybrid & Commercial Inverters', badge: 'Direct Partner' },
    'GoodWe': { domain: 'Smart Inverters & ESS Storage', badge: 'Authorized Partner' },
    'Fox': { domain: 'Modular ESS & High-Voltage Batteries', badge: 'ESS Systems Partner' },
    'CanadianSolar': { domain: 'High-Efficiency Bifacial Modules', badge: 'Tier-1 Global OEM' },
    'BYD': { domain: 'Premium LiFePO4 Energy Storage', badge: 'Official Battery Partner' }
}

const getBrandMeta = (name) => {
    return brandMetaMap[name] || {
        domain: 'Authorized Power Equipment Partner',
        badge: 'Verified Partner'
    }
}
</script>

<template>
    <Head :title="pageTitle"><meta v-if="pageDescription" head-key="description" name="description" :content="pageDescription"></Head>
    <main class="bh-page bh-home" id="main-content">

        <!-- PRIMARY HERO — marketplace story (design mockup) -->
        <section class="bh-marketplace-hero bh-platform-story" aria-labelledby="bh-home-title">
            <div class="bh-marketplace-hero__waves" aria-hidden="true"></div>
            <div class="bh-container bh-platform-story__grid">
                <div class="bh-platform-story__copy">
                    <h1 id="bh-home-title" class="bh-platform-story__title bh-marketplace-hero__title">
                        One Platform. <span class="bh-platform-story__accent">Multiple Opportunities.</span>
                    </h1>
                    <p class="bh-platform-story__lead bh-marketplace-hero__lead">
                        Connecting Brands, Sellers, Stores and Buyers through a smarter, more connected commerce ecosystem.
                    </p>
                    <div class="bh-platform-story__ctas">
                        <a :href="cardRoutes.search || '/shop'" class="bh-hero-btn bh-hero-btn--magenta">
                            <span>Explore Marketplace</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a :href="cardRoutes.sellerJoin || cardRoutes.becomePartner || '/shops/create'" class="bh-hero-btn bh-hero-btn--magenta-outline">
                            <span>Become a Partner</span>
                        </a>
                    </div>
                </div>
                <div class="bh-platform-story__visual">
                    <div
                        v-if="marketplaceAssetMissing.platform"
                        class="bh-visual-placeholder"
                        role="img"
                        aria-label="Placeholder for marketplace orbit artwork"
                    >
                        <span class="bh-visual-placeholder__tag">PNG needed</span>
                        <p class="bh-visual-placeholder__title">platform-laptop-orbit.png</p>
                    </div>
                    <img
                        v-else
                        class="bh-platform-story__img"
                        :src="marketplaceAssets.platformOrbit"
                        width="1024"
                        height="720"
                        alt="Laptop on a glowing platform surrounded by brand, seller, store, and buyer nodes"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                        @error="markMarketplaceAssetMissing('platform')"
                    />
                </div>
            </div>
        </section>

        <section class="bh-marketplace-ribbon bh-marketplace-ribbon--hero" aria-label="Platform value pillars">
            <div class="bh-container">
                <ul class="bh-marketplace-ribbon__list">
                    <li v-for="(item, idx) in platformRibbon" :key="idx" class="bh-marketplace-ribbon__item">
                        <span class="bh-marketplace-ribbon__icon" aria-hidden="true"><i :class="item.icon"></i></span>
                        <div class="bh-marketplace-ribbon__body">
                            <strong>{{ item.title }}</strong>
                            <span>{{ item.sub }}</span>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- IMMEDIATE CATEGORY ICON RAIL (DIRECT SHOP BY CATEGORY QUICK JUMP)         -->
        <!-- ========================================================================= -->
        <section v-if="sortedDiscoveryCategories.length" class="bh-category-rail" aria-label="Quick Category Directory">
            <div class="bh-container">
                <div class="bh-category-rail__header">
                    <div class="bh-category-rail__title-group">
                        <h2 class="bh-category-rail__heading">Explore Product Categories</h2>
                    </div>
                    <a :href="cardRoutes.categories || '/categories'" class="bh-category-rail__link">
                        <span>View All Categories ({{ sortedDiscoveryCategories.length }})</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bh-category-rail__grid" role="list">
                    <a
                        v-for="cat in sortedDiscoveryCategories"
                        :key="cat.id"
                        :href="cat.href"
                        class="bh-category-rail__tile"
                        role="listitem"
                        :aria-label="`Browse ${cat.name}`"
                    >
                        <div class="bh-category-rail__icon-pod">
                            <img
                                v-if="cat.iconUrl"
                                :src="cat.iconUrl"
                                :alt="cat.name"
                                loading="lazy"
                                decoding="async"
                                class="bh-category-rail__img"
                            >
                            <i v-else class="fa-solid fa-shapes" aria-hidden="true"></i>
                        </div>
                        <span class="bh-category-rail__name">{{ cat.name }}</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Industrial depth (off by default — mockup is marketplace-first) -->
        <section v-if="showIndustrialDepth" class="bh-trust-rail bh-buying-strip" aria-label="Industrial Marketplace Pillars">
            <div class="bh-container">
                <div class="bh-trust-rail__grid">
                    <div class="bh-trust-card" tabindex="0" role="article" aria-label="Hardware Integrity: 100% genuine Tier-1 solar equipment with verifiable manufacturer warranties">
                        <div class="bh-trust-card__icon" aria-hidden="true"><i class="fa-solid fa-gear"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>Hardware Integrity</strong>
                            <p>100% genuine Tier-1 solar equipment with verifiable manufacturer warranties.</p>
                        </div>
                    </div>

                    <div class="bh-trust-card" tabindex="0" role="article" aria-label="Nationwide Logistics: Secured pallet transport and insured rapid delivery across all Pakistan regions">
                        <div class="bh-trust-card__icon" aria-hidden="true"><i class="fa-solid fa-truck-fast"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>Nationwide Logistics</strong>
                            <p>Secured pallet transport and insured rapid delivery across all Pakistan regions.</p>
                        </div>
                    </div>

                    <div class="bh-trust-card" tabindex="0" role="article" aria-label="Technical Datasheets: Direct access to IEC compliance certificates, dimensional diagrams &amp; specs">
                        <div class="bh-trust-card__icon" aria-hidden="true"><i class="fa-solid fa-file-shield"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>Technical Datasheets</strong>
                            <p>Direct access to IEC compliance certificates, dimensional diagrams &amp; specs.</p>
                        </div>
                    </div>

                    <div class="bh-trust-card" tabindex="0" role="article" aria-label="B2B Tender Desk: Volume wholesale pricing, FBR tax invoices &amp; dedicated account managers">
                        <div class="bh-trust-card__icon" aria-hidden="true"><i class="fa-solid fa-building-circle-check"></i></div>
                        <div class="bh-trust-card__body">
                            <strong>B2B Tender Desk</strong>
                            <p>Volume wholesale pricing, FBR tax invoices &amp; dedicated account managers.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="showIndustrialDepth" class="bh-dept-matrix bh-discovery bh-family-section" aria-labelledby="bh-matrix-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <span class="bh-kicker bh-kicker--dept">
                            <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                            <span>Verified product catalog taxonomy</span>
                        </span>
                        <h2 id="bh-matrix-title" class="bh-section-title">Explore Product Categories</h2>
                        <p class="bh-section-lead">Procure certified solar generation, conversion, storage, and protection components across all {{ hardwareFamilies.length }} verified commercial categories.</p>
                    </div>
                    <a :href="cardRoutes.categories || '/categories'" class="bh-section-link bh-section-link--dept">
                        <span>View All Categories ({{ hardwareFamilies.length }})</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- Catalog Finder / Quick Search Contract -->
                <form class="bh-catalog-finder" :action="cardRoutes.search || '/shop'" method="GET" role="search" aria-label="Find equipment">
                    <input type="hidden" name="category_id" value="">
                    <input type="hidden" name="keyword" value="">
                </form>

                <div class="bh-dept-grid">
                    <div
                        v-for="dept in hardwareFamilies"
                        :key="dept.id || dept.title"
                        class="bh-dept-card"
                    >
                        <!-- Visual Stage Pod with Floating 3D Pedestal Render -->
                        <a :href="dept.href" class="bh-dept-card__visual" :aria-label="`Explore ${dept.title}`">
                            <div class="bh-dept-visual-glow"></div>
                            <img :src="dept.image" :alt="dept.title" loading="lazy" decoding="async">
                            <span class="bh-dept-card__spec">{{ dept.spec }}</span>
                        </a>

                        <!-- Content & Direct Sub-Chips -->
                        <div class="bh-dept-card__content">
                            <div class="bh-dept-card__header">
                                <a :href="dept.href" class="bh-dept-card__title-link">
                                    <h3 class="bh-dept-card__name">{{ dept.title }}</h3>
                                </a>
                                <p class="bh-dept-card__sub">{{ dept.sub }}</p>
                            </div>

                            <!-- Interactive Quick Filter Sub-Chips -->
                            <div v-if="dept.chips && dept.chips.length" class="bh-dept-card__chips" role="list" :aria-label="`${dept.title} sub-categories`">
                                <a
                                    v-for="(chip, cIdx) in dept.chips"
                                    :key="cIdx"
                                    :href="chip.href"
                                    class="bh-dept-chip"
                                    role="listitem"
                                >
                                    <span>{{ chip.label }}</span>
                                </a>
                            </div>

                            <!-- Footer Action Link -->
                            <div class="bh-dept-card__footer">
                                <a :href="dept.href" class="bh-dept-card__action">
                                    <span>Browse Category</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bh-grow-partner" aria-labelledby="bh-grow-partner-title">
            <div class="bh-container">
                <div class="bh-grow-partner__head">
                    <div>
                        <span class="bh-kicker bh-kicker--grow">
                            <i class="fa-solid fa-seedling" aria-hidden="true"></i>
                            <span>Partner programs</span>
                        </span>
                        <h2 id="bh-grow-partner-title" class="bh-section-title">Grow Your Business with Bighouz</h2>
                        <p class="bh-section-lead">Choose the role that fits your operation — each path uses the same SKIN-structured catalog and mapped commercial rules.</p>
                    </div>
                </div>
                <ul class="bh-grow-partner__grid">
                    <li v-for="card in growPartnerCards" :key="card.id" class="bh-grow-card">
                        <div class="bh-grow-card__icon" aria-hidden="true"><i :class="card.icon"></i></div>
                        <h3 class="bh-grow-card__title">{{ card.title }}</h3>
                        <p class="bh-grow-card__lead">{{ card.lead }}</p>
                        <a :href="card.href" class="bh-grow-card__cta" :aria-label="`Learn more: ${card.title}`">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                </ul>
            </div>
        </section>

        <section class="bh-skin-spotlight" aria-labelledby="bh-skin-spotlight-title">
            <div class="bh-container bh-skin-spotlight__grid">
                <div class="bh-skin-spotlight__visual">
                    <div
                        v-if="marketplaceAssetMissing.skin"
                        class="bh-visual-placeholder bh-visual-placeholder--dark"
                        role="img"
                        aria-label="Placeholder for SKIN chip artwork"
                    >
                        <span class="bh-visual-placeholder__tag">PNG needed</span>
                        <p class="bh-visual-placeholder__title">skin-chip-glow.png</p>
                        <p class="bh-visual-placeholder__spec">880 × 640 px · transparent · glowing SKIN block on circuit board, purple rim light</p>
                    </div>
                    <img
                        v-else
                        class="bh-skin-spotlight__img"
                        :src="marketplaceAssets.skinChip"
                        width="880"
                        height="640"
                        alt="Glowing SKIN structured product identity chip on a digital circuit board"
                        loading="lazy"
                        decoding="async"
                        @error="markMarketplaceAssetMissing('skin')"
                    />
                </div>
                <div class="bh-skin-spotlight__copy">
                    <span class="bh-kicker bh-kicker--skin">
                        <i class="fa-solid fa-fingerprint" aria-hidden="true"></i>
                        <span>Structured Product Identity</span>
                    </span>
                    <h2 id="bh-skin-spotlight-title" class="bh-skin-spotlight__title">
                        The Technology Behind Bighouz: <span>SKIN™</span>
                    </h2>
                    <p class="bh-skin-spotlight__lead">
                        Every listing can carry verifiable lineage — who published it, how it maps upstream, and how store pricing inherits commission rules.
                    </p>
                    <ul class="bh-skin-spotlight__list">
                        <li v-for="(line, sIdx) in skinChecklist" :key="sIdx">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            <span>{{ line }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section v-if="hasCatalogProducts" class="bh-catalog-section bh-featured-products" aria-labelledby="bh-catalog-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <h2 id="bh-catalog-title" class="bh-section-title">Featured Products</h2>
                        <p class="bh-section-lead">Trending picks from verified sellers across the Bighouz marketplace.</p>
                    </div>
                    <a :href="cardRoutes.search || '/shop'" class="bh-section-link">
                        <span>View all products</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="bh-catalog-grid bh-featured-products__track" role="list">
                    <ProductCard
                        v-for="product in displayedCatalogProducts.slice(0, 8)"
                        :key="product.id"
                        :product="product"
                        :routes="cardRoutes"
                        :labels="labels"
                        :user="user"
                        :csrf-token="csrfToken"
                        role="listitem"
                        @quick-view="quickViewProductId = $event"
                        @notice="notice = $event"
                    />
                </div>
            </div>
        </section>

        <section v-if="showIndustrialDepth" class="bh-app-hub bh-application-section" aria-labelledby="bh-app-hub-title">
            <div class="bh-container">
                <div class="bh-section-head">
                    <div>
                        <span class="bh-dept-kicker">Engineered Deployment Blueprint</span>
                        <h2 id="bh-app-hub-title" class="bh-section-title">Engineered Solar Solutions by Scale</h2>
                        <p class="bh-section-lead">Select your installation scale to inspect recommended inverter, storage, and protection equipment.</p>
                    </div>
                </div>

                <!-- Interactive Switcher Tabs -->
                <div class="bh-app-tabs" role="tablist" aria-label="System installation scale">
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
                        <i :class="tab.id === 'residential' ? 'fa-solid fa-house' : (tab.id === 'commercial' ? 'fa-solid fa-building' : 'fa-solid fa-industry')" aria-hidden="true"></i>
                        <span class="bh-app-tab__title">{{ tab.title }}</span>
                        <span class="bh-tab-badge">{{ tab.capacity }}</span>
                    </button>
                </div>

                <!-- Active Tab Showcase Card (Option 1: Modular BOM Blueprint & Live Energy Flow Schematic) -->
                <div class="bh-app-showcase">
                    <!-- Left: Modular Equipment BOM Architecture -->
                    <div class="bh-app-showcase__content">
                        <div class="bh-app-badge-row">
                            <span class="bh-app-capacity-tag">{{ currentApp.capacity }}</span>
                            <span class="bh-app-topology-tag">
                                <span class="bh-pulse-dot" aria-hidden="true"></span>
                                Verified BOM Architecture
                            </span>
                        </div>

                        <h3 class="bh-app-title">{{ currentApp.title }}</h3>
                        <p class="bh-app-lead">{{ currentApp.lead }}</p>

                        <!-- Modular 4-Part BOM Grid -->
                        <div class="bh-app-bom-grid" role="list" aria-label="Recommended Equipment BOM">
                            <div
                                v-for="(item, bIdx) in currentApp.bom"
                                :key="bIdx"
                                class="bh-app-bom-card"
                                role="listitem"
                            >
                                <div class="bh-app-bom-card__header">
                                    <div class="bh-app-bom-card__icon" aria-hidden="true">
                                        <i :class="item.icon"></i>
                                    </div>
                                    <div class="bh-app-bom-card__meta">
                                        <span class="bh-app-bom-card__cat">{{ item.category }}</span>
                                        <h4 class="bh-app-bom-card__title">{{ item.title }}</h4>
                                    </div>
                                </div>
                                <p class="bh-app-bom-card__desc">{{ item.desc }}</p>
                                <div class="bh-app-bom-card__footer">
                                    <a
                                        :href="`${cardRoutes.search || '/shop'}?keyword=${item.query}`"
                                        class="bh-app-bom-chip"
                                        :aria-label="`Browse ${item.category} in catalog`"
                                    >
                                        <span>{{ item.chip }}</span>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- CTA Row -->
                        <div class="bh-app-actions">
                            <a :href="`${cardRoutes.search || '/shop'}?keyword=${currentApp.query}`" class="bh-hero-btn bh-hero-btn--primary">
                                <span>Procure Complete Recommended System</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                            <a :href="cardRoutes.contact || '/contact-us'" class="bh-btn--secondary-outline">
                                <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                                <span>Request Technical Single-Line Diagram (SLD)</span>
                            </a>
                        </div>
                    </div>

                    <!-- Right: Integrated Vector Single-Line Diagram & Telemetry Pod (Option A) -->
                    <div class="bh-sld-stage" role="region" :aria-label="`${currentApp.title} Single-Line Diagram`">
                        <!-- Blueprint Stage Header -->
                        <div class="bh-sld-header">
                            <div class="bh-sld-tag">
                                <span class="bh-pulse-dot" aria-hidden="true"></span>
                                <span>Live power topology</span>
                            </div>
                            <span class="bh-sld-bus-badge">{{ currentApp.schematic.busVoltage }}</span>
                        </div>

                        <!-- Vector Electrical Schematic Canvas -->
                        <div class="bh-sld-board">
                            <!-- Station 1: Solar Photovoltaic Generation Array -->
                            <div class="bh-sld-station bh-sld-station--pv">
                                <div class="bh-sld-station__icon bh-sld-station__icon--pv" aria-hidden="true">
                                    <i class="fa-solid fa-solar-panel"></i>
                                </div>
                                <div class="bh-sld-station__info">
                                    <span class="bh-sld-station__label">Solar PV array generation</span>
                                    <strong class="bh-sld-station__val">{{ currentApp.schematic.pvVoc }}</strong>
                                </div>
                                <span class="bh-sld-station__sub">{{ currentApp.schematic.pvSub }}</span>
                            </div>

                            <!-- Conduit Track 1: DC Solar Ingress (Dedicated Height, Centered Flow Badge) -->
                            <div class="bh-sld-conduit-track bh-sld-conduit-track--vertical" aria-hidden="true">
                                <div class="bh-sld-conduit-line bh-conduit-line--dc"></div>
                                <div class="bh-sld-conduit-pill bh-conduit-pill--dc">
                                    <i class="fa-solid fa-chevron-down"></i>
                                    <span>{{ currentApp.schematic.dcPill }}</span>
                                </div>
                            </div>

                            <!-- Station 2: Central Power Conversion Hub (Highlighted Central Hub) -->
                            <div class="bh-sld-station bh-sld-station--engine">
                                <div class="bh-sld-station__icon bh-sld-station__icon--engine" aria-hidden="true">
                                    <i class="fa-solid fa-bolt-lightning"></i>
                                </div>
                                <div class="bh-sld-station__info">
                                    <span class="bh-sld-station__label">{{ currentApp.schematic.engineTitle }}</span>
                                    <strong class="bh-sld-station__val">{{ currentApp.schematic.enginePower }}</strong>
                                </div>
                                <span class="bh-sld-engine-status">
                                    <span class="bh-pulse-dot bh-pulse-dot--cyan" aria-hidden="true"></span>
                                    <span>{{ currentApp.schematic.engineStatus }}</span>
                                </span>
                            </div>

                            <!-- Conduit Track 2: Split Y-Busbar Distribution Conduit -->
                            <div class="bh-sld-conduit-track bh-sld-conduit-track--split" aria-hidden="true">
                                <div class="bh-sld-split-wires">
                                    <div class="bh-sld-wire-stem"></div>
                                    <div class="bh-sld-wire-crossbar"></div>
                                    <div class="bh-sld-wire-drop bh-sld-wire-drop--left"></div>
                                    <div class="bh-sld-wire-drop bh-sld-wire-drop--right"></div>
                                </div>
                                <div class="bh-sld-split-pills">
                                    <div class="bh-sld-conduit-pill bh-conduit-pill--ess">
                                        <i class="fa-solid fa-arrows-up-down"></i>
                                        <span>{{ currentApp.schematic.essPill }}</span>
                                    </div>
                                    <div class="bh-sld-conduit-pill bh-conduit-pill--ac">
                                        <i class="fa-solid fa-chevron-down"></i>
                                        <span>{{ currentApp.schematic.acPill }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Station 3: Dual Downstream Terminals (Storage / Grid & Target Loads) -->
                            <div class="bh-sld-terminals-grid">
                                <!-- Left Terminal: Storage / Grid -->
                                <div class="bh-sld-terminal bh-sld-terminal--storage">
                                    <div class="bh-sld-terminal__head">
                                        <div class="bh-sld-terminal__icon bh-sld-terminal__icon--storage" aria-hidden="true">
                                            <i class="fa-solid fa-car-battery"></i>
                                        </div>
                                        <span class="bh-sld-terminal__kicker">Storage / grid</span>
                                    </div>
                                    <div class="bh-sld-terminal__content">
                                        <strong class="bh-sld-terminal__title">{{ currentApp.schematic.storageTitle }}</strong>
                                        <span class="bh-sld-terminal__desc">{{ currentApp.schematic.storageSub }}</span>
                                    </div>
                                </div>

                                <!-- Right Terminal: Target Equipment / Living Loads -->
                                <div class="bh-sld-terminal bh-sld-terminal--loads">
                                    <div class="bh-sld-terminal__head">
                                        <div class="bh-sld-terminal__icon bh-sld-terminal__icon--loads" aria-hidden="true">
                                            <i :class="activeAppTab === 'residential' ? 'fa-solid fa-house-signal' : (activeAppTab === 'commercial' ? 'fa-solid fa-building' : 'fa-solid fa-industry')" aria-hidden="true"></i>
                                        </div>
                                        <span class="bh-sld-terminal__kicker">Target equipment</span>
                                    </div>
                                    <div class="bh-sld-terminal__content">
                                        <strong class="bh-sld-terminal__title">{{ currentApp.schematic.loadsTitle }}</strong>
                                        <span class="bh-sld-terminal__desc">{{ currentApp.schematic.loadsSub }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Live Engineering Telemetry Strip -->
                        <div class="bh-sld-telemetry">
                            <div
                                v-for="(metric, mIdx) in currentApp.telemetry"
                                :key="mIdx"
                                class="bh-sld-telemetry-tile"
                            >
                                <span class="bh-sld-telemetry-label">{{ metric.label }}</span>
                                <strong class="bh-sld-telemetry-val">{{ metric.value }}</strong>
                                <span class="bh-sld-telemetry-sub">{{ metric.sub }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="showIndustrialDepth" class="bh-b2b-desk" aria-labelledby="bh-b2b-desk-title">
            <!-- Subtle background ambient grid & glow -->
            <div class="bh-b2b-mesh" aria-hidden="true"></div>

            <div class="bh-container bh-b2b-container">
                <div class="bh-b2b-deck">
                    <!-- Left: Project Context & Contractor Trust Signals -->
                    <div class="bh-b2b-deck__context">
                        <div class="bh-b2b-kicker">
                            <span class="bh-pulse-dot" aria-hidden="true"></span>
                            <span>Enterprise &amp; EPC Contracting Desk</span>
                        </div>

                        <h2 id="bh-b2b-desk-title" class="bh-b2b-title">
                            Supplying an Industrial Solar Project, Factory or Housing Development?
                        </h2>

                        <p class="bh-b2b-lead">
                            Connect directly with authorized manufacturer distribution channels. Submit your Bill of Quantities (BOQ) for wholesale tier pricing, verified FBR sales tax invoices, and priority container logistics.
                        </p>

                        <!-- 3 Contractor Trust Credentials Grid -->
                        <div class="bh-b2b-credentials" role="list" aria-label="Commercial procurement guarantees">
                            <div class="bh-b2b-cred" role="listitem">
                                <div class="bh-cred-icon"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></div>
                                <div class="bh-cred-body">
                                    <strong class="bh-cred-title">FBR Active Sales Tax Invoicing</strong>
                                    <span class="bh-cred-sub">100% compliant corporate tax credits &amp; input adjustments</span>
                                </div>
                            </div>

                            <div class="bh-b2b-cred" role="listitem">
                                <div class="bh-cred-icon"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i></div>
                                <div class="bh-cred-body">
                                    <strong class="bh-cred-title">Container &amp; Pallet Logistics</strong>
                                    <span class="bh-cred-sub">Direct ex-warehouse dispatch from Karachi &amp; Lahore bonded hubs</span>
                                </div>
                            </div>

                            <div class="bh-b2b-cred" role="listitem">
                                <div class="bh-cred-icon"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></div>
                                <div class="bh-cred-body">
                                    <strong class="bh-cred-title">PEC Engineering Signoff Assistance</strong>
                                    <span class="bh-cred-sub">Single-line diagrams (SLD) &amp; DISCO net-metering technical vetting</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: High-Contrast Tender Procurement Action Deck -->
                    <div class="bh-b2b-action-deck" role="region" aria-label="Tender submission">
                        <div class="bh-action-deck__glow" aria-hidden="true"></div>
                        <div class="bh-action-deck__inner">
                            <div class="bh-action-deck__header">
                                <span class="bh-sla-pill">
                                    <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                                    <span>Fast Turnaround: Within 2 Hours</span>
                                </span>
                                <h3 class="bh-action-deck__title">Submit BOQ for Official Tender Pricing</h3>
                                <p class="bh-action-deck__lead">Upload your equipment schedule or schedule a technical project consultation with a commercial solar engineer.</p>
                            </div>

                            <div class="bh-action-deck__buttons">
                                <a :href="cardRoutes.sellers || '/seller/login'" class="bh-hero-btn bh-hero-btn--primary bh-btn--wide">
                                    <i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i>
                                    <span>Submit BOQ / Request Tender</span>
                                </a>
                                <a :href="cardRoutes.support || '/support'" class="bh-hero-btn bh-hero-btn--secondary bh-btn--wide">
                                    <i class="fa-solid fa-headset" aria-hidden="true"></i>
                                    <span>B2B Engineering Consultation</span>
                                </a>
                            </div>

                            <div class="bh-action-deck__footer">
                                <span class="bh-deck-guarantee">
                                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                    <span>Authorized Distributor Direct Pricing</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- SECTION 7: AUTHORIZED TIER-1 MANUFACTURER BRAND HUB                        -->
        <!-- ========================================================================= -->
        <section v-if="brands.length" class="bh-brand-hub" aria-labelledby="bh-brand-hub-title">
            <div class="bh-container">
                <div class="bh-section-head bh-brand-hub__head">
                    <div class="bh-brand-hub__intro">
                        <div class="bh-kicker bh-kicker--brand">
                            <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                            <span>Authorized distribution network</span>
                        </div>
                        <h2 id="bh-brand-hub-title" class="bh-section-title">Trusted Brands</h2>
                        <p class="bh-section-lead">Shop authorized partners across solar, electrical, and industrial categories.</p>

                        <!-- Trust credential chips in header -->
                        <div class="bh-brand-trust-chips" aria-label="Distribution standards">
                            <span class="bh-trust-chip">
                                <i class="fa-solid fa-boxes-packing" aria-hidden="true"></i>
                                <span>100% Factory Direct</span>
                            </span>
                            <span class="bh-trust-chip">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                <span>Official OEM Warranties</span>
                            </span>
                            <span class="bh-trust-chip">
                                <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                <span>Local RMA Centers</span>
                            </span>
                        </div>
                    </div>
                    <a :href="cardRoutes.brands || '/brands'" class="bh-section-link bh-section-link--brand">
                        <span>View complete directory</span>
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
                        <div class="bh-brand-card__image-box">
                            <img :src="brand.imageUrl" :alt="brand.name" loading="lazy" decoding="async">
                        </div>
                        <div class="bh-brand-card__body">
                            <div class="bh-brand-card__top">
                                <span class="bh-brand-card__name">{{ brand.name }}</span>
                                <span class="bh-brand-card__domain">{{ getBrandMeta(brand.name).domain }}</span>
                            </div>
                            <div class="bh-brand-card__footer">
                                <span class="bh-brand-card__status">
                                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                    <span>{{ getBrandMeta(brand.name).badge }}</span>
                                </span>
                                <span class="bh-brand-card__arrow" aria-hidden="true">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>

                    <!-- 12th Card: Interactive Directory Portal (Completes 4x3 desktop grid) -->
                    <a :href="cardRoutes.brands || '/brands'" class="bh-brand-card bh-brand-card--portal">
                        <div class="bh-brand-portal__icon">
                            <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        </div>
                        <div class="bh-brand-card__body">
                            <div class="bh-brand-card__top">
                                <span class="bh-brand-card__name bh-brand-card__name--portal">Explore Full Directory</span>
                                <span class="bh-brand-card__domain bh-brand-card__domain--portal">50+ Certified Global Manufacturers & Components</span>
                            </div>
                            <div class="bh-brand-card__footer">
                                <span class="bh-brand-portal__action">
                                    <span>Browse all brands</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- ECOSYSTEM FOOTER CTA (PREVIEW 2)                                          -->
        <!-- ========================================================================= -->
        <section class="bh-ecosystem-cta" aria-labelledby="bh-ecosystem-cta-title">
            <div class="bh-container bh-ecosystem-cta__inner">
                <div class="bh-ecosystem-cta__copy">
                    <h2 id="bh-ecosystem-cta-title" class="bh-ecosystem-cta__title">Be Part of a Connected Commerce Ecosystem</h2>
                    <ul class="bh-ecosystem-cta__pillars">
                        <li v-for="(pillar, pIdx) in ecosystemCtaPillars" :key="pIdx">
                            <i :class="pillar.icon" aria-hidden="true"></i>
                            <div class="bh-ecosystem-cta__pillar-text">
                                <strong>{{ pillar.title }}</strong>
                                <span>{{ pillar.sub }}</span>
                            </div>
                        </li>
                    </ul>
                </div>
                <a :href="cardRoutes.becomePartner || cardRoutes.sellerJoin || '/seller/login'" class="bh-hero-btn bh-hero-btn--ecosystem">
                    <span>Get Started Today</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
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
    font-size: 12px;
    font-weight: 700;
    text-transform: none;
    letter-spacing: normal;
    color: var(--bh-brand, #b81768);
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
    border-radius: 0 !important;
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
    border-top: 1px solid #E2E8F0 !important;
    border-bottom: 1px solid #E2E8F0 !important;
    border-radius: 0 !important;
    padding: 20px 0 !important;
    box-shadow: none !important;
}

.bh-catalog-finder {
    display: none !important;
}

/* ========================================================================= */
/* 1. HERO SHOWCASE                                                          */
/* ========================================================================= */
.bh-hero-showcase.bh-equipment-hero,
.bh-hero-showcase {
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    border-radius: 0 !important;
    color: #FFFFFF;
    position: relative;
    overflow: hidden;
    border: none !important;
    /* Crisp luminous cyan boundary separating navbar and hero */
    border-top: 1px solid rgba(56, 189, 248, 0.40) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    box-shadow: inset 0 20px 32px -12px rgba(2, 6, 23, 0.75) !important;
    transition: background 0.7s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Desktop: Dynamic Viewport Fold - Reduced Hero Height so full natural Trust Rail fits in first fold */
@media (min-width: 992px) {
    .bh-hero-showcase.bh-equipment-hero,
    .bh-hero-showcase {
        height: calc(100vh - 161px - 142px) !important;
        height: calc(100dvh - 161px - 142px) !important;
        min-height: 350px !important;
        max-height: calc(100dvh - 161px - 142px) !important;
        box-sizing: border-box !important;
        padding: clamp(6px, 1.2vh, 18px) 0 !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;
    }

    .bh-trust-rail.bh-buying-strip,
    .bh-trust-rail {
        display: flex !important;
        align-items: center !important;
        padding: 18px 0 !important;
        box-sizing: border-box !important;
    }
}

/* Mobile & Tablet: Content auto height with fluid comfortable padding */
@media (max-width: 991.98px) {
    .bh-hero-showcase.bh-equipment-hero,
    .bh-hero-showcase {
        min-height: auto !important;
        padding: clamp(20px, 3.5vw, 32px) 0 clamp(32px, 5vw, 48px) !important;
    }
}

/* Slide Dynamic Background Themes */
.bh-hero-showcase.bh-hero-theme--inverter {
    background:
        radial-gradient(ellipse 80% 70% at 75% 42%, rgba(0, 242, 254, 0.28) 0%, rgba(14, 165, 233, 0.18) 42%, transparent 75%),
        radial-gradient(ellipse 70% 60% at 20% 32%, rgba(56, 189, 248, 0.18) 0%, rgba(14, 165, 233, 0.08) 50%, transparent 72%),
        linear-gradient(135deg, #0e2952 0%, #133968 35%, #18447d 70%, #10305e 100%) !important;
}

.bh-hero-showcase.bh-hero-theme--solar {
    background:
        radial-gradient(ellipse 80% 70% at 75% 42%, rgba(56, 189, 248, 0.32) 0%, rgba(14, 165, 233, 0.18) 42%, transparent 75%),
        radial-gradient(ellipse 70% 60% at 20% 32%, rgba(0, 242, 254, 0.22) 0%, rgba(14, 165, 233, 0.10) 50%, transparent 72%),
        linear-gradient(135deg, #0a2d50 0%, #0e3d66 35%, #114c7e 70%, #0d3256 100%) !important;
}

.bh-hero-showcase.bh-hero-theme--battery {
    background:
        radial-gradient(ellipse 80% 70% at 75% 42%, rgba(0, 242, 254, 0.32) 0%, rgba(99, 102, 241, 0.22) 42%, transparent 75%),
        radial-gradient(ellipse 70% 60% at 20% 32%, rgba(56, 189, 248, 0.18) 0%, rgba(99, 102, 241, 0.10) 50%, transparent 72%),
        linear-gradient(135deg, #102454 0%, #163270 35%, #1d3f8a 70%, #12285e 100%) !important;
}

/* Dedicated Glowing Energy Seam between Navbar and Hero */
.bh-hero-showcase::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg,
        transparent 0%,
        rgba(56, 189, 248, 0.25) 12%,
        rgba(0, 242, 254, 0.75) 50%,
        rgba(56, 189, 248, 0.25) 88%,
        transparent 100%
    );
    box-shadow: 0 1px 12px rgba(0, 242, 254, 0.65);
    z-index: 10;
    pointer-events: none;
}

/* Ambient Atmospheric & Energy Effects */
.bh-hero-backdrop-effects {
    position: absolute;
    inset: 0;
    pointer-events: none;
    overflow: hidden;
    z-index: 1;
}

.bh-hero-grid-mesh {
    position: absolute;
    inset: 0;
    background-image:
        radial-gradient(rgba(56, 189, 248, 0.18) 1.2px, transparent 1.2px),
        linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
    background-size: 36px 36px, 72px 72px, 72px 72px;
    opacity: 0.70;
    mask-image: radial-gradient(ellipse 90% 75% at 50% 45%, black 30%, transparent 85%);
    -webkit-mask-image: radial-gradient(ellipse 90% 75% at 50% 45%, black 30%, transparent 85%);
}

.bh-hero-ambient-beam {
    position: absolute;
    top: -25%;
    left: -10%;
    width: 125%;
    height: 150%;
    background: linear-gradient(118deg, transparent 20%, rgba(56, 189, 248, 0.09) 40%, rgba(0, 242, 254, 0.20) 50%, rgba(14, 165, 233, 0.08) 60%, transparent 80%);
    filter: blur(36px);
    pointer-events: none;
}

.bh-hero-energy-svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.bh-hero-showcase__grid {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: clamp(32px, 4vw, 64px);
    align-items: center;
    padding-inline: clamp(28px, 4vw, 56px);
}

/* ========================================================================= */
/* CAROUSEL CONTROLS (DESKTOP GUTTER ARROWS | MOBILE INTEGRATED BOTTOM BAR)  */
/* ========================================================================= */
.bh-hero-carousel-controls {
    display: contents;
}

.bh-hero-arrow {
    z-index: 10;
    width: 42px;
    height: 42px;
    border-radius: 9999px;
    background: rgba(8, 27, 51, 0.65);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #FFFFFF;
    display: grid;
    place-items: center;
    font-size: 14px;
    cursor: pointer;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35);
}

.bh-hero-arrow:hover {
    background: rgba(14, 165, 233, 0.35);
    border-color: rgba(56, 189, 248, 0.65);
    box-shadow: 0 0 16px rgba(0, 242, 254, 0.45);
}

.bh-hero-arrow:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 3px;
}

.bh-hero-pagination {
    display: flex;
    align-items: center;
    gap: 8px;
    z-index: 10;
}

.bh-hero-dot {
    width: 9px;
    height: 9px;
    padding: 0;
    margin: 0;
    border: none;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.28);
    cursor: pointer;
    transition: width 0.25s ease, background-color 0.25s ease, box-shadow 0.25s ease;
}

.bh-hero-dot:hover {
    background: rgba(255, 255, 255, 0.60);
}

.bh-hero-dot:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 3px;
}

.bh-hero-dot--active {
    width: 28px;
    background: #00F2FE;
    box-shadow: 0 0 12px rgba(0, 242, 254, 0.70);
}

/* Desktop Arrows & Dots Placement */
@media (min-width: 992px) {
    .bh-hero-arrow {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
    }

    .bh-hero-arrow:hover {
        transform: translateY(-50%) scale(1.08);
    }

    .bh-hero-arrow--prev {
        left: clamp(12px, 2vw, 24px);
    }

    .bh-hero-arrow--next {
        right: clamp(12px, 2vw, 24px);
    }

    .bh-hero-pagination {
        position: absolute;
        bottom: 16px;
        left: 50%;
        transform: translateX(-50%);
    }
}

.bh-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.16);
    padding: 4px 12px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 650;
    color: #E2E8F0;
    margin-bottom: clamp(6px, 1.2vh, 14px);
    backdrop-filter: blur(8px);
}

.bh-pulse-dot--cyan {
    background: #00F2FE !important;
    box-shadow: 0 0 10px #00F2FE !important;
}

.bh-pulse-dot--teal {
    background: #38BDF8 !important;
    box-shadow: 0 0 10px #38BDF8 !important;
}

.bh-pulse-dot--indigo {
    background: #818CF8 !important;
    box-shadow: 0 0 10px #818CF8 !important;
}

.bh-hero-title {
    margin: 0;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: clamp(26px, 2.5vw, 40px);
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -0.025em;
    color: #FFFFFF;
}

.bh-hero-highlight {
    color: #38BDF8 !important;
    font-weight: 800;
    text-shadow: 0 0 24px rgba(56, 189, 248, 0.38);
}

.bh-hero-lead {
    margin: clamp(6px, 1vh, 12px) 0 clamp(8px, 1.2vh, 16px);
    font-size: clamp(12.5px, 0.95vw, 14.5px);
    line-height: 1.45;
    color: #94A3B8;
    max-width: 520px;
}

.bh-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: clamp(8px, 1.4vh, 18px);
}

.bh-hero-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: clamp(36px, 4.2vh, 42px);
    padding: 0 clamp(16px, 1.2vw, 20px);
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
}

.bh-hero-btn:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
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

.bh-hero-pillars {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 10px;
    padding: clamp(6px, 0.8vh, 9px) clamp(10px, 1vw, 14px);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    max-width: 540px;
}

.bh-pillar-col {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
}

.bh-pillar-icon {
    color: #38BDF8;
    font-size: 16px;
    flex-shrink: 0;
}

.bh-pillar-text strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #FFFFFF;
    line-height: 1.2;
}

.bh-pillar-text small {
    display: block;
    font-size: 10.5px;
    color: #94A3B8;
    margin-top: 1px;
}

.bh-pillar-sep {
    width: 1px;
    height: 24px;
    background: rgba(255, 255, 255, 0.14);
    margin: 0 10px;
    flex-shrink: 0;
}

/* 3D Hardware Stage */
.bh-hero-stage {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
}

@media (min-width: 992px) {
    .bh-hero-stage {
        min-height: 0;
        height: 100%;
    }
}

@media (max-width: 991.98px) {
    .bh-hero-stage {
        min-height: auto;
        padding-block: 4px 12px;
    }
}

.bh-stage-glow {
    position: absolute;
    inset: -6% -10% -14% -10%;
    filter: blur(52px);
    z-index: 1;
    pointer-events: none;
    animation: bhPedestalPulse 6s ease-in-out infinite alternate;
}

@keyframes bhPedestalPulse {
    0% {
        opacity: 0.82;
        transform: scale(0.96);
    }
    100% {
        opacity: 1;
        transform: scale(1.05);
    }
}

/* Floor Reflection Bloom under the Pedestal */
.bh-pedestal-floor-bloom {
    position: absolute;
    bottom: -4%;
    left: 50%;
    transform: translateX(-50%);
    width: 78%;
    height: 64px;
    border-radius: 50%;
    filter: blur(24px);
    z-index: 1;
    pointer-events: none;
    animation: bhFloorBloomPulse 6s ease-in-out infinite alternate;
}

@keyframes bhFloorBloomPulse {
    0% {
        opacity: 0.75;
        transform: translateX(-50%) scale(0.96);
    }
    100% {
        opacity: 1;
        transform: translateX(-50%) scale(1.04);
    }
}

.bh-stage-power-render {
    position: relative;
    z-index: 2;
    width: 100%;
    height: auto;
    object-fit: contain;
    /* Soft bottom mask: lets circular metallic pedestal melt into the dark hero floor */
    mask-image: linear-gradient(to bottom, #000 86%, transparent 100%);
    -webkit-mask-image: linear-gradient(to bottom, #000 86%, transparent 100%);
    filter: drop-shadow(0 24px 38px rgba(2, 6, 23, 0.65)) drop-shadow(0 0 28px rgba(0, 242, 254, 0.22));
    transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), filter 0.35s ease;
}

@media (min-width: 992px) {
    .bh-stage-power-render {
        max-height: min(340px, calc(100dvh - 350px));
        max-width: 520px;
    }
}

@media (max-width: 991.98px) {
    .bh-stage-power-render {
        max-height: clamp(210px, 34vh, 280px);
        max-width: 380px;
        margin: 0 auto;
    }
}

.bh-stage-power-render:hover {
    transform: translateY(-4px) scale(1.015);
    filter: drop-shadow(0 34px 50px rgba(2, 6, 23, 0.75)) drop-shadow(0 0 44px rgba(0, 242, 254, 0.38));
}

.bh-render--normal {
    mix-blend-mode: normal;
}

.bh-render--screen {
    mix-blend-mode: screen;
}

/* ========================================================================= */
/* DECOUPLED KINETIC SLIDE ANIMATIONS (MODERN STAGGERED REVEALS)            */
/* ========================================================================= */
.bh-anim-badge {
    animation: bhBadgeSlideIn 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.bh-anim-title {
    animation: bhTitleSlideIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) 0.04s both;
}

.bh-anim-lead {
    animation: bhFadeUp 0.50s cubic-bezier(0.16, 1, 0.3, 1) 0.10s both;
}

.bh-anim-actions {
    animation: bhFadeUp 0.50s cubic-bezier(0.16, 1, 0.3, 1) 0.16s both;
}

.bh-anim-pillars {
    animation: bhFadeUp 0.50s cubic-bezier(0.16, 1, 0.3, 1) 0.22s both;
}

@keyframes bhBadgeSlideIn {
    0% {
        opacity: 0;
        transform: translateY(-12px);
        filter: blur(4px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
        filter: blur(0);
    }
}

@keyframes bhTitleSlideIn {
    0% {
        opacity: 0;
        transform: translateY(22px);
        filter: blur(6px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
        filter: blur(0);
    }
}

@keyframes bhFadeUp {
    0% {
        opacity: 0;
        transform: translateY(16px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

.bh-anim-render {
    animation: bhHardwareBloom 0.70s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.bh-anim-glow {
    animation: bhGlowBloom 0.75s cubic-bezier(0.16, 1, 0.3, 1) both;
}

@keyframes bhHardwareBloom {
    0% {
        opacity: 0;
        transform: translateY(22px) scale(0.92);
        filter: blur(8px) drop-shadow(0 15px 25px rgba(2, 6, 23, 0.35));
    }
    60% {
        opacity: 1;
        filter: blur(0) drop-shadow(0 32px 48px rgba(2, 6, 23, 0.75)) drop-shadow(0 0 38px rgba(0, 242, 254, 0.32));
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
        filter: drop-shadow(0 28px 42px rgba(2, 6, 23, 0.65)) drop-shadow(0 0 32px rgba(0, 242, 254, 0.24));
    }
}

@keyframes bhGlowBloom {
    0% {
        opacity: 0;
        transform: scale(0.82);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}

/* Reduced Motion Fallback */
@media (prefers-reduced-motion: reduce) {
    .bh-stage-glow,
    .bh-anim-badge,
    .bh-anim-title,
    .bh-anim-lead,
    .bh-anim-actions,
    .bh-anim-pillars,
    .bh-anim-render,
    .bh-anim-glow {
        animation: none !important;
        transform: none !important;
        filter: none !important;
        opacity: 1 !important;
    }
}

/* ========================================================================= */
/* MARKETPLACE STORY + SKIN (PREVIEW 2 ALIGNMENT)                              */
/* ========================================================================= */
.bh-marketplace-ribbon {
    background: linear-gradient(180deg, var(--bh-slate-50) 0%, var(--bh-surface) 100%);
    border-bottom: 1px solid var(--bh-slate-200);
    padding: var(--bh-space-5) 0;
}

.bh-marketplace-ribbon__list {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: var(--bh-space-4);
    list-style: none;
    margin: 0;
    padding: 0;
}

@media (max-width: 960px) {
    .bh-marketplace-ribbon__list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 520px) {
    .bh-marketplace-ribbon__list {
        grid-template-columns: 1fr;
    }
}

.bh-marketplace-ribbon__item {
    display: flex;
    gap: var(--bh-space-3);
    align-items: flex-start;
    padding: var(--bh-space-3) var(--bh-space-4);
    border-radius: var(--bh-card-radius);
    background: var(--bh-surface);
    border: 1px solid var(--bh-slate-100);
    box-shadow: var(--bh-shadow-sm);
}

.bh-marketplace-ribbon__icon {
    width: var(--bh-control-height);
    height: var(--bh-control-height);
    border-radius: var(--bh-radius-md);
    display: grid;
    place-items: center;
    background: var(--bh-brand-soft);
    color: var(--bh-brand);
    flex-shrink: 0;
}

.bh-marketplace-ribbon__body strong {
    display: block;
    font-size: 0.8125rem;
    color: var(--bh-slate-900);
    margin-bottom: var(--bh-space-1);
}

.bh-marketplace-ribbon__body span {
    font-size: 0.75rem;
    color: var(--bh-slate-500);
    line-height: 1.4;
}

.bh-marketplace-hero {
    position: relative;
    overflow: hidden;
    padding: clamp(2.25rem, 5vw, 4rem) 0 clamp(4.5rem, 9vw, 6.5rem);
    background: linear-gradient(128deg, #fce7f3 0%, #fdf2f8 28%, #f5e0ff 58%, #ffffff 100%);
}

.bh-marketplace-hero__waves {
    position: absolute;
    inset: 0;
    pointer-events: none;
    background:
        radial-gradient(ellipse 85% 65% at 12% 35%, color-mix(in srgb, var(--bh-brand) 24%, transparent), transparent 58%),
        radial-gradient(ellipse 70% 55% at 88% 18%, color-mix(in srgb, #9333ea 20%, transparent), transparent 52%),
        radial-gradient(ellipse 90% 40% at 50% 100%, color-mix(in srgb, var(--bh-brand) 12%, transparent), transparent 70%);
}

.bh-marketplace-hero__title {
    font-size: clamp(2rem, 4.2vw, 3rem);
}

.bh-marketplace-hero__lead {
    font-size: 1.0625rem;
    max-width: 46ch;
}

.bh-marketplace-ribbon--hero {
    position: relative;
    z-index: 4;
    margin-top: -2.75rem;
    padding: 1.35rem 0 1.5rem;
    background: #ffffff;
    border-top: 1px solid var(--bh-slate-100);
    box-shadow: 0 -10px 40px color-mix(in srgb, var(--bh-slate-900) 6%, transparent);
}

.bh-featured-products {
    padding: var(--bh-space-10) 0;
    background: var(--bh-surface);
}

.bh-featured-products__track {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(14.5rem, 16.5rem);
    gap: var(--bh-space-4);
    overflow-x: auto;
    padding-bottom: var(--bh-space-2);
    scroll-snap-type: x mandatory;
    scrollbar-width: thin;
}

.bh-featured-products__track > * {
    scroll-snap-align: start;
}

.bh-platform-story {
    position: relative;
    overflow: hidden;
    padding: var(--bh-space-12) 0 var(--bh-space-16);
    background: linear-gradient(125deg, var(--bh-brand-soft) 0%, var(--bh-surface) 42%, var(--bh-slate-50) 100%);
}

.bh-platform-story__ambient {
    position: absolute;
    inset: -20% -10% auto -10%;
    height: 70%;
    background: radial-gradient(ellipse at 30% 40%, color-mix(in srgb, var(--bh-brand) 18%, transparent), transparent 62%),
        radial-gradient(ellipse at 80% 20%, color-mix(in srgb, var(--bh-brand) 12%, transparent), transparent 55%);
    pointer-events: none;
}

.bh-platform-story__grid {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
    gap: var(--bh-space-8);
    align-items: center;
}

@media (max-width: 960px) {
    .bh-platform-story__grid {
        grid-template-columns: 1fr;
    }
}

.bh-kicker--platform,
.bh-kicker--grow,
.bh-kicker--skin {
    color: var(--bh-brand);
}

.bh-platform-story__title {
    margin: var(--bh-space-3) 0 var(--bh-space-4);
    font-family: var(--bh-font-heading);
    font-size: clamp(1.75rem, 3.2vw, 2.5rem);
    font-weight: 800;
    line-height: 1.15;
    color: var(--bh-slate-900);
    letter-spacing: -0.02em;
}

.bh-platform-story__accent {
    color: var(--bh-brand);
}

.bh-platform-story__lead {
    margin: 0 0 var(--bh-space-6);
    font-size: 0.9375rem;
    line-height: 1.6;
    color: var(--bh-slate-600);
    max-width: 52ch;
}

.bh-platform-story__ctas {
    display: flex;
    flex-wrap: wrap;
    gap: var(--bh-space-3);
}

.bh-hero-btn--magenta {
    background: var(--bh-gradient-action);
    border: none;
    color: var(--bh-surface);
    box-shadow: var(--bh-shadow-md);
}

.bh-hero-btn--magenta-outline {
    background: transparent;
    border: 2px solid color-mix(in srgb, var(--bh-brand) 45%, transparent);
    color: var(--bh-brand);
}

.bh-platform-story__visual {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 17.5rem;
}

.bh-platform-story__img,
.bh-skin-spotlight__img {
    width: 100%;
    height: auto;
    max-width: 35rem;
    object-fit: contain;
    filter: drop-shadow(0 var(--bh-space-6) var(--bh-space-12) color-mix(in srgb, var(--bh-slate-900) 12%, transparent));
}

.bh-visual-placeholder {
    width: 100%;
    max-width: 30rem;
    min-height: 15rem;
    border-radius: var(--bh-radius-lg);
    border: 2px dashed color-mix(in srgb, var(--bh-brand) 35%, transparent);
    background: color-mix(in srgb, var(--bh-surface) 70%, transparent);
    padding: var(--bh-space-5);
    text-align: center;
}

.bh-visual-placeholder--dark {
    background: color-mix(in srgb, var(--bh-slate-900) 35%, transparent);
    border-color: color-mix(in srgb, var(--bh-surface) 35%, transparent);
    color: var(--bh-slate-200);
}

.bh-visual-placeholder__tag {
    display: inline-block;
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: var(--bh-space-1) var(--bh-space-3);
    border-radius: var(--bh-radius-pill);
    background: var(--bh-brand-soft);
    color: var(--bh-brand);
}

.bh-visual-placeholder__title {
    margin: var(--bh-space-3) 0 var(--bh-space-2);
    font-weight: 800;
    font-size: var(--bh-space-4);
}

.bh-visual-placeholder__spec {
    margin: 0;
    font-size: 0.75rem;
    line-height: 1.5;
    opacity: 0.85;
}

.bh-grow-partner {
    padding: var(--bh-space-12) 0;
    background: var(--bh-surface);
}

.bh-grow-partner__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: var(--bh-space-5);
    list-style: none;
    margin: var(--bh-space-6) 0 0;
    padding: 0;
}

@media (max-width: 900px) {
    .bh-grow-partner__grid {
        grid-template-columns: 1fr;
    }
}

.bh-grow-card {
    position: relative;
    padding: var(--bh-space-6) var(--bh-space-6) var(--bh-space-12);
    border-radius: var(--bh-radius-lg);
    border: 1px solid var(--bh-slate-200);
    background: var(--bh-surface);
    box-shadow: var(--bh-shadow-md);
}

.bh-grow-card__icon {
    width: var(--bh-space-12);
    height: var(--bh-space-12);
    border-radius: var(--bh-radius-md);
    display: grid;
    place-items: center;
    background: var(--bh-brand-soft);
    color: var(--bh-brand);
    margin-bottom: var(--bh-space-4);
}

.bh-grow-card__title {
    margin: 0 0 var(--bh-space-2);
    font-size: 1.125rem;
    font-weight: 800;
    color: var(--bh-slate-900);
}

.bh-grow-card__lead {
    margin: 0;
    font-size: 0.84375rem;
    line-height: 1.55;
    color: var(--bh-slate-500);
}

.bh-grow-card__cta {
    position: absolute;
    right: var(--bh-space-5);
    bottom: var(--bh-space-5);
    width: var(--bh-control-height);
    height: var(--bh-control-height);
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: var(--bh-brand);
    color: var(--bh-surface);
    text-decoration: none;
    box-shadow: var(--bh-shadow-md);
}

.bh-skin-spotlight {
    padding: var(--bh-space-16) 0;
    background: linear-gradient(135deg, var(--bh-indigo-700) 0%, var(--bh-brand) 48%, var(--bh-slate-950) 100%);
    color: var(--bh-slate-50);
}

.bh-skin-spotlight__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    gap: var(--bh-space-8);
    align-items: center;
}

@media (max-width: 960px) {
    .bh-skin-spotlight__grid {
        grid-template-columns: 1fr;
    }
}

.bh-skin-spotlight__title {
    margin: var(--bh-space-3) 0 var(--bh-space-4);
    font-size: clamp(1.5rem, 2.8vw, 2.125rem);
    font-weight: 800;
    line-height: 1.2;
}

.bh-skin-spotlight__title span {
    color: var(--bh-brand-soft);
}

.bh-skin-spotlight__lead {
    margin: 0 0 var(--bh-space-5);
    font-size: 0.90625rem;
    line-height: 1.6;
    color: color-mix(in srgb, var(--bh-slate-50) 82%, transparent);
    max-width: 48ch;
}

.bh-skin-spotlight__list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: var(--bh-space-3);
}

.bh-skin-spotlight__list li {
    display: flex;
    align-items: center;
    gap: var(--bh-space-3);
    font-size: 0.875rem;
    font-weight: 600;
}

.bh-skin-spotlight__list i {
    color: var(--bh-brand-soft);
}

.bh-ecosystem-cta {
    padding: var(--bh-space-10) 0;
    background: var(--bh-gradient-action);
    color: var(--bh-surface);
}

.bh-ecosystem-cta__inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--bh-space-6);
}

.bh-ecosystem-cta__title {
    margin: 0 0 var(--bh-space-4);
    font-family: var(--bh-font-heading);
    font-size: clamp(1.375rem, 2.5vw, 1.875rem);
    font-weight: 800;
    line-height: 1.2;
}

.bh-ecosystem-cta__pillars {
    display: flex;
    flex-wrap: wrap;
    gap: var(--bh-space-6);
    list-style: none;
    margin: 0;
    padding: 0;
}

.bh-ecosystem-cta__pillars li {
    display: flex;
    align-items: flex-start;
    gap: var(--bh-space-3);
    max-width: 14rem;
}

.bh-ecosystem-cta__pillars i {
    margin-top: var(--bh-space-1);
    opacity: 0.9;
}

.bh-ecosystem-cta__pillar-text strong {
    display: block;
    font-size: 0.875rem;
}

.bh-ecosystem-cta__pillar-text span {
    display: block;
    font-size: 0.75rem;
    opacity: 0.85;
    margin-top: var(--bh-space-1);
}

.bh-hero-btn--ecosystem {
    display: inline-flex;
    align-items: center;
    gap: var(--bh-space-3);
    padding: var(--bh-space-4) var(--bh-space-6);
    border-radius: var(--bh-radius-pill);
    background: var(--bh-surface);
    color: var(--bh-brand);
    font-weight: 700;
    text-decoration: none;
    box-shadow: var(--bh-shadow-md);
    white-space: nowrap;
}

.bh-hero-btn--ecosystem:hover {
    background: var(--bh-slate-50);
}

/* ========================================================================= */
/* IMMEDIATE CATEGORY ICON RAIL                                              */
/* ========================================================================= */
.bh-category-rail {
    background: #FFFFFF;
    border-top: 1px solid #E2E8F0;
    border-bottom: 1px solid #E2E8F0;
    padding: 22px 0 24px;
    width: 100%;
}

.bh-category-rail__header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}

.bh-kicker--category-rail {
    color: #0284C7;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 700;
    margin-bottom: 4px;
}

.bh-category-rail__heading {
    margin: 0;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 19px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.015em;
    line-height: 1.25;
}

.bh-category-rail__link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #0284C7;
    text-decoration: none;
    transition: color 0.15s ease, transform 0.15s ease;
    white-space: nowrap;
    outline: none;
}

.bh-category-rail__link:hover {
    color: #0369A1;
    transform: translateX(2px);
}

.bh-category-rail__link:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-category-rail__grid {
    display: grid;
    grid-template-columns: repeat(9, minmax(0, 1fr));
    gap: 10px;
}

.bh-category-rail__tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 12px 6px 10px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    text-decoration: none;
    position: relative;
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    outline: none;
}

.bh-category-rail__tile:hover {
    background: #FFFFFF;
    border-color: #0284C7;
    transform: translateY(-2px);
    box-shadow: 0 8px 16px -4px rgba(15, 23, 42, 0.08);
}

.bh-category-rail__tile:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-category-rail__icon-pod {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease, transform 0.15s ease;
    overflow: hidden;
}

.bh-category-rail__tile:hover .bh-category-rail__icon-pod {
    border-color: #0284C7;
    transform: scale(1.05);
}

.bh-category-rail__img {
    width: 30px;
    height: 30px;
    object-fit: contain;
}

.bh-category-rail__icon-pod i {
    font-size: 18px;
    color: #0284C7;
}

.bh-category-rail__name {
    font-size: 11.5px;
    font-weight: 700;
    color: #1E293B;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    min-height: 28px;
}

.bh-category-rail__tile:hover .bh-category-rail__name {
    color: #0284C7;
}

@media (max-width: 1024px) {
    .bh-category-rail__grid {
        display: flex;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 6px;
        gap: 10px;
    }

    .bh-category-rail__tile {
        flex: 0 0 100px;
        scroll-snap-align: start;
    }
}

@media (max-width: 640px) {
    .bh-category-rail {
        padding: 16px 0 18px;
    }

    .bh-category-rail__heading {
        font-size: 16px;
    }

    .bh-category-rail__tile {
        flex: 0 0 88px;
        padding: 10px 4px 8px;
    }

    .bh-category-rail__icon-pod {
        width: 38px;
        height: 38px;
    }

    .bh-category-rail__img {
        width: 24px;
        height: 24px;
    }

    .bh-category-rail__name {
        font-size: 10.5px;
        min-height: 26px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .bh-category-rail__tile,
    .bh-category-rail__icon-pod,
    .bh-category-rail__link {
        transition: none !important;
        transform: none !important;
    }
}

/* ========================================================================= */
/* 2. HIGH-YIELD TRUST RAIL                                                  */
/* ========================================================================= */
.bh-trust-rail {
    background: #FFFFFF;
    border-top: 1px solid #E2E8F0;
    border-bottom: 1px solid #E2E8F0;
    padding: 20px 0;
    width: 100%;
}

.bh-trust-rail__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0;
    align-items: center;
    width: 100%;
}

.bh-trust-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 22px;
    border-radius: var(--bh-radius-md, 8px);
    position: relative;
    outline: none;
    cursor: default;
    user-select: none;
    transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.2s ease;
}

/* Accessible Keyboard Focus Ring */
.bh-trust-card:focus-visible {
    outline: 2px solid #b81768;
    outline-offset: 2px;
}

/* Subtle light vertical divider between rail sections */
.bh-trust-card:not(:last-child)::after {
    content: '';
    position: absolute;
    right: 0;
    top: 18%;
    height: 64%;
    width: 1px;
    background: #E2E8F0;
    pointer-events: none;
    transition: opacity 0.2s ease;
}

/* Hover effect on cards */
.bh-trust-card:hover {
    background: #F8FAFC;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px -4px rgba(8, 27, 51, 0.08);
}

.bh-trust-card:hover::after {
    opacity: 0.3;
}

.bh-trust-card__icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #F1F5F9;
    color: #081B33;
    display: grid;
    place-items: center;
    font-size: 18px;
    flex-shrink: 0;
    transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                color 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.2s ease;
}

.bh-trust-card__icon i {
    color: #081B33;
    font-size: 18px;
    transition: color 0.2s ease;
}

/* On hover / focus: Icon container becomes Berry, icon turns pure WHITE */
.bh-trust-card:hover .bh-trust-card__icon,
.bh-trust-card:focus-visible .bh-trust-card__icon {
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%)) !important;
    color: #FFFFFF !important;
    box-shadow: 0 4px 14px rgba(184, 23, 104, 0.32);
    transform: scale(1.06);
}

.bh-trust-card:hover .bh-trust-card__icon i,
.bh-trust-card:focus-visible .bh-trust-card__icon i {
    color: #FFFFFF !important;
}

.bh-trust-card__body {
    min-width: 0;
}

.bh-trust-card__body strong {
    display: block;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 13.5px;
    font-weight: 750;
    color: #0F172A;
    margin-bottom: 3px;
    letter-spacing: -0.01em;
}

.bh-trust-card__body p {
    margin: 0;
    font-family: var(--bh-font-interface, 'Inter', sans-serif);
    font-size: 12px;
    line-height: 1.45;
    color: #64748B;
}

@media (prefers-reduced-motion: reduce) {
    .bh-trust-card,
    .bh-trust-card__icon {
        transition: none !important;
        transform: none !important;
    }
}

/* ========================================================================= */
/* 3. UNIVERSAL DYNAMIC EQUIPMENT CATEGORY MATRIX (HARDWARE FAMILIES)        */
/* ========================================================================= */
.bh-dept-matrix {
    padding: 24px 0 32px !important;
    background: #F8FAFC;
    border-top: 1px solid #E2E8F0;
    border-bottom: 1px solid #E2E8F0;
}

.bh-kicker--dept {
    color: #0369A1;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 6px;
}

.bh-section-link--dept {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13.5px;
    font-weight: 700;
    color: #0F172A;
    text-decoration: none;
    padding: 9px 18px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    align-self: flex-start;
}

.bh-section-link--dept:hover {
    border-color: #0F172A;
    background: #F1F5F9;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px -2px rgba(15, 23, 42, 0.08);
}

.bh-section-link--dept:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-dept-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
}

.bh-dept-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: var(--bh-radius-lg, 12px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.04);
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1),
                border-color 0.25s ease;
}

.bh-dept-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 32px -8px rgba(15, 23, 42, 0.12);
    border-color: #0F172A;
}

.bh-dept-card__visual {
    position: relative;
    height: 184px;
    background: radial-gradient(ellipse 90% 80% at 50% 65%, #0f2c4e 0%, #081B33 60%, #040e1c 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    text-decoration: none;
    outline: none;
}

.bh-dept-card__visual:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: -2px;
}

.bh-dept-visual-glow {
    position: absolute;
    inset: 10% 20% 0 20%;
    background: radial-gradient(circle, rgba(0, 242, 254, 0.25) 0%, transparent 70%);
    filter: blur(28px);
    pointer-events: none;
    transition: opacity 0.3s ease;
}

.bh-dept-card:hover .bh-dept-visual-glow {
    opacity: 1;
    background: radial-gradient(circle, rgba(0, 242, 254, 0.38) 0%, transparent 70%);
}

.bh-dept-card__visual img {
    position: relative;
    z-index: 2;
    max-height: 144px;
    max-width: 82%;
    object-fit: contain;
    filter: drop-shadow(0 14px 20px rgba(2, 6, 23, 0.65));
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), filter 0.3s ease;
}

.bh-dept-card:hover .bh-dept-card__visual img {
    transform: translateY(-3px) scale(1.05);
    filter: drop-shadow(0 18px 26px rgba(2, 6, 23, 0.75)) drop-shadow(0 0 16px rgba(0, 242, 254, 0.28));
}

.bh-dept-card__spec {
    position: absolute;
    top: 12px;
    left: 12px;
    z-index: 3;
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 700;
    color: #00F2FE;
    background: rgba(8, 27, 51, 0.75);
    border: 1px solid rgba(0, 242, 254, 0.35);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    letter-spacing: -0.01em;
}

.bh-dept-card__content {
    padding: 16px 18px 16px;
    display: flex;
    flex-direction: column;
    flex: 1;
    gap: 12px;
}

.bh-dept-card__title-link {
    text-decoration: none;
    color: inherit;
    outline: none;
}

.bh-dept-card__title-link:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-dept-card__name {
    margin: 0 0 4px;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 16px;
    font-weight: 750;
    color: #0F172A;
    line-height: 1.25;
    letter-spacing: -0.015em;
    transition: color 0.15s ease;
}

.bh-dept-card:hover .bh-dept-card__name {
    color: #0284C7;
}

.bh-dept-card__sub {
    margin: 0;
    font-size: 12px;
    line-height: 1.45;
    color: #64748B;
}

.bh-dept-card__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 2px;
}

.bh-dept-chip {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 6px;
    background: #F1F5F9;
    color: #334155;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    border: 1px solid #E2E8F0;
    transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    outline: none;
}

.bh-dept-chip:hover {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}

.bh-dept-chip:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 1px;
}

.bh-dept-card__footer {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

.bh-dept-card__action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    color: #0284C7;
    text-decoration: none;
    transition: color 0.15s ease, transform 0.15s ease;
    outline: none;
}

.bh-dept-card__action:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-dept-card:hover .bh-dept-card__action {
    color: #0369A1;
}

.bh-dept-card:hover .bh-dept-card__action i {
    transform: translateX(3px);
}

.bh-dept-card__action i {
    font-size: 11px;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

@media (prefers-reduced-motion: reduce) {
    .bh-dept-card,
    .bh-dept-card__visual img,
    .bh-dept-card__action i,
    .bh-section-link--dept {
        transition: none !important;
        transform: none !important;
    }
}

/* ========================================================================= */
/* 4. INTERACTIVE APPLICATION SIZING HUB (OPTION 1)                          */
/* ========================================================================= */
.bh-app-hub {
    padding: 48px 0 56px;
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
    padding: 14px 18px;
    background: #FFFFFF;
    border: 1.5px solid #E2E8F0;
    border-radius: var(--bh-radius-md, 8px);
    cursor: pointer;
    text-align: left;
    outline: none;
    transition: background-color 0.15s ease,
                border-color 0.15s ease,
                box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.bh-app-tab:hover {
    border-color: #CBD5E1;
    background: #F8FAFC;
    transform: translateY(-1px);
}

.bh-app-tab:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-app-tab i {
    font-size: 18px;
    color: #64748B;
    transition: color 0.15s ease;
}

.bh-app-tab__title {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: 13.5px;
    font-weight: 750;
    color: #0F172A;
    flex: 1;
    letter-spacing: -0.01em;
    transition: color 0.15s ease;
}

.bh-tab-badge {
    font-size: 11px;
    font-weight: 650;
    color: #64748B;
    background: #F1F5F9;
    border: 1px solid #E2E8F0;
    padding: 3px 8px;
    border-radius: var(--bh-radius-pill, 9999px);
    white-space: nowrap;
    transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.bh-app-tab.is-active {
    background: #081B33;
    border-color: #081B33;
    box-shadow: 0 4px 16px rgba(8, 27, 51, 0.18);
}

.bh-app-tab.is-active i {
    color: #00F2FE;
}

.bh-app-tab.is-active .bh-app-tab__title {
    color: #FFFFFF;
}

.bh-app-tab.is-active .bh-tab-badge {
    background: rgba(0, 242, 254, 0.15);
    border-color: rgba(0, 242, 254, 0.35);
    color: #00F2FE;
}

/* Showcase Pod */
.bh-app-showcase {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.95fr);
    gap: 28px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: var(--bh-radius-lg, 12px);
    padding: 32px;
    align-items: stretch;
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.04);
}

.bh-app-showcase__content {
    display: flex;
    flex-direction: column;
}

.bh-app-badge-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}

.bh-app-capacity-tag {
    display: inline-block;
    font-size: 11.5px;
    font-weight: 750;
    color: var(--bh-brand-action, #b81768);
    background: rgba(184, 23, 104, 0.08);
    border: 1px solid rgba(184, 23, 104, 0.2);
    padding: 3px 10px;
    border-radius: var(--bh-radius-pill, 9999px);
}

.bh-app-topology-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 650;
    color: #059669;
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    padding: 3px 9px;
    border-radius: var(--bh-radius-pill, 9999px);
}

.bh-app-title {
    margin: 0 0 8px;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    font-size: 22px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.02em;
    line-height: 1.25;
}

.bh-app-lead {
    margin: 0 0 20px;
    font-size: 13.5px;
    line-height: 1.55;
    color: #475569;
}

/* 4-Part BOM Architecture Grid */
.bh-app-bom-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}

.bh-app-bom-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 1px 2px rgba(8, 27, 51, 0.03);
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                border-color 0.2s ease,
                box-shadow 0.2s ease;
}

.bh-app-bom-card:hover {
    border-color: rgba(184, 23, 104, 0.35);
    box-shadow: 0 6px 16px -4px rgba(8, 27, 51, 0.08);
    transform: translateY(-2px);
}

.bh-app-bom-card__header {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 6px;
}

.bh-app-bom-card__icon {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    background: #F1F5F9;
    color: #0284C7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    flex-shrink: 0;
}

.bh-app-bom-card__meta {
    flex: 1;
    min-width: 0;
}

.bh-app-bom-card__cat {
    display: block;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748B;
    margin-bottom: 2px;
}

.bh-app-bom-card__title {
    margin: 0;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 13px;
    font-weight: 750;
    color: #0F172A;
    line-height: 1.3;
}

.bh-app-bom-card__desc {
    margin: 0 0 10px;
    font-size: 11.5px;
    line-height: 1.45;
    color: #64748B;
}

.bh-app-bom-card__footer {
    margin-top: auto;
}

.bh-app-bom-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--bh-brand-action, #b81768);
    text-decoration: none;
    outline: none;
    transition: color 0.15s ease, transform 0.15s ease;
}

.bh-app-bom-chip i {
    font-size: 10px;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.bh-app-bom-chip:hover {
    color: #820d44;
    text-decoration: underline;
}

.bh-app-bom-chip:hover i {
    transform: translateX(3px);
}

.bh-app-bom-chip:focus-visible {
    outline: 2px solid #b81768;
    outline-offset: 2px;
}

/* CTA Row */
.bh-app-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: auto;
}

.bh-btn--secondary-outline {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: clamp(36px, 4.2vh, 42px);
    padding: 0 clamp(16px, 1.2vw, 20px);
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', 'Inter', sans-serif);
    background: #FFFFFF;
    color: #1E293B !important;
    border: 1.5px solid #CBD5E1;
    text-decoration: none;
    outline: none;
    transition: background-color 0.15s ease,
                border-color 0.15s ease,
                color 0.15s ease,
                transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.bh-btn--secondary-outline:hover {
    background: #F1F5F9;
    border-color: #94A3B8;
    color: #0F172A !important;
    transform: translateY(-1px);
}

.bh-btn--secondary-outline:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

/* ========================================================================= */
/* INTEGRATED VECTOR SINGLE-LINE DIAGRAM (SLD) TOPOLOGY STAGE (OPTION A)     */
/* ========================================================================= */
.bh-sld-stage {
    background: radial-gradient(ellipse 90% 80% at 50% 65%, #0b1f3b 0%, #061224 60%, #030a14 100%);
    border: 1px solid rgba(56, 189, 248, 0.22);
    border-radius: 12px;
    padding: 22px 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    color: #FFFFFF;
    position: relative;
    overflow: hidden;
    box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.08), 0 12px 32px rgba(2, 6, 23, 0.35);
    min-height: 480px;
}

.bh-sld-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.bh-sld-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    font-weight: 700;
    color: #00F2FE;
    text-transform: capitalize;
}

.bh-sld-bus-badge {
    font-size: 11px;
    font-weight: 650;
    color: #94A3B8;
    background: rgba(255, 255, 255, 0.08);
    padding: 3px 10px;
    border-radius: 4px;
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.bh-sld-board {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    flex: 1;
    justify-content: center;
    padding: 4px 0;
}

/* Busbar Stations */
.bh-sld-station {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 12px;
    border-radius: 8px;
    padding: 10px 14px;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.bh-sld-station--pv {
    background: rgba(245, 158, 11, 0.08);
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.bh-sld-station--pv:hover {
    border-color: #F59E0B;
}

.bh-sld-station__icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.bh-sld-station__icon--pv {
    background: rgba(245, 158, 11, 0.2);
    color: #FBBF24;
}

.bh-sld-station__info {
    flex: 1;
    min-width: 0;
}

.bh-sld-station__label {
    display: block;
    font-size: 10.5px;
    font-weight: 600;
    color: #94A3B8;
    text-transform: capitalize;
    margin-bottom: 2px;
}

.bh-sld-station__val {
    display: block;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 14.5px;
    font-weight: 800;
    color: #FFFFFF;
    line-height: 1.2;
}

.bh-sld-station__sub {
    font-size: 11px;
    color: #94A3B8;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-align: right;
    max-width: 160px;
}

/* Center Engine Core */
.bh-sld-station--engine {
    background: rgba(2, 132, 199, 0.14);
    border: 1px solid rgba(0, 242, 254, 0.45);
    box-shadow: 0 0 16px rgba(0, 242, 254, 0.1);
}

.bh-sld-station--engine:hover {
    border-color: #00F2FE;
    background: rgba(2, 132, 199, 0.2);
}

.bh-sld-station__icon--engine {
    background: rgba(0, 242, 254, 0.2);
    color: #00F2FE;
}

.bh-sld-engine-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 700;
    color: #00F2FE;
    background: rgba(0, 242, 254, 0.1);
    border: 1px solid rgba(0, 242, 254, 0.3);
    padding: 3px 9px;
    border-radius: 9999px;
    white-space: nowrap;
}

/* Conduits & Flow Badges (Zero Overlap Guaranteed) */
.bh-sld-conduit-track--vertical {
    height: 38px;
    width: 100%;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.bh-sld-conduit-line {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 50%;
    width: 2px;
    transform: translateX(-50%);
    background: #0284C7;
    z-index: 1;
}

.bh-sld-conduit-pill {
    position: relative;
    z-index: 2;
    background: #061426;
    border-radius: 9999px;
    font-size: 10.5px;
    font-weight: 700;
    padding: 3px 10px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.45);
}

.bh-conduit-pill--dc {
    border: 1px solid #0284C7;
    color: #38BDF8;
}

.bh-conduit-pill--dc i {
    font-size: 9px;
    color: #00F2FE;
}

/* Split Conduit Track */
.bh-sld-conduit-track--split {
    height: 44px;
    width: 100%;
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.bh-sld-split-wires {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    right: 0;
    pointer-events: none;
    z-index: 1;
}

.bh-sld-wire-stem {
    position: absolute;
    top: 0;
    left: 50%;
    height: 14px;
    width: 2px;
    transform: translateX(-50%);
    background: #0284C7;
}

.bh-sld-wire-crossbar {
    position: absolute;
    top: 14px;
    left: 25%;
    right: 25%;
    height: 2px;
    background: #0284C7;
}

.bh-sld-wire-drop {
    position: absolute;
    top: 14px;
    bottom: 0;
    width: 2px;
}

.bh-sld-wire-drop--left {
    left: 25%;
    background: #10B981;
}

.bh-sld-wire-drop--right {
    right: 25%;
    background: #38BDF8;
}

.bh-sld-split-pills {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 12px;
    position: relative;
    z-index: 2;
    text-align: center;
}

.bh-sld-split-pills .bh-sld-conduit-pill {
    margin: 0 auto;
}

.bh-conduit-pill--ess {
    border: 1px solid rgba(16, 185, 129, 0.55);
    color: #34D399;
}

.bh-conduit-pill--ess i {
    font-size: 9px;
    color: #10B981;
}

.bh-conduit-pill--ac {
    border: 1px solid rgba(56, 189, 248, 0.55);
    color: #38BDF8;
}

.bh-conduit-pill--ac i {
    font-size: 9px;
    color: #00F2FE;
}

/* Downstream Dual Terminals Grid */
.bh-sld-terminals-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 12px;
    width: 100%;
}

.bh-sld-terminal {
    background: rgba(15, 44, 78, 0.55);
    border: 1px solid rgba(56, 189, 248, 0.22);
    border-radius: 8px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.bh-sld-terminal--storage:hover {
    border-color: #10B981;
    background: rgba(16, 185, 129, 0.08);
}

.bh-sld-terminal--loads:hover {
    border-color: #818CF8;
    background: rgba(129, 140, 248, 0.08);
}

.bh-sld-terminal__head {
    display: flex;
    align-items: center;
    gap: 8px;
}

.bh-sld-terminal__icon {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    flex-shrink: 0;
}

.bh-sld-terminal__icon--storage {
    background: rgba(16, 185, 129, 0.18);
    color: #34D399;
}

.bh-sld-terminal__icon--loads {
    background: rgba(129, 140, 248, 0.18);
    color: #818CF8;
}

.bh-sld-terminal__kicker {
    font-size: 10.5px;
    font-weight: 650;
    color: #94A3B8;
    text-transform: capitalize;
}

.bh-sld-terminal__content {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.bh-sld-terminal__title {
    font-size: 12.5px;
    font-weight: 750;
    color: #FFFFFF;
    line-height: 1.3;
}

.bh-sld-terminal__desc {
    font-size: 11px;
    color: #94A3B8;
    line-height: 1.35;
}

/* Live Telemetry Strip */
.bh-sld-telemetry {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    width: 100%;
}

.bh-sld-telemetry-tile {
    background: rgba(15, 44, 78, 0.55);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    padding: 10px 8px;
    text-align: center;
}

.bh-sld-telemetry-label {
    display: block;
    font-size: 10px;
    font-weight: 600;
    color: #94A3B8;
    margin-bottom: 3px;
}

.bh-sld-telemetry-val {
    display: block;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 14.5px;
    font-weight: 800;
    color: #00F2FE;
    line-height: 1.2;
}

.bh-sld-telemetry-sub {
    display: block;
    font-size: 9.5px;
    color: #64748B;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (max-width: 640px) {
    .bh-sld-stage {
        padding: 16px 14px;
        min-height: auto;
    }

    .bh-sld-station__sub {
        display: none;
    }

    .bh-sld-conduit-pill {
        font-size: 9.5px;
        padding: 2px 7px;
    }

    .bh-sld-split-pills {
        gap: 6px;
    }

    .bh-sld-terminals-grid {
        gap: 8px;
    }

    .bh-sld-terminal {
        padding: 9px;
    }

    .bh-sld-terminal__title {
        font-size: 11.5px;
    }

    .bh-sld-terminal__desc {
        font-size: 10px;
    }

    .bh-sld-telemetry {
        gap: 6px;
    }

    .bh-sld-telemetry-tile {
        padding: 8px 4px;
    }

    .bh-sld-telemetry-val {
        font-size: 13px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .bh-sld-station,
    .bh-sld-terminal,
    .bh-app-tab,
    .bh-app-bom-card,
    .bh-btn--secondary-outline {
        transition: none !important;
        transform: none !important;
    }
}

/* ========================================================================= */
/* 5. THE UNIFIED POWER EQUIPMENT HUB                                        */
/* ========================================================================= */
.bh-catalog-section {
    padding: 56px 0;
}

.bh-catalog-tabs-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 24px;
    padding-bottom: 4px;
}

.bh-catalog-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 650;
    background: #FFFFFF;
    color: #475569;
    border: 1px solid #E2E8F0;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}

.bh-catalog-tab-btn:hover {
    background: #F8FAFC;
    border-color: #CBD5E1;
    color: #081B33;
}

.bh-catalog-tab-btn:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-catalog-tab-btn--active {
    background: #081B33;
    color: #FFFFFF;
    border-color: #081B33;
    box-shadow: 0 4px 12px rgba(8, 27, 51, 0.14);
}

.bh-catalog-tab-btn--active:hover {
    background: #0F2C4E;
    border-color: #0F2C4E;
    color: #FFFFFF;
}

.bh-catalog-tab-btn--hot {
    background: #FFF1F2;
    border-color: #FECDD3;
    color: #BE123C;
}

.bh-catalog-tab-btn--hot:hover {
    background: #FFE4E6;
    border-color: #FDA4AF;
    color: #9F1239;
}

.bh-catalog-tab-btn--hot.bh-catalog-tab-btn--active {
    background: #BE123C;
    border-color: #BE123C;
    color: #FFFFFF;
    box-shadow: 0 4px 12px rgba(190, 18, 60, 0.25);
}

.bh-catalog-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 999px;
    background: #F1F5F9;
    color: #64748B;
}

.bh-catalog-tab-btn--active .bh-catalog-tab-count {
    background: rgba(255, 255, 255, 0.2);
    color: #FFFFFF;
}

.bh-catalog-tab-btn--hot .bh-catalog-tab-count {
    background: rgba(244, 63, 94, 0.15);
    color: #BE123C;
}

.bh-catalog-tab-btn--hot.bh-catalog-tab-btn--active .bh-catalog-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

.bh-catalog-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

.bh-catalog-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 32px;
    padding-top: 20px;
    border-top: 1px solid #E2E8F0;
    flex-wrap: wrap;
}

.bh-catalog-foot__text {
    margin: 0;
    font-size: 13px;
    color: #64748B;
}

.bh-catalog-foot__text strong {
    color: #0F172A;
    font-weight: 700;
}

.bh-catalog-foot__link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13.5px;
    font-weight: 700;
    color: #081B33;
    text-decoration: none;
    transition: color 0.15s ease, gap 0.15s ease;
}

.bh-catalog-foot__link:hover {
    color: var(--bh-brand, #a91560);
    gap: 12px;
}

.bh-catalog-foot__link:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

/* ========================================================================= */
/* 6. THE EPC CONTRACTING COMMAND DECK (OPTION A)                            */
/* ========================================================================= */
.bh-b2b-desk {
    position: relative;
    overflow: hidden;
    background: radial-gradient(ellipse 100% 90% at 50% 50%, #0d2847 0%, #081B33 60%, #040e1c 100%);
    color: #FFFFFF;
    padding: 64px 0;
    border-top: 1px solid rgba(56, 189, 248, 0.2);
    border-bottom: 1px solid rgba(56, 189, 248, 0.15);
}

.bh-b2b-mesh {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(56, 189, 248, 0.08) 1px, transparent 1px);
    background-size: 32px 32px;
    pointer-events: none;
    opacity: 0.7;
}

.bh-b2b-container {
    position: relative;
    z-index: 2;
}

.bh-b2b-deck {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
    gap: 48px;
    align-items: center;
}

.bh-b2b-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 11.5px;
    font-weight: 700;
    color: #00F2FE;
    background: rgba(0, 242, 254, 0.08);
    border: 1px solid rgba(0, 242, 254, 0.25);
    padding: 4px 12px;
    border-radius: 9999px;
    margin-bottom: 16px;
}

.bh-b2b-title {
    margin: 0 0 14px;
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: clamp(22px, 2.3vw, 32px);
    font-weight: 800;
    line-height: 1.25;
    color: #FFFFFF;
}

.bh-b2b-lead {
    margin: 0 0 24px;
    font-size: 14.5px;
    line-height: 1.6;
    color: #94A3B8;
    max-width: 620px;
}

/* 3 Contractor Trust Credentials Grid */
.bh-b2b-credentials {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.bh-b2b-cred {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.bh-cred-icon {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    background: rgba(14, 165, 233, 0.15);
    border: 1px solid rgba(56, 189, 248, 0.3);
    color: #38BDF8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    transition: transform 0.2s ease, border-color 0.2s ease;
}

.bh-b2b-cred:hover .bh-cred-icon {
    transform: scale(1.05);
    border-color: #00F2FE;
    color: #00F2FE;
}

.bh-cred-body {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.bh-cred-title {
    font-size: 13.5px;
    font-weight: 750;
    color: #F1F5F9;
    line-height: 1.3;
}

.bh-cred-sub {
    font-size: 12px;
    color: #94A3B8;
    line-height: 1.4;
}

/* Right: High-Contrast Tender Procurement Action Deck */
.bh-b2b-action-deck {
    position: relative;
    border-radius: 14px;
    background: linear-gradient(145deg, rgba(15, 44, 78, 0.85) 0%, rgba(8, 27, 51, 0.95) 100%);
    border: 1px solid rgba(56, 189, 248, 0.3);
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4), inset 0 1px 1px rgba(255, 255, 255, 0.1);
    padding: 28px 26px;
    overflow: hidden;
}

.bh-action-deck__glow {
    position: absolute;
    width: 220px;
    height: 220px;
    top: -50px;
    right: -50px;
    background: radial-gradient(circle, rgba(0, 242, 254, 0.15) 0%, transparent 70%);
    filter: blur(30px);
    pointer-events: none;
}

.bh-action-deck__inner {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.bh-sla-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 700;
    color: #10B981;
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.3);
    padding: 3px 10px;
    border-radius: 6px;
    align-self: flex-start;
}

.bh-action-deck__title {
    font-family: var(--bh-font-heading, 'Plus Jakarta Sans', sans-serif);
    font-size: 18px;
    font-weight: 800;
    color: #FFFFFF;
    line-height: 1.3;
    margin: 8px 0 6px;
}

.bh-action-deck__lead {
    font-size: 12.5px;
    line-height: 1.5;
    color: #94A3B8;
    margin: 0;
}

.bh-action-deck__buttons {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 4px;
}

.bh-btn--wide {
    width: 100%;
    justify-content: center;
    gap: 8px;
}

.bh-action-deck__footer {
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    text-align: center;
}

.bh-deck-guarantee {
    font-size: 11.5px;
    font-weight: 600;
    color: #94A3B8;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* ========================================================================= */
/* 7. AUTHORIZED TIER-1 MANUFACTURER BRAND HUB                               */
/* ========================================================================= */
.bh-brand-hub {
    padding: 64px 0 72px;
    background: #F8FAFC;
    border-top: 1px solid #E2E8F0;
}

.bh-kicker--brand {
    color: #0369A1;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 8px;
}

.bh-brand-hub__head {
    align-items: flex-start;
}

.bh-brand-hub__intro {
    max-width: 820px;
}

.bh-brand-trust-chips {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 14px;
    flex-wrap: wrap;
}

.bh-trust-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    padding: 4px 10px;
    border-radius: 9999px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}

.bh-trust-chip i {
    color: #0284C7;
    font-size: 11px;
}

.bh-section-link--brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13.5px;
    font-weight: 700;
    color: #0F172A;
    text-decoration: none;
    padding: 9px 18px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    align-self: flex-start;
}

.bh-section-link--brand:hover {
    border-color: #0F172A;
    background: #F1F5F9;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px -2px rgba(15, 23, 42, 0.08);
}

.bh-section-link--brand:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-brand-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.bh-brand-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 18px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    text-decoration: none;
    outline: none;
    min-width: 0;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.bh-brand-card:hover {
    transform: translateY(-3px);
    border-color: #0F172A;
    box-shadow: 0 12px 24px -4px rgba(15, 23, 42, 0.08);
}

.bh-brand-card:focus-visible {
    outline: 2px solid #00F2FE;
    outline-offset: 2px;
}

.bh-brand-card__image-box {
    height: 56px;
    background: #F8FAFC;
    border: 1px solid #F1F5F9;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px 16px;
    margin-bottom: 14px;
    flex-shrink: 0;
}

.bh-brand-card__image-box img {
    max-width: 100%;
    max-height: 38px;
    object-fit: contain;
}

.bh-brand-card__body {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    flex-grow: 1;
    min-width: 0;
}

.bh-brand-card__top {
    min-width: 0;
}

.bh-brand-card__name {
    font-size: 15px;
    font-weight: 750;
    color: #0F172A;
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.bh-brand-card__domain {
    font-size: 12px;
    color: #64748B;
    display: block;
    margin-top: 3px;
    margin-bottom: 12px;
    line-height: 1.35;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.bh-brand-card__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px dashed #F1F5F9;
}

.bh-brand-card__status {
    font-size: 11px;
    color: #047857;
    font-weight: 650;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    padding: 2px 7px;
    border-radius: 9999px;
    white-space: nowrap;
}

.bh-brand-card__status i {
    font-size: 10px;
    color: #059669;
}

.bh-brand-card__arrow {
    color: #94A3B8;
    font-size: 11px;
    transition: color 0.15s ease, transform 0.15s ease;
}

.bh-brand-card:hover .bh-brand-card__arrow {
    color: #0F172A;
    transform: translateX(3px);
}

/* 12th Card: Directory Portal */
.bh-brand-card--portal {
    background: #0F172A;
    border-color: #1E293B;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
}

.bh-brand-card--portal:hover {
    border-color: #00F2FE;
    transform: translateY(-3px);
    box-shadow: 0 12px 28px -4px rgba(0, 242, 254, 0.22);
}

.bh-brand-portal__icon {
    height: 56px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    font-size: 22px;
    color: #00F2FE;
    flex-shrink: 0;
}

.bh-brand-card__name--portal {
    color: #FFFFFF;
}

.bh-brand-card__domain--portal {
    color: #94A3B8;
}

.bh-brand-card--portal .bh-brand-card__footer {
    border-top: 1px dashed rgba(255, 255, 255, 0.15);
}

.bh-brand-portal__action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    color: #00F2FE;
}

.bh-brand-portal__action i {
    transition: transform 0.15s ease;
}

.bh-brand-card--portal:hover .bh-brand-portal__action i {
    transform: translateX(4px);
}

@media (prefers-reduced-motion: reduce) {
    .bh-brand-card,
    .bh-brand-card__arrow,
    .bh-section-link--brand,
    .bh-brand-portal__action i {
        transition: none !important;
        transform: none !important;
    }
}

/* ========================================================================= */
/* RESPONSIVE DESIGN (< 1200px, < 992px, < 640px)                            */
/* ========================================================================= */
@media (max-width: 1199.98px) {
    .bh-dept-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }
    .bh-brand-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 991.98px) {
    .bh-hero-showcase__grid {
        grid-template-columns: 1fr;
        gap: 18px;
        padding-inline: clamp(16px, 4vw, 24px);
    }
    .bh-hero-showcase__visual {
        min-height: auto;
        order: -1;
        display: flex;
        justify-content: center;
        width: 100%;
    }
    .bh-hero-stage {
        min-height: auto;
        width: 100%;
        padding-block: 4px 10px;
    }
    .bh-stage-power-render {
        max-height: clamp(200px, 34vh, 275px);
        max-width: 380px;
        margin: 0 auto;
    }
    .bh-hero-showcase__copy {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        width: 100%;
        max-width: 580px;
        margin-inline: auto;
    }
    .bh-hero-badge {
        margin-inline: auto;
        margin-bottom: 12px;
        font-size: 11.5px;
        padding: 5px 12px;
    }
    .bh-hero-title {
        font-size: clamp(23px, 5.5vw, 30px);
        line-height: 1.18;
        text-align: center;
        max-width: 94%;
        margin-inline: auto;
    }
    .bh-hero-lead {
        font-size: 13.5px;
        line-height: 1.55;
        text-align: center;
        margin: 12px auto 18px;
        max-width: 94%;
        color: #94A3B8;
    }
    .bh-hero-actions {
        display: flex;
        flex-direction: column;
        width: 100%;
        max-width: 360px;
        margin-inline: auto;
        gap: 10px;
        margin-bottom: 18px;
    }
    .bh-hero-btn {
        width: 100%;
        height: 44px;
        justify-content: center;
        font-size: 13px;
    }
    .bh-hero-pillars {
        width: 100%;
        max-width: 440px;
        margin-inline: auto;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
        padding: 8px 10px;
        border-radius: 10px;
    }
    .bh-pillar-col {
        flex-direction: column;
        text-align: center;
        gap: 4px;
    }
    .bh-pillar-icon {
        font-size: 16px;
    }
    .bh-pillar-text strong {
        font-size: 11.5px;
    }
    .bh-pillar-text small {
        font-size: 9.5px;
    }
    .bh-pillar-sep {
        display: none;
    }

    /* Unified Bottom Carousel Controls (Prev + Dots + Next) */
    .bh-hero-carousel-controls {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin-top: 18px;
        position: relative;
        z-index: 10;
        width: 100%;
    }
    .bh-hero-arrow {
        position: static;
        transform: none;
        width: 36px;
        height: 36px;
        font-size: 13px;
    }
    .bh-hero-arrow:hover {
        transform: scale(1.08);
    }
    .bh-hero-pagination {
        position: static;
        transform: none;
    }

    .bh-trust-rail__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 0;
    }
    .bh-trust-card:nth-child(2n)::after {
        display: none;
    }
    .bh-app-tabs {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    .bh-app-showcase {
        grid-template-columns: 1fr;
        padding: 20px;
        gap: 24px;
    }
    .bh-app-bom-grid {
        grid-template-columns: 1fr;
    }
    .bh-catalog-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .bh-b2b-deck {
        grid-template-columns: 1fr;
        gap: 36px;
    }
    .bh-brand-hub__head {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }
    .bh-brand-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
}

@media (max-width: 639.98px) {
    .bh-dept-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .bh-trust-rail__grid {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    .bh-trust-card::after {
        display: none;
    }
    .bh-trust-card {
        padding: 10px 14px;
        background: #F8FAFC;
        border: 1px solid #F1F5F9;
    }
    .bh-stage-power-render {
        max-width: 100%;
    }
    .bh-system-stage__header {
        flex-wrap: wrap;
        gap: 8px;
    }
    .bh-system-stage__tag {
        font-size: 10px;
    }
    .bh-system-stage__capacity {
        font-size: 10px;
    }
    .bh-system-stage__img-wrap {
        height: 165px;
    }
    .bh-system-telemetry {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }
    .bh-telemetry-tile {
        padding: 6px 4px;
    }
    .bh-telemetry-label {
        font-size: 9.5px;
    }
    .bh-telemetry-value {
        font-size: 13px;
    }
    .bh-telemetry-sub {
        font-size: 9px;
    }
    .bh-app-actions {
        flex-direction: column;
        width: 100%;
    }
    .bh-app-actions .bh-hero-btn,
    .bh-app-actions .bh-btn--secondary-outline {
        width: 100%;
        justify-content: center;
    }
    .bh-catalog-tabs-bar {
        gap: 6px;
    }
    .bh-catalog-tab-btn {
        padding: 6px 12px;
        font-size: 12px;
    }
    .bh-catalog-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .bh-catalog-foot {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    .bh-hero-actions {
        flex-direction: column;
    }
    .bh-hero-btn {
        width: 100%;
    }
    .bh-b2b-desk {
        padding: 44px 0;
    }
    .bh-b2b-action-deck {
        padding: 22px 18px;
    }
    .bh-cred-icon {
        width: 32px;
        height: 32px;
        font-size: 13px;
    }
    .bh-brand-hub {
        padding: 44px 0 52px;
    }
    .bh-brand-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .bh-brand-card {
        padding: 12px;
        border-radius: 10px;
    }
    .bh-brand-card__image-box,
    .bh-brand-portal__icon {
        height: 46px;
        margin-bottom: 10px;
        padding: 4px 8px;
    }
    .bh-brand-card__image-box img {
        max-height: 28px;
    }
    .bh-brand-portal__icon {
        font-size: 18px;
    }
    .bh-brand-card__name {
        font-size: 13.5px;
    }
    .bh-brand-card__domain {
        font-size: 11px;
        margin-bottom: 8px;
    }
    .bh-brand-card__status {
        font-size: 10px;
        padding: 1px 6px;
    }
    .bh-brand-trust-chips {
        gap: 6px;
    }
    .bh-trust-chip {
        font-size: 11px;
        padding: 3px 8px;
    }
}
</style>
<style src="../../../../../public/assets/css/bighouz-storefront-shell.css"></style>
