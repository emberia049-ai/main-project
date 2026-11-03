@extends('backend.layouts.app')

@section('content')
    @if (auth()->user()->can('smtp_settings') &&
            env('MAIL_USERNAME') == null &&
            env('MAIL_PASSWORD') == null)
        <div class="mb-3">
            <div class="alert alert-info d-flex align-items-center justify-content-between rounded-3 border-0 shadow-sm" style="background: #EFF6FF; border-left: 4px solid #3B82F6 !important;">
                <div class="d-flex align-items-center">
                    <i class="las la-envelope fs-20 text-primary mr-2"></i>
                    <span class="fs-13 text-dark font-weight-500">{{ translate('Please configure SMTP settings to enable marketplace customer & seller email notifications.') }}</span>
                </div>
                <a class="btn btn-sm btn-primary rounded-pill px-3" href="{{ route('smtp_settings.index') }}">{{ translate('Configure Now') }}</a>
            </div>
        </div>
    @endif

    @can('admin_dashboard')
        @php
            $admin__user = \App\Models\User::where('email', 'admin@bighouz.com')->first();
            $imports_count = \App\Models\ProductSellerMap::where('imported', 1)->count();
            $total_delivered_orders = \App\Models\Order::where('delivery_status', 'delivered')->count();
            $approved_sellers_count = $status_wise_sellers->where('verification_status', 1)->first()->total ?? 0;
            $pending_sellers_count = $status_wise_sellers->where('verification_status', 0)->first()->total ?? 0;
        @endphp

        <!-- 1. EXECUTIVE KPI STRIP (4 HERO CARDS) -->
        <div class="row gutters-16 mb-4">
            <!-- Card 1: Gross Platform GMV -->
            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="bh-kpi-card bh-kpi-card--berry">
                    <div>
                        <div class="bh-kpi-header">
                            <div>
                                <div class="bh-kpi-label">{{ translate('Platform GMV') }}</div>
                                <h2 class="bh-kpi-val">{{ single_price($total_sale) }}</h2>
                            </div>
                            <div class="bh-kpi-icon-box bh-kpi-icon-box--berry">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="12" y1="1" x2="12" y2="23"></line>
                                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="bh-kpi-submetrics d-flex align-items-center justify-content-between">
                        <span>{{ translate('This Month') }}: <strong class="text-dark">{{ single_price($sale_this_month) }}</strong></span>
                        <span class="badge badge-soft-primary">{{ translate('Live') }}</span>
                    </div>
                </div>
            </div>

            <!-- Card 2: Admin Escrow Wallet -->
            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="bh-kpi-card bh-kpi-card--navy">
                    <div>
                        <div class="bh-kpi-header">
                            <div>
                                <div class="bh-kpi-label">{{ translate('Wallet Balance') }}</div>
                                <h2 class="bh-kpi-val">{{ $admin__user ? single_price($admin__user->balance) : '-' }}</h2>
                            </div>
                            <div class="bh-kpi-icon-box bh-kpi-icon-box--navy">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <path d="M7 15h0M2 9.5h20"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="bh-kpi-submetrics d-flex align-items-center justify-content-between">
                        <span>{{ translate('Customer Deposits') }}: <strong class="text-dark">{{ $total_customers }}</strong></span>
                        <a href="{{ route('wallet-history.index') }}" class="fs-12 fw-600 text-primary">{{ translate('Ledger') }} &rarr;</a>
                    </div>
                </div>
            </div>

            <!-- Card 3: Order Telemetry Hub -->
            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="bh-kpi-card bh-kpi-card--info">
                    <div>
                        <div class="bh-kpi-header">
                            <div>
                                <div class="bh-kpi-label">{{ translate('Total Orders') }}</div>
                                <h2 class="bh-kpi-val">{{ $total_order }}</h2>
                            </div>
                            <div class="bh-kpi-icon-box bh-kpi-icon-box--info">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="bh-kpi-submetrics d-flex align-items-center justify-content-between">
                        <span>{{ translate('Pending Action') }}:</span>
                        @if($total_pending_order > 0)
                            <a href="{{ route('all_orders.index') }}?delivery_status=pending" class="badge badge-danger font-weight-bold px-2 py-1">
                                {{ $total_pending_order }} {{ translate('Pending') }}
                            </a>
                        @else
                            <span class="badge badge-soft-success font-weight-bold">{{ translate('All Clear') }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Card 4: Catalog & Marketplace Scale -->
            <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
                <div class="bh-kpi-card bh-kpi-card--success">
                    <div>
                        <div class="bh-kpi-header">
                            <div>
                                <div class="bh-kpi-label">{{ translate('Marketplace Catalog') }}</div>
                                <h2 class="bh-kpi-val">{{ $total_products }} <span class="fs-14 font-weight-500 text-muted">SKUs</span></h2>
                            </div>
                            <div class="bh-kpi-icon-box bh-kpi-icon-box--success">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="bh-kpi-submetrics d-flex align-items-center justify-content-between">
                        <span>{{ translate('Categories') }}: <strong class="text-dark">{{ $total_categories }}</strong></span>
                        <span>{{ translate('Brands') }}: <strong class="text-dark">{{ $total_brands }}</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. ANALYTICS & FULFILLMENT PIPELINE (TWO COLUMNS) -->
        <div class="row gutters-16 mb-4">
            <!-- Left Column: Revenue Telemetry + Fulfillment Funnel (7 cols) -->
            <div class="col-lg-7 mb-4 mb-lg-0">
                <!-- Revenue Telemetry Chart -->
                <div class="bh-panel mb-4">
                    <div class="bh-panel-header">
                        <div>
                            <h3 class="bh-panel-title">{{ translate('Revenue Telemetry') }}</h3>
                            <p class="bh-panel-subtitle">{{ translate('Platform sales trend across current calendar year') }}</p>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="badge badge-soft-info mr-2">{{ translate('Yearly Series') }}</span>
                            <span class="fs-13 fw-700 text-dark">{{ single_price($sale_this_month) }} <span class="fs-11 fw-500 text-muted">{{ translate('this mo.') }}</span></span>
                        </div>
                    </div>
                    <div class="bh-panel-body">
                        <div style="position: relative; height: 230px; width: 100%;">
                            <canvas id="graph-3"></canvas>
                        </div>
                        
                        <div class="row pt-3 mt-3 border-top gutters-10">
                            <div class="col-sm-6 mb-2 mb-sm-0">
                                <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light">
                                    <span class="fs-12 text-slate-500 d-flex align-items-center">
                                        <span class="badge badge-sm badge-dot badge-circle mr-2" style="background: #b81768;"></span>
                                        {{ translate('In-house Sales') }}
                                    </span>
                                    <span class="fs-13 fw-700 text-dark">{{ single_price($admin_sale_this_month->total_sale ?? 0) }}</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light">
                                    <span class="fs-12 text-slate-500 d-flex align-items-center">
                                        <span class="badge badge-sm badge-dot badge-circle mr-2" style="background: #0284C7;"></span>
                                        {{ translate('Sellers Sales') }}
                                    </span>
                                    <span class="fs-13 fw-700 text-dark">{{ single_price($seller_sale_this_month->total_sale ?? 0) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Fulfillment Funnel -->
                <div class="bh-panel mb-0">
                    <div class="bh-panel-header">
                        <div>
                            <h3 class="bh-panel-title">{{ translate('Order Fulfillment Pipeline') }}</h3>
                            <p class="bh-panel-subtitle">{{ translate('Live distribution of customer orders across fulfilment stages') }}</p>
                        </div>
                        <a href="{{ route('all_orders.index') }}" class="fs-12 fw-600 text-primary">{{ translate('All Orders') }} &rarr;</a>
                    </div>
                    <div class="bh-panel-body">
                        <div class="bh-funnel-grid">
                            <a href="{{ route('all_orders.index') }}" class="bh-funnel-step">
                                <div class="bh-funnel-step__count">{{ $total_placed_order }}</div>
                                <div class="bh-funnel-step__label">{{ translate('Placed') }}</div>
                            </a>
                            <a href="{{ route('all_orders.index') }}?delivery_status=confirmed" class="bh-funnel-step">
                                <div class="bh-funnel-step__count">{{ $total_confirmed_order }}</div>
                                <div class="bh-funnel-step__label">{{ translate('Confirmed') }}</div>
                            </a>
                            <a href="{{ route('all_orders.index') }}?delivery_status=pending" class="bh-funnel-step @if($total_pending_order > 0) bh-funnel-step--highlight @endif">
                                <div class="bh-funnel-step__count">{{ $total_pending_order }}</div>
                                <div class="bh-funnel-step__label">{{ translate('Pending') }}</div>
                            </a>
                            <a href="{{ route('all_orders.index') }}?delivery_status=on_the_way" class="bh-funnel-step">
                                <div class="bh-funnel-step__count">{{ $total_shipped_order }}</div>
                                <div class="bh-funnel-step__label">{{ translate('Shipped') }}</div>
                            </a>
                            <a href="{{ route('all_orders.index') }}?delivery_status=delivered" class="bh-funnel-step">
                                <div class="bh-funnel-step__count">{{ $total_delivered_orders }}</div>
                                <div class="bh-funnel-step__label">{{ translate('Delivered') }}</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Merchant Ecosystem + In-House Store (5 cols) -->
            <div class="col-lg-5">
                <!-- Merchant Portfolio Box -->
                <div class="bh-panel mb-4">
                    <div class="bh-panel-header">
                        <div>
                            <h3 class="bh-panel-title">{{ translate('Merchant Ecosystem') }}</h3>
                            <p class="bh-panel-subtitle">{{ translate('Seller partners & onboarding verification') }}</p>
                        </div>
                        <span class="badge badge-soft-dark fw-700">{{ $total_sellers }} {{ translate('Stores') }}</span>
                    </div>
                    <div class="bh-panel-body">
                        <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded bg-light">
                            <div>
                                <div class="fs-12 text-slate-500 font-weight-600">{{ translate('Approved Vendors') }}</div>
                                <div class="fs-22 fw-800 text-dark">{{ $approved_sellers_count }}</div>
                            </div>
                            <div class="text-right">
                                <div class="fs-12 text-slate-500 font-weight-600">{{ translate('Pending Review') }}</div>
                                <div class="fs-22 fw-800 text-warning">{{ $pending_sellers_count }}</div>
                            </div>
                        </div>

                        @if($pending_sellers_count > 0)
                            <div class="alert alert-warning d-flex align-items-center justify-content-between p-2 mb-3 border-0 rounded" style="background: #FFFBEB;">
                                <div class="d-flex align-items-center">
                                    <i class="las la-exclamation-triangle fs-18 text-warning mr-2"></i>
                                    <span class="fs-12 fw-600 text-dark">{{ $pending_sellers_count }} {{ translate('merchant awaiting verification') }}</span>
                                </div>
                                <a href="{{ route('sellers.index') }}" class="btn btn-xs btn-warning rounded-pill px-2 font-weight-bold">{{ translate('Review') }}</a>
                            </div>
                        @endif

                        <div class="d-flex align-items-center justify-content-between">
                            <span class="fs-12 text-muted">{{ translate('Partner Directory') }}</span>
                            <div class="d-flex gap-1">
                                <a href="{{ route('sellers.index') }}" class="btn btn-xs btn-outline-secondary rounded-pill px-2">{{ translate('All Sellers') }}</a>
                                <a href="{{ route('sellers.index') }}" class="btn btn-xs btn-soft-primary rounded-pill px-2">{{ translate('Store Partners') }}</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- In-House Store Pulse -->
                <div class="bh-panel mb-0">
                    <div class="bh-panel-header">
                        <div>
                            <h3 class="bh-panel-title">{{ translate('In-House Retail Pulse') }}</h3>
                            <p class="bh-panel-subtitle">{{ translate('Direct flagship fulfillment telemetry') }}</p>
                        </div>
                        <a href="{{ route('inhouse_orders.index') }}" class="fs-12 fw-600 text-primary">{{ translate('In-house Orders') }} &rarr;</a>
                    </div>
                    <div class="bh-panel-body">
                        <div class="row gutters-10 mb-3">
                            <div class="col-6 mb-2">
                                <div class="p-2 rounded bg-light border text-center">
                                    <div class="fs-18 fw-800 text-dark">{{ single_price($total_inhouse_sale) }}</div>
                                    <div class="fs-11 text-muted fw-600">{{ translate('Total In-house Sales') }}</div>
                                </div>
                            </div>
                            <div class="col-6 mb-2">
                                <div class="p-2 rounded bg-light border text-center">
                                    <div class="fs-18 fw-800 text-dark">{{ $total_inhouse_products }}</div>
                                    <div class="fs-11 text-muted fw-600">{{ translate('In-house Products') }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded bg-light border text-center">
                                    <div class="fs-18 fw-800 text-warning">{{ number_format($inhouse_product_rating, 2) }} ★</div>
                                    <div class="fs-11 text-muted fw-600">{{ translate('Average Rating') }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded bg-light border text-center">
                                    <div class="fs-18 fw-800 text-dark">{{ $total_inhouse_order }}</div>
                                    <div class="fs-11 text-muted fw-600">{{ translate('In-house Orders') }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Donut payment breakdown -->
                        <div class="d-flex flex-column align-items-center">
                            <canvas id="graph-2" width="160" height="160"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. TOP PERFORMERS WITH HALLMARK EMPTY STATES -->
        <div class="row gutters-16 mb-4">
            <!-- In-house Top Category -->
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="bh-panel mb-0" style="min-height: 420px;">
                    <div class="bh-panel-header">
                        <div>
                            <h3 class="bh-panel-title">{{ translate('In-house Top Categories') }}</h3>
                            <p class="bh-panel-subtitle">{{ translate('Ranked by sales telemetry') }}</p>
                        </div>
                        <ul class="nav nav-pills" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active py-1 px-2 fs-11 fw-600 inhouse_top_categories" id="cat-all-tab" href="#cat-all" data-toggle="tab" data-target="all" role="tab">{{ translate('All') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 fs-11 fw-600 inhouse_top_categories" id="cat-today-tab" href="#cat-today" data-toggle="tab" data-target="DAY" role="tab">{{ translate('Today') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 fs-11 fw-600 inhouse_top_categories" id="cat-week-tab" href="#cat-week" data-toggle="tab" data-target="WEEK" role="tab">{{ translate('Week') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 fs-11 fw-600 inhouse_top_categories" id="cat-month-tab" href="#cat-month" data-toggle="tab" data-target="MONTH" role="tab">{{ translate('Month') }}</a>
                            </li>
                        </ul>
                    </div>
                    <div class="bh-panel-body c-scrollbar-light" style="max-height: 340px; overflow-y: auto;" id="inhouse-top-categories">
                        <!-- AJAX populated -->
                    </div>
                </div>
            </div>

            <!-- In-house Top Brands -->
            <div class="col-lg-6">
                <div class="bh-panel mb-0" style="min-height: 420px;">
                    <div class="bh-panel-header">
                        <div>
                            <h3 class="bh-panel-title">{{ translate('In-house Top Brands') }}</h3>
                            <p class="bh-panel-subtitle">{{ translate('Ranked by sales telemetry') }}</p>
                        </div>
                        <ul class="nav nav-pills" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active py-1 px-2 fs-11 fw-600 inhouse_top_brands" id="brand-all-tab" href="#brand-all" data-toggle="tab" data-target="all" role="tab">{{ translate('All') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 fs-11 fw-600 inhouse_top_brands" id="brand-today-tab" href="#brand-today" data-toggle="tab" data-target="DAY" role="tab">{{ translate('Today') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 fs-11 fw-600 inhouse_top_brands" id="brand-week-tab" href="#brand-week" data-toggle="tab" data-target="WEEK" role="tab">{{ translate('Week') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 fs-11 fw-600 inhouse_top_brands" id="brand-month-tab" href="#brand-month" data-toggle="tab" data-target="MONTH" role="tab">{{ translate('Month') }}</a>
                            </li>
                        </ul>
                    </div>
                    <div class="bh-panel-body c-scrollbar-light" style="max-height: 340px; overflow-y: auto;" id="inhouse-top-brands">
                        <!-- AJAX populated -->
                    </div>
                </div>
            </div>
        </div>

        @if (get_setting('vendor_system_activation') == 1)
            <!-- 4. TOP SELLERS & MERCHANDISE (FULL WIDTH) -->
            <div class="row gutters-16 mb-4">
                <div class="col-12">
                    <div class="bh-panel mb-0" style="min-height: 380px;">
                        <div class="bh-panel-header">
                            <div>
                                <h3 class="bh-panel-title">{{ translate('Top Marketplace Sellers & Products') }}</h3>
                                <p class="bh-panel-subtitle">{{ translate('Multi-vendor sales ranking and top performing SKUs') }}</p>
                            </div>
                            <ul class="nav nav-pills" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active py-1 px-2 fs-11 fw-600 top_sellers_products_tab" id="seller-all-tab" href="#seller-all" data-toggle="tab" data-target="all" role="tab">{{ translate('All') }}</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-2 fs-11 fw-600 top_sellers_products_tab" id="seller-today-tab" href="#seller-today" data-toggle="tab" data-target="DAY" role="tab">{{ translate('Today') }}</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-2 fs-11 fw-600 top_sellers_products_tab" id="seller-week-tab" href="#seller-week" data-toggle="tab" data-target="WEEK" role="tab">{{ translate('Week') }}</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-2 fs-11 fw-600 top_sellers_products_tab" id="seller-month-tab" href="#seller-month" data-toggle="tab" data-target="MONTH" role="tab">{{ translate('Month') }}</a>
                                </li>
                            </ul>
                        </div>
                        <div class="bh-panel-body" id="top-sellers-products-section">
                            <!-- AJAX populated -->
                        </div>
                    </div>
                </div>
            </div>
        @endif

    @endcan
@endsection

@section('script')
    <!-- dashboard script -->
    @include('backend.dashboard.dashboard_js')

    <script type="text/javascript">
        // Yearly Sales Telemetry Area Chart
        AIZ.plugins.chart('#graph-3', {
            type: 'line',
            data: {
                labels: [
                    @foreach ($sales_stat as $month => $row)
                        "{{ $month }}",
                    @endforeach
                ],
                datasets: [{
                    fill: true,
                    backgroundColor: 'rgba(184, 23, 104, 0.08)',
                    borderColor: '#b81768',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: '#b81768',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    label: "{{ translate('Yearly Sales') }}",
                    data: [
                        @foreach ($sales_stat as $row)
                            {{ $row[0]->total }},
                        @endforeach
                    ],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    display: false
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 11,
                                family: "'Public Sans', sans-serif"
                            },
                            color: '#94A3B8'
                        }
                    },
                    y: {
                        grid: {
                            color: '#F1F5F9',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 11,
                                family: "'Public Sans', sans-serif"
                            },
                            color: '#94A3B8'
                        }
                    }
                }
            }
        });

        // In-House Payment Breakdown Donut Chart
        AIZ.plugins.chart('#graph-2', {
            type: 'doughnut',
            data: {
                labels: [
                    @foreach ($payment_type_wise_inhouse_sale as $row)
                        "{{ ucwords(str_replace('_', ' ', $row->payment_type)) }}",
                    @endforeach
                ],
                datasets: [{
                    label: 'Total Sales',
                    data: [
                        @foreach ($payment_type_wise_inhouse_sale as $row)
                            {{ $row->total_amount }},
                        @endforeach
                    ],
                    backgroundColor: [
                        '#b81768',
                        '#081B33',
                        '#0284C7',
                        '#059669',
                        '#D97706'
                    ],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        align: 'center',
                        labels: {
                            usePointStyle: true,
                            font: {
                                size: 11,
                                family: "'Public Sans', sans-serif"
                            },
                            boxWidth: 8
                        },
                    },
                }
            }
        });

        function top_category_products(category_id, e) {
            $(".top_category_products").removeClass("active");
            e.classList.add("active");
            $(".top_category_product_table").removeClass("show");
            $("#top_category_product_table_" + category_id).addClass("show");
        }

        function top_sellers_products(seller_id, e) {
            $(".top_sellers_products").removeClass("active");
            e.classList.add("active");
            $(".top_sellers_product_table").removeClass("show");
            $("#top_sellers_product_table_" + seller_id).addClass("show");
        }

        function top_brands_products(brand_id, e) {
            $(".top_brands_products").removeClass("active");
            e.classList.add("active");
            $(".top_brands_product_table").removeClass("show");
            $("#top_brands_product_table_" + brand_id).addClass("show");
        }

        // Global shortcut '/' to focus menu search
        window.addEventListener('keydown', function(e) {
            if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                var search = document.getElementById('menu-search');
                if (search) {
                    e.preventDefault();
                    search.focus();
                }
            }
        });
    </script>
@endsection
