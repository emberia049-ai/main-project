@if(count($new_top_sellers) > 0)
    <!-- sellers -->
    <div class="aiz-carousel dashboard-box-carousel half-outside-arrow" data-items="6.5" data-xl-items="4.5"
        data-lg-items="5" data-md-items="7" data-sm-items="5" data-xs-items="3" data-arrows='true'>
        
        @foreach ($new_top_sellers as $key => $top_sellers_product)
            <div class="carousel-box top_sellers_products @if ($key == 0) active @endif" onclick="top_sellers_products({{ $top_sellers_product->shop_id }}, this)">
                <div class="size-80px border border-dashed rounded-2 overflow-hidden p-1">
                    <div class="h-100 rounded-2 overflow-hidden d-flex align-items-center">
                        <img src="{{ uploaded_asset($top_sellers_product->logo) }}" alt="{{ translate('sellers') }}"
                            class="img-fit lazyload" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                    </div>
                </div>
                <p class="fs-11 fw-400 text-soft-dark text-truncate-2 h-30px px-1 w-80px">
                    {{ $top_sellers_product->shop_name }}
                </p>
            </div>
        @endforeach
    </div>

    <!-- seller products -->
    <div class="position-relative mt-3">
        @foreach($new_top_sellers as $key => $top_sellers_product)
            <div class="top_sellers_product_table top-products-table table-responsive c-scrollbar-light @if ($key == 0) show @endif" 
                style="max-height: 230px; width: 100%;" id="top_sellers_product_table_{{ $top_sellers_product->shop_id }}">
                <table class="table dashboard-table mb-0">
                    <thead>
                        <tr class="fs-11 fw-600 text-secondary">
                            <th class="pl-0 border-top-0 border-bottom-1">{{ translate('Item') }}</th>
                            <th class="border-top-0 border-bottom-1">{{ translate('Quantity') }}</th>
                            <th class="text-right pr-1 border-top-0 border-bottom-1">{{ translate('Total Price') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($top_sellers_product->products as $row)
                            @php
                                $product_img = null;
                                if($row->thumbnail){
                                    $product_img = ($row->thumbnail->external_link == null) ? my_asset($row->thumbnail->file_name) : $row->thumbnail->external_link;
                                }
                                $product_url = route('product', $row->product_slug);
                                if ($row->auction_product == 1) {
                                    $product_url = route('auction-product', $row->product_slug);
                                }
                            @endphp
                            <tr>
                                <td class="pl-0" style="vertical-align: middle">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-2 overflow-hidden mr-2"
                                            style="min-height: 44px !important; min-width: 44px !important; max-height: 44px !important; max-width: 44px !important;">
                                            <a href="{{ $product_url }}" class="d-block" target="_blank">
                                                <img src="{{ $product_img }}" alt="{{ translate('category')}}" 
                                                    class="h-100 img-fit lazyload" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                            </a>
                                        </div>
                                        <a href="{{ $product_url }}" target="_blank" class="d-block text-dark fw-500 hov-text-primary fs-13 text-truncate" style="max-width: 240px;" title="{{ $row->name }}">
                                            {{ Str::limit($row->name, 45, '...') }}
                                        </a>
                                    </div>
                                </td>
                                <td style="vertical-align: middle" class="text-dark fw-700">
                                    X {{ $row->total_quantity }}
                                </td>
                                <td style="vertical-align: middle" class="text-dark fw-700 text-right pr-1">
                                    {{ single_price($row->sale) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
@else
    <div class="bh-empty-state py-4">
        <div class="bh-empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </div>
        <div class="bh-empty-title">{{ translate('No Active Merchant Sales Telemetry') }}</div>
        <p class="bh-empty-desc">{{ translate('Once marketplace sellers begin fulfilling orders in this timeframe, their rankings and top SKUs will automatically populate here.') }}</p>
        <a href="{{ route('sellers.index') }}" class="bh-empty-btn">
            <i class="las la-store-alt"></i>
            <span>{{ translate('View Verified Sellers') }}</span>
        </a>
    </div>
@endif
