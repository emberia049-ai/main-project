<script setup>
import { Head } from '@inertiajs/vue3'
import { onMounted, onBeforeUnmount, ref, watch } from 'vue'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })
import axios from 'axios'
import {
    Chart,
    CategoryScale,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js'

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip, Legend, Filler)

const props = defineProps({
    pageTitle: { type: String, required: true },
    sections: { type: Object, required: true },
    canViewDashboard: { type: Boolean, default: false },
    smtpAlert: { type: Boolean, default: false },
    vendorSystemEnabled: { type: Boolean, default: false },
    kpis: { type: Object, required: true },
    revenue: { type: Object, required: true },
    funnel: { type: Object, required: true },
    merchant: { type: Object, required: true },
    inhouse: { type: Object, required: true },
    routes: { type: Object, required: true },
})

const categoriesHtml = ref('')
const brandsHtml = ref('')
const sellersHtml = ref('')
const chartCanvas = ref(null)
let revenueChart = null

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
}

function renderRevenueChart() {
    if (!chartCanvas.value) {
        return
    }

    if (revenueChart) {
        revenueChart.destroy()
        revenueChart = null
    }

    const labels = props.revenue.chartLabels ?? []
    const values = (props.revenue.chartValues ?? []).map((v) => Number(v) || 0)

    revenueChart = new Chart(chartCanvas.value, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: props.revenue.yearlySeriesLabel,
                data: values,
                borderColor: '#b81768',
                backgroundColor: 'rgba(184, 23, 104, 0.12)',
                fill: true,
                tension: 0.35,
                pointRadius: 4,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { grid: { color: '#f1f5f9' } },
            },
        },
    })
}

async function loadLeaderboard(url, target) {
    try {
        const { data } = await axios.post(url, { interval_type: 'all' }, {
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
        })
        if (target === 'categories') {
            categoriesHtml.value = data
        } else if (target === 'brands') {
            brandsHtml.value = data
        } else {
            sellersHtml.value = data
        }
    } catch {
        const empty = '<div class="bh-empty-state">No data yet.</div>'
        if (target === 'categories') categoriesHtml.value = empty
        else if (target === 'brands') brandsHtml.value = empty
        else sellersHtml.value = empty
    }
}

onMounted(() => {
    if (!props.canViewDashboard) {
        return
    }
    renderRevenueChart()
    loadLeaderboard(props.routes.inhouseTopCategories, 'categories')
    loadLeaderboard(props.routes.inhouseTopBrands, 'brands')
    if (props.vendorSystemEnabled) {
        loadLeaderboard(props.routes.topSellersProducts, 'sellers')
    }
})

watch(() => props.revenue, () => renderRevenueChart(), { deep: true })

