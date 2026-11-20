
<!-- Storefront utility bar -->
<div class="nsd-topbar bh-utility-bar d-none d-lg-block">
    <div class="bh-header-shell bh-utility-bar__inner">
        <a class="bh-utility-bar__location" href="{{ url('/shop') }}">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            <span>{{ translate('Deliver to Pakistan') }}</span>
        </a>

        <!-- Right Utilities -->
        <nav class="nsd-topbar-util bh-utility-bar__links" aria-label="{{ translate('Utility navigation') }}">
            <a href="tel:+923333120595" class="d-inline-flex align-items-center gap-1">
                <i class="fa-solid fa-phone fs-11 text-indigo"></i>
                <span>Helpline: +92 333 3120595</span>
            </a>
            <a href="{{ url('/track-order') }}" class="d-inline-flex align-items-center gap-1">
                <i class="fa-solid fa-truck-fast fs-11"></i>
                <span>Track Order</span>
            </a>
            <div class="nsd-region-pill">
                <span>PKR (Rs.)</span>
            </div>
            <a href="{{ route('shops.create') }}" class="nsd-seller-badge">
                <i class="fa-solid fa-store fs-11"></i>
                <span>Become a Seller</span>
            </a>
        </nav>
    </div>
</div>

<header class="bh-site-header">
    <div class="bh-header-shell bh-site-header__inner">

        <!-- Header Top -->
         
        <div class="bh-site-header__main">
    <!-- Logo -->
    <div class="bh-site-header__brand text-left">
        @php
            $header_logo =  get_setting('header_logo');
            $logo_url = uploaded_asset(get_setting('header_logo'));
            $my_account_url =  '/dashboard';
            if( Auth::user() ) {
                $my_account_url = Auth::user()->user_type == "staff" ? '/admin/profile/' : '/dashboard';
            }
        @endphp
        <a href="{{ url('/') }}" class="bh-site-header__logo" aria-label="{{ env('APP_NAME') }} home">
            @if ($header_logo != null)
                <img src="{{ $logo_url }}" alt="{{ env('APP_NAME') }}" class="img-fluid" width="180" height="48">
            @else
                <img src="{{ static_asset('assets/img/logo.png') }}" alt="{{ env('APP_NAME') }}"
                     class="mw-100 h-30px h-md-40px" height="40" width="50">
            @endif
        </a>
    </div>

    <!-- Search Bar -->
    <div class="bh-site-header__search">
                <form action="{{ route('search') }}" method="GET" class="bh-header-search" role="search">
                    <label class="sr-only" for="search" htmlFor="search">{{ translate('Search products') }}</label>
                    <i class="fa-solid fa-magnifying-glass bh-header-search__lead" aria-hidden="true"></i>
                    <input type="search" class="bh-header-search__input" id="search" name="keyword" placeholder="Search products, brands, models or SKUs..." autocomplete="off">
                    <button class="bh-header-search__submit" type="submit" aria-label="{{ translate('Search') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                </form>
                
                   
            </div>

    <!-- Right Section (Deliver, Profile, Cart) -->
    <div class="bh-site-header__tools">
        <div class="bh-site-header__tools-inner">
            <!-- My Account -->
            <div class="dropdown bh-header-account">
                <button class="btn dropdown-toggle p-0" type="button" id="dropdownMyAccount"
                        data-toggle="dropdown" aria-expanded="false">
                    @auth
                        <div class="d-flex align-items-center">
                            @if ($user->avatar_original != null)
                                <span class="rounded-circle overflow-hidden border nav-user-img mr-2 bh-header-avatar">
                                    <img src="{{ $user_avatar }}" class="img-fluid" alt="avatar"
                                         onerror="this.onerror=null;this.src='{{ static_asset('assets/img/avatar-place.png') }}';">
                                </span>
                            @endif
                            <div class="d-flex flex-column text-left">
                                <span class="small">Hello, {{ explode(' ', $user->name)[0] }}</span>
                                <span class="font-weight-bold">My Account</span>
                            </div>
                        </div>
                    @else
                        <div class="bh-header-tool">
                            <i class="fa-regular fa-user" aria-hidden="true"></i>
                            <span>Account</span>
                        </div>
                    @endauth
                </button>
                <div class="dropdown-menu">
                    @auth
                        <a href="{{ $my_account_url }}" class="dropdown-item">My Account</a>
                        <a href="{{ url('/my-orders') }}" class="dropdown-item">Orders</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ route('logout') }}">Log Out</a>
                    @else
                        <a href="{{ route('user.login') }}" class="dropdown-item">Login</a>
                        <a href="{{ route('user.registration') }}" class="dropdown-item">Register</a>
                    @endauth
                </div>
            </div>

            <a href="{{ route('wishlists.index') }}" class="bh-header-tool" aria-label="{{ translate('Wishlist') }}">
                <i class="fa-regular fa-heart" aria-hidden="true"></i>
                <span>Wishlist</span>
            </a>

            <!-- Cart Button -->
            @if(show_global_cart())
                    <button class="btn btn-light bg-white border-0 p-0 position-relative toggle-cart-modal bh-header-action bh-header-tool" type="button" aria-label="{{ translate('Open cart') }}">
                        <i class="fa-solid fs-18 fa-cart-shopping"></i>
                        <span class="nsd-header-action-badge g-cart-items-count">0</span>
                        <span>Cart</span>
                    </button>
                    @endif
        </div>
    </div>
