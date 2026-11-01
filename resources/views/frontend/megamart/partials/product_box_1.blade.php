
@php

    $cart_added = [];

    
$product_url = route('product', $product->slug);

if ($product->auction_product == 1) {

    $product_url = route('auction-product', $product->slug);

}

if(!empty($product->product_custom_url)){

    $product_url = $product->product_custom_url;
}

@endphp

<article class="aiz-card-box h-auto pb-3 product-card bh-product-card {{ request('view') == 'list' ? 'list-mode' : '' }}">
    {{-- <a href="{{$product_url}}" > --}}
        
  
        <div class="position-relative h-100 img-fit overflow-hidden bh-product-card__media">

        

            <!-- Image -->

            

                @php
                    $is_in_stock = true;
                    if ($product->relationLoaded('stocks')) {
                        $is_in_stock = $product->stocks->sum('qty') > 0;
                    } elseif ($product->current_stock !== null) {
                        $is_in_stock = $product->current_stock > 0;
                    }
                @endphp

                @if(!$is_in_stock)
                    <div class="badge-stock-pill bh-product-card__badge bh-product-card__badge--sold">SOLD OUT</div>
                @endif

                @if (discount_in_percentage($product) > 0)
                    <div class="badge-discount-pill bh-product-card__badge">-{{ discount_in_percentage($product) }}%</div>
                @endif

            <div class="d-block h-100 position-relative"> 
                <a href="{{ $product_url }}" class="d-block h-100">
                    <img class="lazyload img-fluid w-100 img-fit has-transition"
                        loading="lazy"
                        decoding="async"
                        src="{{ $product->thumbnail != null ? my_asset($product->thumbnail->file_name) : static_asset('assets/img/placeholder.jpg') }}"
                        alt="{{ $product->getTranslation('name') }}" title="{{ $product->getTranslation('name') }}"
                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                </a>

                    {{-- <div class="absolute-bottom-left absolute-bottom-right d-flex justify-content-between align-items-center p-3 add-cart-btn gap-2">
                        <button class="view-cart w-100"  href="javascript:void(0)"
                            onclick="showAddToCartModal({{ $product->id }})">
                            <i class="fa-regular fa-eye fs-15 me-2"></i>   
                    <span> Quick View</span>
                    </button>
                       

            </div> --}}

            </div>
        
        
    

            @if ($product->wholesale_product)

                <span class="absolute-top-left fs-11 text-white fw-700 px-2 lh-1-8 ml-1 mt-1 bh-product-card__badge bh-product-card__badge--wholesale @if (discount_in_percentage($product) > 0) bh-product-card__badge--stacked @endif">

                    {{ translate('Wholesale') }}

                </span>

            @endif

            @if ($product->auction_product == 0)

                <!-- wishlisht & compare icons -->

                <div class="absolute-top-right aiz-p-hov-icon bh-product-card__actions">

                    {{-- <a href="javascript:void(0)" class="hov-svg-white" onclick="addToWishList({{ $product->id }})"

                        data-toggle="tooltip" data-title="{{ translate('Add to wishlist') }}" data-placement="left">

                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="14.4" viewBox="0 0 16 14.4">

                            <g id="_51a3dbe0e593ba390ac13cba118295e4" data-name="51a3dbe0e593ba390ac13cba118295e4"

                                transform="translate(-3.05 -4.178)">

                                <path id="Path_32649" data-name="Path 32649"

                                    d="M11.3,5.507l-.247.246L10.8,5.506A4.538,4.538,0,1,0,4.38,11.919l.247.247,6.422,6.412,6.422-6.412.247-.247A4.538,4.538,0,1,0,11.3,5.507Z"

                                    transform="translate(0 0)" fill="#919199" />

                                <path id="Path_32650" data-name="Path 32650"

                                    d="M11.3,5.507l-.247.246L10.8,5.506A4.538,4.538,0,1,0,4.38,11.919l.247.247,6.422,6.412,6.422-6.412.247-.247A4.538,4.538,0,1,0,11.3,5.507Z"

                                    transform="translate(0 0)" fill="#919199" />

                            </g>

                        </svg>

                    </a> --}}

                    {{-- <a href="javascript:void(0)" class="hov-svg-white" onclick="addToCompare({{ $product->id }})"

                        data-toggle="tooltip" data-title="{{ translate('Add to compare') }}" data-placement="left">

                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16">

                            <path id="_9f8e765afedd47ec9e49cea83c37dfea" data-name="9f8e765afedd47ec9e49cea83c37dfea"

                                d="M18.037,5.547v.8a.8.8,0,0,1-.8.8H7.221a.4.4,0,0,0-.4.4V9.216a.642.642,0,0,1-1.1.454L2.456,6.4a.643.643,0,0,1,0-.909L5.723,2.227a.642.642,0,0,1,1.1.454V4.342a.4.4,0,0,0,.4.4H17.234a.8.8,0,0,1,.8.8Zm-3.685,4.86a.642.642,0,0,0-1.1.454v1.661a.4.4,0,0,1-.4.4H2.84a.8.8,0,0,0-.8.8v.8a.8.8,0,0,0,.8.8H12.854a.4.4,0,0,1,.4.4V17.4a.642.642,0,0,0,1.1.454l3.267-3.268a.643.643,0,0,0,0-.909Z"

                                transform="translate(-2.037 -2.038)" fill="#919199" />

                        </svg>

                    </a> --}}

                </div>

                <!-- add to cart -->

                <div class="d-flex justify-content-between align-items-center">
                    <!-- <a class="cart-btn aiz-p-hov-icon text-white fs-13 fw-700 d-flex justify-content-center align-items-center @if (in_array($product->id, $cart_added)) active @endif"
                    href="javascript:void(0)"
                    @if (Auth::check()) onclick="showAddToCartModal({{ $product->id }})" @else onclick="showLoginModal()" @endif>
                        <span><i class="las la-cart-plus fs-24 me-2"></i></span>
                        Buy Now
                    </a>
                    <a class="cart-btn aiz-p-hov-icon text-white fs-13 fw-700 d-flex justify-content-center align-items-center"
                    href="{{ route('cart') }}">
                        <span><i class="las la-shopping-cart fs-24 me-2"></i></span>
                        View Cart
                    </a> -->
                </div>


            @endif

            @if (

                $product->auction_product == 1 &&

                    $product->auction_start_date <= strtotime('now') &&

                    $product->auction_end_date >= strtotime('now'))

                <!-- Place Bid -->

                @php

                    $carts = get_user_cart();

                    if (count($carts) > 0) {

                        $cart_added = $carts->pluck('product_id')->toArray();

                    }

                    $highest_bid = $product->bids->max('amount');

                    $min_bid_amount = $highest_bid != null ? $highest_bid + 1 : $product->starting_bid;

                @endphp

                <button type="button" class="cart-btn absolute-bottom-left w-100 h-35px aiz-p-hov-icon text-white fs-13 fw-700 d-flex flex-column justify-content-center align-items-center @if (in_array($product->id, $cart_added)) active @endif"
                    aria-label="{{ translate('Place Bid') }}" onclick="bid_single_modal({{ $product->id }}, {{ $min_bid_amount }})">

                    <span class="cart-btn-text">{{ translate('Place Bid') }}</span>

                    <br>

                    <span><i class="las la-2x la-gavel"></i></span>

                </button>

            @endif

        </div>



        <div class="py-2 py-md-3 text-left bh-product-card__body">

            <!-- Product name -->

            <!-- Product Categories -->
            @if($product->categories && count($product->categories) > 0)
                <span class="custom_card_tag mb-1 d-inline-block">{{ $product->categories->first()->getTranslation('name') }}</span>
            @endif
            <h3 class="fw-600 fs-15 lh-1-4 mb-1 bh-product-card__title">
                <a href="{{ $product_url }}" class="d-block text-dark line-clamp-2" title="{{ $product->getTranslation('name') }}">{{ $product->getTranslation('name') }}</a>
            </h3>
            <div class="d-flex align-items-center gap-1 text-warning fs-13 mb-2">
                <i class="las la-star fs-15"></i>
                <span class="fw-600 fs-12 text-dark">{{ number_format($product->rating > 0 ? $product->rating : 5.0, 1) }}</span>
                <span class="text-muted fs-11">({{ $product->num_of_sale ?? 0 }} sold)</span>
            </div>
            
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-auto pt-1 bh-product-card__price-row">
                <div class="bh-product-card__price">
                    <span class="fs-12 text-muted fw-600">{{ get_system_default_currency()->code }}</span>
                    <span class="fw-800 text-dark fs-18">{{ number_format(home_discounted_base_price($product, false)) }}</span>
                    @if (home_base_price($product) != home_discounted_base_price($product))
                        <del class="fw-400 fs-12 text-muted ms-1">{{ home_base_price($product) }}</del>
                    @endif
                </div>

                @php
                    
                     $show_skin_import_button = false;
                     $seller_type = null;
                     $user_type  = null;
                    if(!empty(auth()->user())) {
                       
                        $seller_type = auth()->user()->seller_type;   
                        $user_type = auth()->user()->user_type;

                        if($user_type == "seller"){
                            $show_skin_import_button = true;
                        }  
                    } 
                @endphp
                @if(show_global_cart() )
                    <button type="button" class="btn-primary add_to_cart_small_btn rounded-circle p-2 d-flex align-items-center justify-content-center g-add-to-cart bh-product-card__cart" aria-label="{{ translate('Add to Cart') }}" data-id="{{ $product->id }}" data-skin_code="{{ $product->product_skin ?? get_product_seller_map_skin($product) }}"><i class="las la-cart-plus fs-24" aria-hidden="true"></i></button>
                @endif
                @if($user_type == 'seller')
                    @if($seller_type != 'brand_partner' )
                        @if( $show_skin_import_button)

                            @php
                                $seller_imported_flag = (int) \App\Models\ProductSellerMap::where('product_id', $product->id)->where('seller_id', auth()->user()->id)->count();
                                // dd($seller_imported_flag);
                            @endphp

                            <button type="button" class="add_to_cart_small_btn rounded-circle p-2 d-flex align-items-center justify-content-center g-import-to-seller bh-product-card__import {{ $seller_imported_flag == 0 ? 'bh-product-card__import--available' : 'bh-product-card__import--done' }}" aria-label="{{ $seller_imported_flag == 0 ? translate('Import product') : translate('Product already imported') }}" data-id="{{ $product->id }}" data-skin_code="{{ $product->product_skin ?? get_product_seller_map_skin($product) }}" @disabled($seller_imported_flag !== 0)><i class="las la-{{ $seller_imported_flag == 0 ? 'plus' : 'check' }} fs-24" aria-hidden="true"></i></button>
                        @endif
                    @endif
                @endif
            
                

            </div>
           

            @if ($product->auction_product == 1)

                <!-- Bid Amount -->

                <div class="">

                    <span class="fw-700 fs-18 text-primary ">{{ single_price($product->starting_bid) }}</span>

                </div>

            @endif

        </div>
    {{-- </a> --}}
</article>