onBeforeUnmount(() => {
    if (revenueChart) {
        revenueChart.destroy()
    }
})
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-dashboard" data-testid="admin-dashboard">
        <header class="bh-admin-dashboard__head">
            <h1>{{ pageTitle }}</h1>
            <a class="bh-admin-dashboard__ops" :href="routes.operationsDashboard">{{ sections.operationsDashboard }} →</a>
        </header>

        <p v-if="!canViewDashboard" class="bh-empty-state">You do not have permission to view this dashboard.</p>

        <template v-else>
            <div v-if="smtpAlert" class="bh-smtp-alert">
                <p>Please configure SMTP settings to enable marketplace customer &amp; seller email notifications.</p>
                <a :href="routes.smtpSettings">Configure Now</a>
            </div>

            <section class="bh-kpi-grid" aria-label="Executive KPIs">
                <article class="bh-kpi-card bh-kpi-card--berry">
                    <div class="bh-kpi-label">{{ sections.platformGmv }}</div>
                    <div class="bh-kpi-val">{{ kpis.platformGmv }}</div>
                    <div class="bh-kpi-sub">This Month: {{ kpis.saleThisMonth }}</div>
                </article>
                <article class="bh-kpi-card bh-kpi-card--navy">
                    <div class="bh-kpi-label">{{ sections.walletBalance }}</div>
                    <div class="bh-kpi-val">{{ kpis.walletBalance }}</div>
                    <p class="bh-kpi-sub">
                        Customers: {{ kpis.totalCustomers }}
                        <a :href="routes.walletHistory">Ledger →</a>
                    </p>
                </article>
                <article class="bh-kpi-card bh-kpi-card--info">
                    <div class="bh-kpi-label">{{ sections.totalOrders }}</div>
                    <div class="bh-kpi-val">{{ kpis.totalOrders }}</div>
                    <p class="bh-kpi-sub">Pending: {{ kpis.pendingOrders }}</p>
                </article>
                <article class="bh-kpi-card bh-kpi-card--success">
                    <div class="bh-kpi-label">{{ sections.marketplaceCatalog }}</div>
                    <div class="bh-kpi-val">{{ kpis.catalogSkus }} SKUs</div>
                    <p class="bh-kpi-sub">Categories: {{ kpis.totalCategories }} · Brands: {{ kpis.totalBrands }}</p>
                </article>
            </section>

            <div class="bh-admin-dashboard__cols">
                <section class="bh-panel">
                    <h2 class="bh-panel-title">{{ sections.revenueTelemetry }}</h2>
                    <p class="bh-panel-subtitle">Platform sales trend across current calendar year</p>
                    <div class="bh-revenue-chart-wrap">
                        <canvas
                            :id="revenue.yearlyChartId"
                            ref="chartCanvas"
                            class="bh-revenue-chart"
                            aria-label="Yearly sales chart"
                            role="img"
                        />
                        <p v-if="!(revenue.chartLabels && revenue.chartLabels.length)" class="bh-empty-state bh-revenue-chart-empty">
                            No yearly sales chart data yet.
                        </p>
                    </div>
                    <p>In-house Sales: {{ revenue.inhouseThisMonth }} · Sellers Sales: {{ revenue.sellerThisMonth }}</p>
                </section>

                <section class="bh-panel">
                    <h2 class="bh-panel-title">{{ sections.orderFulfillmentPipeline }}</h2>
                    <p class="bh-panel-subtitle">Live distribution of customer orders across fulfilment stages</p>
                    <div class="bh-funnel-grid">
                        <a :href="routes.allOrders" class="bh-funnel-step">Placed <strong>{{ funnel.placed }}</strong></a>
                        <a :href="routes.allOrders + '?delivery_status=confirmed'" class="bh-funnel-step">Confirmed <strong>{{ funnel.confirmed }}</strong></a>
                        <a :href="routes.allOrders + '?delivery_status=pending'" class="bh-funnel-step">Pending <strong>{{ funnel.pending }}</strong></a>
                        <a :href="routes.allOrders + '?delivery_status=on_the_way'" class="bh-funnel-step">Shipped <strong>{{ funnel.shipped }}</strong></a>
                        <a :href="routes.allOrders + '?delivery_status=delivered'" class="bh-funnel-step">Delivered <strong>{{ funnel.delivered }}</strong></a>
                    </div>
                </section>
            </div>

            <div class="bh-admin-dashboard__cols">
                <section class="bh-panel">
                    <h2 class="bh-panel-title">{{ sections.merchantEcosystem }}</h2>
                    <p class="bh-panel-subtitle">Seller partners &amp; onboarding verification</p>
                    <p>{{ merchant.totalSellers }} Stores · Approved {{ merchant.approved }} · Pending {{ merchant.pending }}</p>
                    <a :href="routes.sellers">All Sellers →</a>
                </section>

                <section class="bh-panel">
                    <h2 class="bh-panel-title">{{ sections.inhouseRetailPulse }}</h2>
                    <p class="bh-panel-subtitle">Direct flagship fulfillment telemetry</p>
                    <p>{{ inhouse.totalSale }} sales · {{ inhouse.productCount }} in-house products · {{ inhouse.orderCount }} orders</p>
                    <p>Rating {{ inhouse.avgRating }} ★</p>
                    <a :href="routes.inhouseOrders">In-house Orders →</a>
                </section>
            </div>

            <div class="bh-admin-dashboard__cols">
                <section class="bh-panel">
                    <h2 class="bh-panel-title">{{ sections.inhouseTopCategories }}</h2>
                    <div id="inhouse-top-categories" class="bh-panel-body" v-html="categoriesHtml || '<div class=bh-empty-state>Loading…</div>'" />
                </section>
                <section class="bh-panel">
                    <h2 class="bh-panel-title">{{ sections.inhouseTopBrands }}</h2>
                    <div id="inhouse-top-brands" class="bh-panel-body" v-html="brandsHtml || '<div class=bh-empty-state>Loading…</div>'" />
                </section>
            </div>

            <section v-if="vendorSystemEnabled" class="bh-panel">
                <h2 class="bh-panel-title">Top Marketplace Sellers &amp; Products</h2>
                <div id="top-sellers-products-section" class="bh-panel-body" v-html="sellersHtml || '<div class=bh-empty-state>Loading…</div>'" />
            </section>
        </template>
    </main>
</template>

<style scoped>
.bh-admin-dashboard {
    padding: 1.5rem clamp(1rem, 4vw, 2.5rem);
    color: #0f172a;
    display: grid;
    gap: 1.25rem;
}
.bh-admin-dashboard__head { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: baseline; justify-content: space-between; }
.bh-admin-dashboard__ops { font-weight: 600; color: #b81768; }
.bh-kpi-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
.bh-kpi-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1rem 1.1rem; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06); }
.bh-kpi-card--berry { border-top: 3px solid #b81768; }
.bh-kpi-card--navy { border-top: 3px solid #1e3a5f; }
.bh-kpi-card--info { border-top: 3px solid #0284c7; }
.bh-kpi-card--success { border-top: 3px solid #16a34a; }
.bh-kpi-label { font-size: 0.75rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em; }
.bh-kpi-val { font-size: 1.35rem; font-weight: 800; margin: 0.35rem 0; }
.bh-kpi-sub { font-size: 0.8rem; color: #475569; }
.bh-admin-dashboard__cols { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
.bh-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1rem 1.15rem; }
.bh-panel-title { margin: 0 0 0.25rem; font-size: 1.05rem; font-weight: 700; }
.bh-panel-subtitle { margin: 0 0 0.75rem; font-size: 0.85rem; color: #64748b; }
.bh-revenue-chart-wrap { position: relative; height: 230px; margin-bottom: 0.75rem; }
.bh-revenue-chart { width: 100% !important; height: 100% !important; }
.bh-revenue-chart-empty { position: absolute; inset: 0; display: grid; place-items: center; pointer-events: none; }
.bh-funnel-grid { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.bh-funnel-step { padding: 0.5rem 0.75rem; background: #f1f5f9; border-radius: 0.5rem; font-size: 0.85rem; color: #334155; text-decoration: none; }
.bh-smtp-alert { background: #eff6ff; border-left: 4px solid #3b82f6; padding: 0.75rem 1rem; border-radius: 0.5rem; display: flex; justify-content: space-between; gap: 1rem; align-items: center; }
.bh-empty-state { padding: 0.75rem; color: #64748b; font-size: 0.9rem; }
:deep(.bh-leader-item) { display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9; }
</style>