</div>


      
        <!-- Header Bottom -->
        <nav class="bh-primary-nav" aria-label="{{ translate('Primary navigation') }}">
            <div class="bh-primary-nav__inner">
                <button class="bh-nav-categories category-drawer-toggle-btn" type="button" aria-label="{{ translate('Open all categories') }}">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i><span>All Categories</span>
                </button>
                <ul class="bh-primary-nav__list">
                    @php
                        $header_categories = \App\Models\Category::where('level', 0)->take(10)->get();
                    @endphp
                    @foreach($header_categories as $header_category)
                        <li><a href="{{ route('products.category', $header_category->slug) }}">{{ $header_category->getTranslation('name') }}</a></li>
                    @endforeach
                    <li class="bh-primary-nav__utility"><a href="{{ route('brands.all') }}">Brands</a></li>
                    <li class="bh-primary-nav__deal"><a href="{{ route('flash-deals') }}">Deals</a></li>
                </ul>
            </div>
        </nav>
    </div>
</header>

    <div class="row align-items-center py-2 px-3 header-top d-lg-none bh-mobile-header">
        <div class="col-4 d-flex align-items-center text-left">
            
            <button class="bh-icon-button menu-icon me-2 category-drawer-toggle-btn" type="button" aria-label="{{ translate('Open all categories') }}"><i class="fa-solid fa-bars fs-20" aria-hidden="true"></i></button>
            <a href="{{ url('/') }}" class="bh-mobile-header__logo" aria-label="{{ env('APP_NAME') }} home">
                <img src="{{ $logo_url }}" alt="{{ env('APP_NAME') }}" class="img-fluid" width="180" height="48">
            </a>
            
        </div>
        <div class="col-8 d-flex justify-content-end align-items-center">


            <a href="{{ $my_account_url }}" class="bh-icon-button me-3" aria-label="{{ translate('My account') }}"><i class="fa-solid fa-user fs-20" aria-hidden="true"></i></a>
          

                @if(show_global_cart())
                    
                    <button class="btn btn-light bg-white p-0 border-0 toggle-cart-modal bh-icon-button" type="button" aria-label="{{ translate('Open cart') }}">
                        <i class="fa-solid fa-cart-shopping fs-20"></i>
                        <span class="nsd-header-action-badge g-cart-items-count">0</span>
                        
                    </button>

                @endif
            
        </div>
        <div class="col-12 mt-2">
            <form action="{{ route('search') }}" method="GET" role="search" class="bh-mobile-search">
                <label class="sr-only" for="mobile-search" htmlFor="mobile-search">{{ translate('Search products') }}</label>
                <input type="search" id="mobile-search" name="keyword" class="form-control fs-18 border-none search" placeholder="Search products...">
                <button type="submit" class="bh-icon-button" aria-label="{{ translate('Search') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
            </form>
        </div>
    </div>

    
    <div class="modal fade" id="searchpopup">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-zoom product-modal" id="modal-size" role="document">
            <div class="modal-content position-relative p-3">
                <!-- <div class="c-preloader text-center p-3">
                    <i class="las la-spinner la-spin la-3x"></i>
                </div> -->
                <!-- <h5>Search Results</h5> -->
                <button type="button" class="close absolute-top-right btn-icon close z-1 btn-circle bg-gray mr-2 mt-2 d-flex justify-content-center align-items-center" data-dismiss="modal" aria-label="Close" style="background: #ededf2; width: calc(2rem + 2px); height: calc(2rem + 2px);">
                    <span aria-hidden="true" class="fs-24 fw-700" style="margin-left: 2px;">&times;</span>
                </button>
                <div id="searchpopup-modal-body">
                    <div class="search-preloader absolute-top-center">
                        <div class="dot-loader">
                            <div></div>
                            <div></div>
                            <div></div>
                        </div>
                    </div>
                    <div class="search-nothing d-none p-3 text-center fs-16">
                    </div>
                    <div id="search-content" class="text-left">
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="flex-grow-1 front-header-search d-flex align-items-center bg-white ">

        <div class="flex-grow-1 px-3 px-lg-0">

            <form action="{{ route('search') }}" method="GET" class="stop-propagation">

                <div class="d-flex position-relative align-items-center">

                    <div class="d-lg-none" data-toggle="class-toggle"

                        data-target=".front-header-search">

                        <button class="btn px-2" type="button">
                            <i class="la la-2x la-long-arrow-left"></i>
                        </button>
                    </div>

                    <!--<div class="search-input-box">-->

                    <!--    <input type="text"-->

                    <!--        class="border border-soft-light form-control fs-14 hov-animate-outline"-->

                    <!--        id="search" name="keyword"-->

                    <!--        @isset($query)-->

                    <!--        value="{{ $query }}"-->

                    <!--        @endisset-->

                    <!--        placeholder="{{ translate('I am shopping for...') }}" autocomplete="off">-->



                    <!--    <svg id="Group_723" data-name="Group 723" xmlns="http://www.w3.org/2000/svg"-->

                    <!--        width="20.001" height="20" viewBox="0 0 20.001 20">-->

                    <!--        <path id="Path_3090" data-name="Path 3090"-->

                    <!--            d="M9.847,17.839a7.993,7.993,0,1,1,7.993-7.993A8,8,0,0,1,9.847,17.839Zm0-14.387a6.394,6.394,0,1,0,6.394,6.394A6.4,6.4,0,0,0,9.847,3.453Z"-->

                    <!--            transform="translate(-1.854 -1.854)" fill="#b5b5bf" />-->

                    <!--        <path id="Path_3091" data-name="Path 3091"-->

                    <!--            d="M24.4,25.2a.8.8,0,0,1-.565-.234l-6.15-6.15a.8.8,0,0,1,1.13-1.13l6.15,6.15A.8.8,0,0,1,24.4,25.2Z"-->

                    <!--            transform="translate(-5.2 -5.2)" fill="#b5b5bf" />-->

                    <!--    </svg>-->

                    <!--</div>-->

                </div>

            </form>

            <div class="typed-search-box stop-propagation document-click-d-none d-none bg-white rounded shadow-lg position-absolute left-0 top-100 w-100"

                style="min-height: 200px;z-index: 999;">
                
                <!--<div class="container">-->
                    
                    <!-- <div class="search-preloader absolute-top-center">

                        <div class="dot-loader">

                            <div></div>

                            <div></div>

                            <div></div>

                        </div>

                    </div>

                    <div class="search-nothing d-none p-3 text-center fs-16">



                    </div>

                    <div id="search-content" class="text-left">



                    </div> -->
                    
                <!--</div>-->

                

            </div>

        </div>

    </div>
