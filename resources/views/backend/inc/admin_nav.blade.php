<div class="aiz-topbar px-15px px-lg-25px d-flex align-items-stretch justify-content-between">
    <div class="d-flex align-items-center">
        <!-- Mobile toggler -->
        <div class="aiz-topbar-nav-toggler d-flex align-items-center justify-content-start ml-0 mr-3" data-toggle="aiz-mobile-nav">
            <button class="btn btn-topbar has-transition btn-icon p-0 d-flex align-items-center border-0 bg-transparent" type="button" aria-label="Toggle navigation">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Quick Access Buttons -->
        <div class="d-flex align-items-center gap-2">
            <!-- Browse Website -->
            <a class="bh-topbar-pill mr-2" href="{{ route('home') }}" target="_blank" data-toggle="tooltip" data-placement="bottom" title="{{ translate('Open live marketplace storefront') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="2" y1="12" x2="22" y2="12"></line>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                </svg>
                <span class="d-none d-md-inline">{{ translate('Storefront') }}</span>
                <svg class="d-none d-md-inline" xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                    <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
            </a>

            @if (addon_is_activated('pos_system') && auth()->user()->can('pos_manager'))
            <!-- POS -->
            <a class="bh-topbar-pill mr-2" href="{{ route('poin-of-sales.index') }}" target="_blank" data-toggle="tooltip" data-placement="bottom" title="{{ translate('Point of Sale Terminal') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <line x1="6" y1="8" x2="6" y2="8"></line>
                    <line x1="10" y1="8" x2="10" y2="8"></line>
                    <line x1="14" y1="8" x2="14" y2="8"></line>
                    <line x1="18" y1="8" x2="18" y2="8"></line>
                    <line x1="6" y1="12" x2="18" y2="12"></line>
                    <line x1="6" y1="16" x2="18" y2="16"></line>
                </svg>
                <span class="d-none d-md-inline">{{ translate('POS') }}</span>
            </a>
            @endif

            <!-- Clear Cache -->
            <a class="bh-topbar-pill mr-2" href="{{ route('cache.clear') }}" data-toggle="tooltip" data-placement="bottom" title="{{ translate('Purge application cache & views') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <polyline points="1 20 1 14 7 14"></polyline>
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                </svg>
                <span class="d-none d-lg-inline">{{ translate('Clear Cache') }}</span>
            </a>
        </div>
    </div>

    <!-- Center Navigation Tabs -->
    <div class="d-flex justify-content-between align-items-stretch flex-grow-1">
        <div class="d-flex align-items-center align-items-stretch ml-lg-3">
            <div class="aiz-topbar-item d-none d-xl-flex align-items-stretch">
                <a class="aiz-topbar-menu {{ areActiveRoutes(['admin.dashboard']) }}" href="{{ route('admin.dashboard') }}">
                    {{ translate('Dashboard') }}
                </a>
                @can('view_all_orders')
                    @php
                        $pending_orders_count = \App\Models\Order::where('delivery_status', 'pending')->count();
                    @endphp
                    <a class="aiz-topbar-menu {{ areActiveRoutes(['all_orders.index']) }}" href="{{ route('all_orders.index') }}">
                        {{ translate('Orders') }}
                        @if ($pending_orders_count > 0)
                            <span class="badge badge-sm badge-circle badge-danger ml-2" style="font-size: 10px; width: 18px; height: 18px; line-height: 18px; padding: 0;">{{ $pending_orders_count }}</span>
                        @endif
                    </a>
                @endcan
                @can('earning_report')
                    <a class="aiz-topbar-menu {{ areActiveRoutes(['earning_payout_report.index']) }}" href="{{ route('earning_payout_report.index') }}">
                        {{ translate('Earnings') }}
                    </a>
                @endcan
                @can('edit_website_page')
                    <a class="aiz-topbar-menu {{ (url()->current() == url('/admin/website/custom-pages/edit/home')) ? 'active' : '' }}"
                        href="{{ route('custom-pages.edit', ['id'=>'home', 'lang'=>env('DEFAULT_LANGUAGE'), 'page'=>'home']) }}">
                        {{ translate('Homepage Settings') }}
                    </a>
                @endcan
            </div>
        </div>

        <!-- Right Quick Actions & Profile -->
        <div class="d-flex align-items-center">
            <!-- Add New Action Button -->
            <div class="aiz-topbar-item mr-3">
                <div class="dropdown">
                    <button class="bh-btn-add-new dropdown-toggle no-arrow" data-toggle="dropdown" type="button" aria-haspopup="true" aria-expanded="false">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span class="d-none d-sm-inline">{{ translate('Add New') }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="ml-1 opacity-70">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>

                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-animated dropdown-menu-md py-2 shadow-lg border-0" style="border-radius: 10px; margin-top: 8px;">
                        <div class="dropdown-header text-uppercase fs-10 fw-700 letter-spacing-1 text-slate-400 py-1 px-3">
                            {{ translate('Quick Create') }}
                        </div>
                        @can('add_new_product')
                            <a href="{{ route('products.create') }}" class="dropdown-item py-2 d-flex align-items-center">
                                <i class="las la-box-open fs-16 mr-2 text-primary"></i>
                                <span class="fw-600">{{ translate('New Product') }}</span>
                            </a>
                        @endcan
                        @can('add_brand')
                            <a href="{{ route('categories.create') }}" class="dropdown-item py-2 d-flex align-items-center">
                                <i class="las la-sitemap fs-16 mr-2 text-success"></i>
                                <span class="fw-600">{{ translate('New Category') }}</span>
                            </a>
                        @endcan
                        @can('add_product_category')
                            <a href="{{ route('brands.index') }}" class="dropdown-item py-2 d-flex align-items-center">
                                <i class="las la-certificate fs-16 mr-2 text-warning"></i>
                                <span class="fw-600">{{ translate('New Brand') }}</span>
                            </a>
                        @endcan
                        @can('coupon_index')
                            <div class="dropdown-divider my-1"></div>
                            <a href="{{ route('coupon.create') }}" class="dropdown-item py-2 d-flex align-items-center">
                                <i class="las la-ticket-alt fs-16 mr-2 text-info"></i>
                                <span class="fw-600">{{ translate('New Promotion Coupon') }}</span>
                            </a>
                        @endcan
                    </div>
                </div>
            </div>

            <!-- Notifications Center -->
            @can('view_notifications')
                <div class="aiz-topbar-item mr-2">
                    <div class="dropdown">
                        <button class="bh-topbar-pill no-arrow p-2" data-toggle="dropdown" type="button" aria-label="{{ translate('Notifications') }}" style="border-radius: 8px; width: 38px; height: 38px; justify-content: center;">
                            <span class="position-relative d-flex align-items-center justify-content-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                                @if (auth()->user()->unreadNotifications->count() > 0)
                                    <span class="position-absolute" style="top: -6px; right: -6px; width: 8px; height: 8px; border-radius: 50%; background: #DC2626; box-shadow: 0 0 0 2px #FFFFFF;"></span>
                                @endif
                            </span>
                        </button>

                        <div class="dropdown-menu dropdown-menu-right dropdown-menu-animated dropdown-menu-xl py-0 shadow-lg border-0" style="border-radius: 12px; margin-top: 8px;">
                            <div class="notifications">
                                <div class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between bg-light" style="border-radius: 12px 12px 0 0;">
                                    <h6 class="fs-13 fw-700 text-dark mb-0">{{ translate('Notifications') }}</h6>
                                    <span class="badge badge-soft-primary badge-inline fw-600">{{ auth()->user()->unreadNotifications->count() }} {{ translate('Unread') }}</span>
                                </div>
                                <ul class="nav nav-tabs nav-justified border-bottom" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link text-dark active fs-12 fw-600 py-2" data-toggle="tab" data-type="order" href="javascript:void(0);"
                                            data-target="#orders-notifications" role="tab" id="orders-tab">{{ translate('Orders') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link text-dark fs-12 fw-600 py-2" data-toggle="tab" data-type="seller" href="javascript:void(0);"
                                            data-target="#sellers-notifications" role="tab" id="sellers-tab">{{ translate('Sellers') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link text-dark fs-12 fw-600 py-2" data-toggle="tab" data-type="seller" href="javascript:void(0);"
                                            data-target="#payouts-notifications" role="tab" id="payouts-tab">{{ translate('Payouts') }}</a>
                                    </li>
                                </ul>
                                <div class="tab-content c-scrollbar-light overflow-auto" style="height: 60vh; max-height: 360px; overflow-y: auto;">
                                    <div class="tab-pane active" id="orders-notifications" role="tabpanel">
                                        <x-unread_notification :notifications="auth()->user()->unreadNotifications()->where('type', 'App\Notifications\OrderNotification')->take(20)->get()" />
                                    </div>
                                    <div class="tab-pane" id="sellers-notifications" role="tabpanel">
                                        <x-unread_notification :notifications="auth()->user()->unreadNotifications()->where('type', 'like', '%shop%')->take(20)->get()" />
                                    </div>
                                    <div class="tab-pane" id="payouts-notifications" role="tabpanel">
                                        <x-unread_notification :notifications="auth()->user()->unreadNotifications()->where('type', 'App\Notifications\PayoutNotification')->take(20)->get()" />
                                    </div>
                                </div>
                            </div>

                            <div class="text-center border-top py-2 bg-light" style="border-radius: 0 0 12px 12px;">
                                <a href="{{ route('admin.all-notifications') }}" class="fs-12 fw-600 text-primary">
                                    {{ translate('View All Notifications') }} &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endcan

            <!-- Language Selector -->
            @php
                if (Session::has('locale')) {
                    $locale = Session::get('locale', Config::get('app.locale'));
                } else {
                    $locale = env('DEFAULT_LANGUAGE', 'en');
                }
            @endphp
            <div class="aiz-topbar-item mr-2">
                <div class="dropdown" id="lang-change">
                    <button class="bh-topbar-pill no-arrow p-2" data-toggle="dropdown" type="button" aria-label="{{ translate('Language') }}" style="border-radius: 8px; width: 38px; height: 38px; justify-content: center;">
                        <img src="{{ static_asset('assets/img/flags/' . $locale . '.png') }}" height="12" style="border-radius: 2px;" alt="{{ $locale }}">
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right dropdown-menu-animated dropdown-menu-xs py-2 shadow-lg border-0" style="border-radius: 10px; margin-top: 8px;">
                        @foreach (\App\Models\Language::where('status', 1)->get() as $key => $language)
                            <li>
                                <a href="javascript:void(0)" data-flag="{{ $language->code }}"
                                    class="dropdown-item py-2 d-flex align-items-center @if ($locale == $language->code) active font-weight-bold @endif">
                                    <img src="{{ static_asset('assets/img/flags/' . $language->code . '.png') }}" class="mr-2" height="12" style="border-radius: 2px;">
                                    <span class="language fs-12">{{ $language->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <!-- Executive User Profile Badge -->
            <div class="aiz-topbar-item ml-1">
                <div class="dropdown">
                    <a class="bh-profile-badge dropdown-toggle no-arrow text-reset" data-toggle="dropdown" href="javascript:void(0);" role="button" aria-haspopup="true" aria-expanded="false" style="cursor: pointer;">
                        <div style="width: 36px; height: 36px; min-width: 36px; max-width: 36px; border-radius: 50%; overflow: hidden; border: 1.5px solid #E2E8F0; display: flex; align-items: center; justify-content: center; background: #F8FAFC;">
                            <img src="{{ uploaded_asset(Auth::user()->avatar_original) }}" style="width: 100%; height: 100%; object-fit: cover;"
                                onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';" alt="{{ Auth::user()->name }}">
                        </div>
                        <div class="d-none d-lg-block text-left ml-2" style="line-height: 1.2;">
                            <span class="d-block fw-700 fs-13 text-dark text-truncate" style="max-width: 120px;">{{ Auth::user()->name }}</span>
                            <span class="bh-role-chip mt-1">{{ Auth::user()->user_type == 'admin' ? 'Super Admin' : ucfirst(Auth::user()->user_type) }}</span>
                        </div>
                        <svg class="d-none d-lg-block ml-1 opacity-50" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </a>

                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-animated dropdown-menu-md py-2 shadow-lg border-0" style="border-radius: 10px; margin-top: 8px;">
                        <div class="px-3 py-2 border-bottom mb-2 bg-light" style="border-radius: 10px 10px 0 0;">
                            <div class="fw-700 fs-13 text-dark">{{ Auth::user()->name }}</div>
                            <div class="fs-11 text-muted">{{ Auth::user()->email }}</div>
                        </div>
                        <a href="{{ route('profile.index') }}" class="dropdown-item py-2 d-flex align-items-center">
                            <i class="las la-user-circle fs-16 mr-2 text-primary"></i>
                            <span class="fs-13 fw-500">{{ translate('My Profile') }}</span>
                        </a>
                        @can('system_configuration')
                        <a href="{{ route('general_setting.index') }}" class="dropdown-item py-2 d-flex align-items-center">
                            <i class="las la-cog fs-16 mr-2 text-info"></i>
                            <span class="fs-13 fw-500">{{ translate('System Settings') }}</span>
                        </a>
                        @endcan
                        <div class="dropdown-divider my-1"></div>
                        <a href="{{ route('logout') }}" class="dropdown-item py-2 d-flex align-items-center text-danger">
                            <i class="las la-sign-out-alt fs-16 mr-2"></i>
                            <span class="fs-13 fw-600">{{ translate('Sign Out') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