<!-- Offcanvas Sidebar -->

 
    <div class="modal fade slide-in-right" id="cartOffcanvas">
        <div class="modal-dialog modal-lg modal-dialog-right modal-dialog-zoom product-modal" id="modal-size" role="document">
            <div class="modal-content position-relative">
      
                <div class="d-flex justify-content-end align-items-center d-none mt-3 mx-3">
                    <button type="button" class="btn-close d-flex justify-content-end" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
        
                <div class="modal-body" style="overflow: hidden;">
                    <div class="row h-100 justify-content-end">
                        <!-- Left Section: You May Also Like -->
                        <div class="col-md-6 border-right cart-offers-section h-100 pe-0">
                        
                            
                            <h4>You May Also Like</h4>
                            <div class="sidecart_suggested-products custom_scrollbar" style="height: 95%;">
                                
                            </div>
                        
                        </div>

                    <!-- Right Section: Shopping Cart -->
                        <div class="col-md-6 col-12 d-flex flex-column minicart-main-left-section justify-content-between h-100">
                            <div class="d-flex justify-content-between">
                                <div class="d-flex">
                                    <button  class="g-clear-cart bg-primary py-0 border-0 text-white border-0 rounded-2 me-2 fs-13 h-25px" style="transform: translateX(-7px);">Clear</button>
                                    <h5>Shopping Cart</h5>
                                </div>
                               
                                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="flex-grow-1  custom_scrollbar ">
                                
                                <!-- <div class="alert mt-4 alert-success d-flex align-items-center" role="alert">
                                    <i class="bi bi-fire me-2"></i>
                                    <div>
                                    Your cart will expire in <strong>0:00</strong> minutes!<br>
                                    Please checkout now before your items sell out!
                                    </div>
                                </div>
                                <p>Buy <strong>$150.00</strong> more to get <strong>Freeship</strong></p>
                                <div class="progress mb-3">
                                    <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                </div> -->

                                <div class="sidecart-items">

                                </div>
                            </div>
                            
                            <!-- Fixed Bottom Section -->
                            <div class="pt-3 px-3 bg-white d-flex  flex-column justify-content-end" >
                                
                                    
                                <div class="d-flex justify-content-between">
                                    <h6>Subtotal</h6>
                                    <h6 class="sidecart-subtotal">$0.00</h6>
                            </div>
                                <!-- Coupon System -->
                                @if (get_setting('coupon_system') == 1)
                                {{-- @if (123 > 2 )
                                    <div class="mt-3">
                                        <form class="" id="remove-coupon-form" enctype="multipart/form-data">
                                            @csrf
                                            <div class="input-group">
                                                <div class="form-control">{{ 'dsdsds' }}</div>
                                                <div class="input-group-append">
                                                    <button type="button" id="coupon-remove"
                                                        class="btn btn-primary">{{ translate('Change Coupon') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @else
                                    <div class="mt-3">
                                        <form class="" id="apply-coupon-form" enctype="multipart/form-data">
                                            @csrf
                                            <input type="hidden" name="owner_id" value="{{ $carts[0]['owner_id'] }}">
                                            <div class="input-group">
                                                <input type="text" class="form-control rounded-0" name="code"
                                                    onkeydown="return event.key != 'Enter';"
                                                    placeholder="{{ translate('Have coupon code? Apply here') }}" required>
                                                <div class="input-group-append">
                                                    <button type="button" id="coupon-apply"
                                                        class="btn btn-primary rounded-0">{{ translate('Apply') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @endif --}}
                                @endif
                                {{-- <div class="d-flex justify-content-between g_discount_wrapper">
                                    <p>Discount</p>
                                    <p class="sidecart-total-discount"></p>
                                </div> --}}
                                <div class="d-flex justify-content-between g_total">
                                    <h5>Total</h5>
                                    <h5 class="sidecart-total"></h5>
                                </div>
                            
                            
                                <div class="mt-3 d-flex direction-column gap-3">
                                    <a href="{{ url('/shop') }}" class="btn btn-outline-primary w-100 ">View More</button>
                                    <a href="{{ url('/checkout') }}" class="btn btn-primary w-100">Check Out</a>
                                </div>
                                
                            </div>
                        </div>
                        
                    </div>
                </div>


            </div>
        </div>
    </div>


 

<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 99999">
    <div id="errorToast" class="toast bg-white " role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-primary text-white">
            <strong class="me-auto">Information</strong>

            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body bg-soft-primary ">
            <!-- Error message will be injected here -->
        </div>
    </div>
</div>
    <!-- Top Bar Banner -->

    @php

        $topbar_banner = get_setting('topbar_banner');

        $topbar_banner_medium = get_setting('topbar_banner_medium');

        $topbar_banner_small = get_setting('topbar_banner_small');

        $topbar_banner_asset = uploaded_asset($topbar_banner);

        

        $total = 0;

        $carts = get_user_cart();
    
        if(count($carts) > 0) {
    
            foreach ($carts as $key => $cartItem) {
    
                $product = get_single_product($cartItem['product_id']);
    
                $total = $total + cart_product_price($cartItem, $product, false) * $cartItem['quantity'];
    
            }
    
        }

    @endphp

    

<style>

/* CSS from the previous instructions */


</style>

    @if ($topbar_banner != null)

        <div class="position-relative top-banner removable-session z-1035 d-none" data-key="top-banner"

            data-value="removed">

            <a href="{{ get_setting('topbar_banner_link') }}" class="d-block text-reset">

                <img src="{{ $topbar_banner_asset }}" class="d-none d-xl-block img-fit" alt="{{ translate('topbar_banner') }}" width="1200" height="80">

                <!-- For Large device -->

                <img src="{{ $topbar_banner_medium != null ? uploaded_asset($topbar_banner_medium) : $topbar_banner_asset }}"

                    class="d-none d-md-block d-xl-none img-fit" alt="{{ translate('topbar_banner') }}"> <!-- For Medium device -->

                <img src="{{ $topbar_banner_small != null ? uploaded_asset($topbar_banner_small) : $topbar_banner_asset }}"

                    class="d-md-none img-fit" alt="{{ translate('topbar_banner') }}"> <!-- For Small device -->

            </a>

            <button class="btn text-white h-100 absolute-top-right set-session" data-key="top-banner"

                data-value="removed" data-toggle="remove-parent" data-parent=".top-banner">

                <i class="la la-close la-2x"></i>

            </button>

        </div>

    @endif

    

<div id="bh-import-price" class="modal fade" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bh-import-price-title" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="bh-import-price-title">{{ translate('Set merchandise prices') }}</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ translate('Close') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">{{ translate('Upstream is the price of the listing you are importing. Store is your merchandise price. Amounts are saved in paisa.') }}</p>
                <div class="form-group">
                    <label for="bh-import-upstream" htmlFor="bh-import-upstream">{{ translate('Upstream merchandise price') }}</label>
                    <input id="bh-import-upstream" class="form-control" inputmode="decimal" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="bh-import-store" htmlFor="bh-import-store">{{ translate('Store merchandise price') }}</label>
                    <input id="bh-import-store" class="form-control" inputmode="decimal" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="bh-import-parent-skin" htmlFor="bh-import-parent-skin">{{ translate('Upstream parent SKIN (paste)') }}</label>
                    <input id="bh-import-parent-skin" class="form-control" autocomplete="off" spellcheck="false" aria-describedby="bh-import-parent-skin-help">
                    <small id="bh-import-parent-skin-help" class="form-text text-muted">{{ translate('Optional. Paste the upstream seller SKIN token or 10-character hash for lineage.') }}</small>
                </div>
                <p id="bh-import-price-error" class="text-danger" role="alert" hidden></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ translate('Cancel') }}</button>
                <button type="button" class="btn btn-primary" id="bh-import-price-confirm">{{ translate('Import') }}</button>
            </div>
        </div>
    </div>
</div>

<script>

$(document).ready(function(){

    function showErrorToast(message) {
            $("#errorToast .toast-body").text(message); // Set the error message
            // Configure toast options
            var toastEl = new bootstrap.Toast(document.getElementById('errorToast'), {
                autohide: true, // If false, stays visible until manually closed
                delay: 5000 // 5 seconds duration
            });
            toastEl.show(); // Show the toast
        }
   
    // Add to Cart
    $(document).on('click', '.g-add-to-cart', function () {
        const productId = $(this).data('id');
        const skin_code = $(this).data('skin_code') ?? null;
        const prev_text = $(this).html();
        let quantity = 1;
        if( $('#g-detail-quantity').length != 0 ){
            quantity = $('#g-detail-quantity').val();
        }
        // alert(quantity)

        // console.warn($(this).closest('[name="quantity"]'))

        var elm = $(this);
        elm.attr("disabled", "disabled");
        $(this).html('<i class="fa fa-spinner fa-spin d-block fs-20 "></i>');
        $.ajax({
            url: '{{  url("/cart/add") }}',
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                product_id: productId,
                skin_code: skin_code,
                quantity
            },
            success: function (response) {
                updateSidecart(response.cart);
                elm.html(prev_text)
                elm.removeAttr("disabled")
                if (response.success) {
                   
                    $('#cartOffcanvas').modal("show");

                } else {
                    showErrorToast(response.message); 
                    // showToast(response.message)
                    // alert(response.message || 'Failed to add product to cart.');
                }
            },
        });
    });

    $(document).on('click', '.g-buy-now', function () {
        const productId = $(this).data('id');
        const skin_code = $(this).data('skin_code') ?? null;
        const prev_text = $(this).html();

        var elm = $(this);
        elm.attr("disabled", "disabled");
        $(this).html('<i class="fa fa-spinner fa-spin d-block fs-20 "></i>');
        $.ajax({
            url: '{{  url("/cart/add") }}',
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                product_id: productId,
                skin_code: skin_code
            },
            success: function (response) {
                if (response.success) {
                    updateSidecart(response.cart);
                    elm.html(prev_text)
                    elm.removeAttr("disabled")
                    // $('#cartOffcanvas').modal("show");
                    window.location.href = '{{ url("/checkout") }}';

                } else {
                    alert(response.message || 'Failed to add product to cart.');
                }
            },
        });
    });
    // Import to Seller
    let bhImportButton = null;
    $(document).on('click', '.g-import-to-seller', function () {
        bhImportButton = $(this);
        $('#bh-import-upstream, #bh-import-store, #bh-import-parent-skin').val('');
        $('#bh-import-price-error').attr('hidden', true).text('');
        $('#bh-import-price').modal('show');
        setTimeout(function () { $('#bh-import-upstream').trigger('focus'); }, 200);
    });
    $('#bh-import-price-confirm').on('click', function () {
        const upstream = $('#bh-import-upstream').val().trim();
        const storePrice = $('#bh-import-store').val().trim();
        const money = /^\d+(\.\d{1,2})?$/;
        if (!money.test(upstream) || !money.test(storePrice)) {
            $('#bh-import-price-error').removeAttr('hidden').text('{{ translate('Enter rupees with up to 2 decimal places.') }}');
            return;
        }
        const productId = bhImportButton.data('id');
        const pastedParentSkin = $('#bh-import-parent-skin').val().trim();
        const skin = pastedParentSkin || String(bhImportButton.data('skin_code') || '').trim();
        const prices = {};
        const skinCodes = {};
        prices[productId] = { upstream: upstream, store: storePrice };
        if (skin) skinCodes[productId] = skin;
        const elm = bhImportButton;
        const prev_text = elm.html();
        elm.attr('disabled', 'disabled');
        elm.html('<i class="fa fa-spinner fa-spin d-block fs-20 "></i>');
        $('#bh-import-price').modal('hide');

        $.ajax({
            url: '{{ url("/product/import-to-seller") }}',
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                product_ids: [productId],
                prices: prices,
                skin_codes: skinCodes,
            },
            success: function (response) {
                if (response.success) {
                    elm.parent().append(response.new_html);
                    elm.remove();

                    // Redirect to checkout page after successful import
                    window.location.href = '{{ url("/checkout") }}';
                } else {
                    alert(response.message || 'Failed to import product to seller.');
                    elm.html(prev_text);
                    elm.removeAttr("disabled");
                }
            },
            error: function () {
                alert('Something went wrong. Please try again.');
                elm.html(prev_text);
                elm.removeAttr("disabled");
            }
        });
    });


    // Quantity Change with Switcher
    $(document).on('click', '.quantity-switcher button', function () {
        const productId = $(this).data('id');
        const operation = $(this).data('operation');
        const $input = $(`.g-cart-qty[data-id="${productId}"]`);
        let currentQty = parseInt($input.val());

        if (operation === 'increment') currentQty++;
        if (operation === 'decrement' && currentQty > 0) currentQty--;

        $input.val(currentQty).trigger('change');
    });

    // Update Quantity
    $(document).on('change', '.g-cart-qty', function () {
        const productId = $(this).data('id');
        const quantity = $(this).val();
        $(".sidecart-items").addClass("disabled")
        $.ajax({
            url: '{{  url("/cart/update") }}',
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                id: productId,
                quantity: quantity,
            },
            success: function (response) {
                  
                if (response.error) {

                    // $('#cartOffcanvas').modal("hide");

                    showErrorToast(response.message); 
                }
                updateSidecart(response.cart);
                $(".sidecart-items").removeClass("disabled")
            },
        });
    });
    $(document).on('click', '.g-remove-from-cart', function () {
        const id = $(this).data('id');  // Get the product ID from the data-id attribute
        $(".sidecart-items").addClass("disabled")
        $.ajax({
            url: '{{ url("/cart/remove") }}',  // The route for removing items from the cart
            method: 'POST',  // Sending a POST request
            data: {
                id,  // The product ID to remove
                _token: $('meta[name="csrf-token"]').attr('content')  // CSRF token for security
            },
            success: function (response) {
                if (response.cart) {
                    $(".sidecart-items").removeClass("disabled")
                    updateSidecart(response.cart); 
                     // Update the sidecart with the new data
                } else {
                    // alert('Failed to remove the item.');
                }
            },
            error: function () {
                alert('An error occurred while removing the item.');
            }
        });
    });
    $(document).on('click', '.g-clear-cart', function () {
        
        $(".sidecart-items").addClass("disabled")
        $.ajax({
            url: '{{ url("/cart/clear") }}',  // The route for removing items from the cart
            method: 'GET',  // Sending a POST request
            data: {
                
                _token: $('meta[name="csrf-token"]').attr('content')  // CSRF token for security
            },
            success: function (response) {
                if (response.cart) {
                    $(".sidecart-items").removeClass("disabled")
                    updateSidecart(response.cart); 
                     // Update the sidecart with the new data
                } else {
                    // alert('Failed to remove the item.');
                }
            },
            error: function () {
                alert('An error occurred while removing the items.');
            }
        });
    });

    function updateSidecart(cart) {
        const $sidecartItems = $('.sidecart-items');
        $sidecartItems.empty();
        cart.items.forEach((item) => {
            $sidecartItems.append(`
                <div class="sidecart-item d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="grid_sidecart">
                        <div class="d-flex align-items-center">
                            <button class="bg-white h-auto border-0 text-white rounded-2 g-remove-from-cart text-primary p-0" data-id="${item.id}"><i class="fa fa-trash fs-16"></i></button>
                        </div>
                        
                        <div class="position-relative ms-2 me-4" style="width: 100%;height: auto;aspect-ratio: 1 / 1;min-width: 20px;background: #eee;border-radius: 10px;" >
                            <img src="${item.image}" alt="${item.name}" class="rounded-2 w-100 h-100 " width="64" height="64" style="object-fit: contain;">
                            <span class="cart-item-count">${item.quantity}</span>
                        </div>
                        
                        <div class=" ms-4">
                            <div class="fs-13" style="display: inline-block;
    max-width: 90px;
    word-wrap: break-word;">${item.name}</div>
                            <div class="d-flex align-items-center gap-2" style="display: inline-block;
    max-width: 90px;
    word-wrap: break-word;">
                                <div>
                                 <div class="font-weight-bold  ${ item.discount ? ` fs-13 text-secondary" style="text-decoration: line-through;` : 'fs-16' }" >${item.price}</div>
                                ${
                                 item.discount ? `<div class="fs-16 font-weight-bold">${item.discounted_price}</div>`
                                 : ``
                                }
                                 </div>
                                 
                            </div>

                           
                        </div>
                    </div>
                    <div>
                        <div class="fs-15 font-weight-bold text-end">${item.subtotal}</div>
                        <div class="quantity-switcher">
                            <button class="quantity-switcher-buttons" data-id="${item.id}" data-operation="decrement"><i class="fa fa-minus"></i></button>
                            <input type="number" class="g-cart-qty" data-id="${item.id}" value="${item.quantity}" style="max-width: 20px;border: none;text-align: center;pointer-events: none;">
                            <button class="quantity-switcher-buttons" data-id="${item.id}" data-operation="increment"><i class="fa fa-plus"></i></button>
                        </div>
                        <div class="d-flex justify-content-end mt-1">
                        ${
                        item.discount ?
                        `<span class="bg-primary px-2 py-1 fs-15 rounded-3 text-white font-weight-bold"> - ${item.discounted_percentage}%</span>`
                        : '' 
                        }
                        </div>
                    </div>

                    
                   
                </div>
            `);
        });
        $('.g-cart-items-count').text(`${cart.items.length}`);
        if(cart.items_discount){
            $('.sidecart-total-discount').text(`-${cart.items_discount}`)

        } else {
            $("g_discount_wrapper").hide()
        }
       
        $('.sidecart-subtotal').text(`${cart.subtotal}`);
        $('.sidecart-total').text(`${cart.total}`);
        getSuggestedProducts(cart.suggested_products ?? []);
    }
    function getSuggestedProducts(products) {
        if(products.length == 0){
            $('.cart-offers-section').hide()
            $(".minicart-main-left-section").removeClass("col-md-6")
            $('.slide-in-right .modal-dialog').removeClass('slide-in-cart-extended');

            return;
        }
        $('.cart-offers-section').show()
        $('.slide-in-right .modal-dialog').addClass('slide-in-cart-extended');
        $(".minicart-main-left-section").addClass("col-md-6")
        const $sidecartItems = $('.sidecart_suggested-products');
        
        $sidecartItems.empty();
        
        
        products.forEach((item) => {
            $sidecartItems.append(`
                <div class="sidecart-item d-flex justify-content-between align-items-center py-3 border-bottom">
                    <div class="grid_sidecart_suggested">
                        
                        <div class="position-relative ms-2 me-4" style="width: 100%;height: auto;aspect-ratio: 1 / 1;min-width: 15px;" >
                            <img src="${item.image}" alt="${item.name}" class="rounded-2 w-100 h-100 " width="64" height="64" style="object-fit: cover;">
                           
                        </div>
                        
                        <div class="">
                            <div class="fs-14">${item.name}</div>
                            <div class="d-flex align-items-center gap-2">
                                <div>
                                 <div class="font-weight-bold  ${ item.discount ? ` fs-14 text-secondary" style="text-decoration: line-through;` : 'fs-16' }" >${item.price}</div>
                                ${
                                 item.discount ? `<div class="fs-15 font-weight-bold">${item.discounted_price}</div>`
                                 : ``
                                }
                                 </div>
                                 
                            </div>
                                <div>
                                 ${
                                 item.discount ?
                                    `<span class="bg-primary px-2 py-1 fs-15 rounded-3 text-white font-weight-bold"> - ${item.discounted_percentage}%</span>`
                                    : '' 
                                 }
                                 </div>
                           
                        </div>
                    </div>
                    <div>
                        <button class="btn-primary add_to_cart_small_btn rounded-circle p-1 d-flex align-items-center justify-content-center g-add-to-cart" style="aspect-ratio:1/1"  data-id="${item.id}" data-skin_code="${item.product_skin}" ><i class="las la-cart-plus fs-20"></i>  </button>
                    </div>
                    
                   
                </div>
            `);
        });
    }

    function fetchCart() {
        $.ajax({
            url: '{{ url("/ajax/cart") }}',  // The URL of the cart endpoint
            method: 'GET',
            success: function (response) {
                if (response.cart) {
                    updateSidecart(response.cart);
                } else {
                    alert('Failed to retrieve cart.');
                }
            },
            error: function () {
                // alert('An error occurred while fetching the cart.');
            }
        });
    }

    fetchCart()



    $('.navbar-toggler').click(function(){

        $('.navbar-collapse').slideToggle(300);

    });
    $(".toggle-cart-modal").click(function(){

        $('#cartOffcanvas').modal("show");

    });

    // $('#search_cat').change(function () {
    //     var select = $(this);
    //     var selectedOption = select.find('option:selected');
    //     var optionWidth = getTextWidth(selectedOption.text(), select.css('font'));
    //     optionWidth += 30
    //     // Set the dropdown width to fit the selected option's text width
    //     select.css('width', optionWidth + 'px');
    // });

    // Function to calculate the width of a text string
    function getTextWidth(text, font) {
        var canvas = document.createElement('canvas');
        var context = canvas.getContext('2d');
        context.font = font;
        return context.measureText(text).width;
    }
   
    $('.dropdown-toggle').on('click', function (e) {
        e.stopPropagation(); // Prevent the click event from propagating
        $('.dropdown-menu').hide(); //
        $(this).next('.dropdown-menu').toggle(); // Toggle the dropdown menu
    });

    $(document).on('click', function () {
        $('.dropdown-menu').hide(); // Close dropdown when clicking outside
    });

    smallScreenMenu();

    let temp;

    function resizeEnd(){

        smallScreenMenu();

    }



    $(window).resize(function(){

        clearTimeout(temp);

        temp = setTimeout(resizeEnd, 100);

        resetMenu();

    });

	const elem = $('.navbar');

	const scrolled = () => {

    	const threshold = $(document).scrollTop() > 50;

    	elem.toggleClass('sticky', threshold);

	

	};

	$(window).on({ scroll: scrolled });

});





const subMenus = $('.sub-menu');

const menuLinks = $('.menu-link');



function smallScreenMenu(){

    if($(window).innerWidth() <= 992){

        menuLinks.each(function(item){

            $(this).click(function(){

                $(this).next().slideToggle();

            });

        });

    } else {

        menuLinks.each(function(item){

            $(this).off('click');

        });

    }

}



function resetMenu(){

    if($(window).innerWidth() > 992){

        subMenus.each(function(item){

            $(this).css('display', 'none');

        });

    }

}







    </script>

     <!-- Top Bar -->
    
     
 <!-- Search Icon for small device -->

                   
    

    
    @section('script')

        <script type="text/javascript">

            function show_order_details(order_id) {

                $('#order-details-modal-body').html(null);



                if (!$('#modal-size').hasClass('modal-lg')) {

                    $('#modal-size').addClass('modal-lg');

                }



                $.post('{{ route('orders.details') }}', {

                    _token: AIZ.data.csrf,

                    order_id: order_id

                }, function(data) {

                    $('#order-details-modal-body').html(data);

                    $('#order_details').modal();

                    $('.c-preloader').hide();

                    AIZ.plugins.bootstrapSelect('refresh');

                });

            }

            document.addEventListener("DOMContentLoaded", function () {
                const helplineLink = document.getElementById("helpline-link");
                const helplineNumber = document.getElementById("helpline-number");

                // Show number when hovering over the helpline text
                helplineLink.addEventListener("mouseover", function () {
                    helplineNumber.style.display = "block";
                });

                // Hide number when mouse leaves both the link and the number
                helplineLink.addEventListener("mouseleave", function () {
                    setTimeout(() => {
                        helplineNumber.style.display = "none";
                    }, 300); // Slight delay to avoid flickering
                });

                helplineNumber.addEventListener("mouseover", function () {
                    helplineNumber.style.display = "block";
                });

                helplineNumber.addEventListener("mouseleave", function () {
                    helplineNumber.style.display = "none";
                });

                // Click on helpline text to call the number
                helplineLink.addEventListener("click", function () {
                    window.location.href = "tel:+923021234123";
                });
            });

        </script>

    @endsection

