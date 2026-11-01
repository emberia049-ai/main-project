@extends('frontend.layouts.app')

@if (isset($category_id))
    @php
        $meta_title = $category->meta_title;
        $meta_description = $category->meta_description;
    @endphp
@elseif (isset($brand_id))
    @php
        $meta_title = get_single_brand($brand_id)->meta_title;
        $meta_description = get_single_brand($brand_id)->meta_description;
    @endphp
@else
    @php
        $meta_title = get_setting('meta_title');
        $meta_description = get_setting('meta_description');
    @endphp
@endif

@section('meta_title'){{ $meta_title }}@stop
@section('meta_description'){{ $meta_description }}@stop

@section('meta')
    <!-- Schema.org markup for Google+ -->
    <meta itemprop="name" content="{{ $meta_title }}">
    <meta itemprop="description" content="{{ $meta_description }}">

    <!-- Twitter Card data -->
    <meta name="twitter:title" content="{{ $meta_title }}">
    <meta name="twitter:description" content="{{ $meta_description }}">

    <!-- Open Graph data -->
    <meta property="og:title" content="{{ $meta_title }}" />
    <meta property="og:description" content="{{ $meta_description }}" />
@endsection

@section('content')

    <section class="text-center d-flex justify-content-center align-items-center position-relative nsd-shop-hero"
        style="min-height: 280px;">
        @if($category && $category->banner)
            <div class="position-absolute top-0 start-0 w-100 h-100">
                <!-- Background Image -->
                <div
                    style="background: url('{{ uploaded_asset($category->banner) }}') no-repeat center center; background-size: cover; width: 100%; height: 100%; position: absolute;">
                </div>
                <!-- Dark Mask Overlay -->
                <div style="background: rgba(0, 0, 0, 0.5); width: 100%; height: 100%; position: absolute; top: 0; left: 0;">
                </div>
            </div>
        @endif
        <div class="container text-center position-relative">
            <!-- Shop Page Title -->
            <h2 class="text-white mb-2">{{ isset($category_id) ? $category->getTranslation('name') : 'All Products' }}</h2>
            <ul class="breadcrumb bg-transparent py-0 px-1 d-flex justify-content-center align-items-center">
                <li class="breadcrumb-item has-transition">
                    <a class="text-reset" href="{{ route('home') }}"
                        style="color: white !important;">{{ translate('Home')}}</a>
                </li>

                <li class="breadcrumb-item text-white ">
                    <a class="text-reset" href="{{ route('search') }}"
                        style="color: white !important;">{{ translate('Shop')}}</a>
                </li>

                @if(isset($category_id))
                    <li class="text-white fw-600 breadcrumb-item">
                        {{ $category->getTranslation('name') }}
                    </li>
                @endif
            </ul>

            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light justify-content-center w-100">
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav justify-content-center w-100 ">
                        @if(isset($category_id))
                            @if(count($category->childrenCategories) > 0)
                                @foreach ($category->childrenCategories as $category)

                                    <li class="nav-item">
                                        <a class="nav-link text-white" href="{{ route('products.category', $category->slug) }}">
                                            <img src="{{uploaded_asset($category->icon)}}"
                                                class="me-2 p-1 rounded-circle border-1 border bg-white"
                                                style="width: 45px;height: auto;aspect-ratio: 1 / 1;"><br>
                                            {{ $category->getTranslation('name') }}
                                        </a>
                                    </li>
                                @endforeach
                            @endif
                        @endif
                        @foreach ($categories as $category)
                            <li class="nav-item">
                                <a class="nav-link text-white" href="{{ route('products.category', $category->slug) }}">
                                    <img src="{{uploaded_asset($category->icon)}}"
                                        class="me-2 p-1 rounded-circle border-1 border bg-white"
                                        style="width: 45px;height: auto;aspect-ratio: 1 / 1;"><br>
                                    {{ $category->getTranslation('name') }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </nav>
        </div>
    </section>


    {{-- produt filter section start  --}}


    <section class=" mb-4 pt-4">
        <div class="container sm-px-0 pt-2">
            <form id="search-form" action="" method="GET">
                <div class="row  gx-3 gy-4">
                    <!-- Left Sidebar -->
                    <aside class="col-12 col-md-4 col-lg-3 nsd-filter-sidebar">

                        <!-- All Categories   -->
                        <h5 class="nsd-filter-title"><i class="fa-solid fa-layer-group"></i> All Categories</h5>
                        <div class="bg-white mb-3">
                            <div class="collapse show" id="collapse_1">
                                <ul class="list-group mb-0">
                                  
                                    @if (!isset($category_id))
                                        @foreach ($categories as $category)
                                        @php
                                        $products_count = \App\Models\Product::where('category_id', $category->id)->count();
                                    @endphp
                                            <li class="list-group-item border-0 px-1 py-1 text-dark d-flex justify-content-between align-items-center">
                                                <a class="text-reset fs-14 hov-text-primary" href="{{ route('products.category', $category->slug) }}">
                                                    {{ $category->getTranslation('name') }}
                                                </a>
                                                <span class="category-count nsd-filter-count">({{ $products_count ?? 0 }})</span>
                                            </li>
                                        @endforeach
                                    @else
                                        <li class="list-group-item">
                                            <a class="text-reset fs-14 fw-600 hov-text-primary" href="{{ route('search') }}">
                                                <i class="las la-angle-left"></i>
                                                {{ translate('All Categories') }}
                                            </a>
                                        </li>
                                        
                                        @if ($category->parent_id != 0)
                                            <li class="list-group-item">
                                                <a class="text-reset fs-14 fw-600 hov-text-primary" href="{{ route('products.category', get_single_category($category->parent_id)->slug) }}">
                                                    <i class="las la-angle-left"></i>
                                                    {{ get_single_category($category->parent_id)->getTranslation('name') }}
                                                </a>
                                            </li>
                                        @endif

                                        <li class="list-group-item">
                                            <a class="text-reset fs-14 fw-600 hov-text-primary" href="{{ route('products.category', $category->slug) }}">
                                                <i class="las la-angle-left"></i>
                                                {{ $category->getTranslation('name') }}
                                            </a>
                                        </li>
                                        
                                        @foreach ($category->childrenCategories as $immediate_children_category)
                                        @php
                                        $products_count = \App\Models\Product::where('category_id', $immediate_children_category->id)->count();
                                    @endphp
                                            <li class="list-group-item d-flex justify-content-between align-items-center ml-4">
                                                <a class="text-reset fs-14 hov-text-primary" href="{{ route('products.category', $immediate_children_category->slug) }}">
                                                    {{ $immediate_children_category->getTranslation('name') }}
                                                </a>
                                                <span class="category-count nsd-filter-count">({{ $products_count ?? 0 }})</span>
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>
                            </div>
                        </div>
                        <!-- Price Range -->
                        <h5 class="nsd-filter-title mb-2"><i class="fa-solid fa-sliders"></i> Price Range</h5>
                        <div class="row g-2 align-items-center mb-3">
                            <div class="col">
                                <input type="number" name="min_price" class="form-control nsd-price-input" placeholder="Min"
                                min="1" step="1" value="{{ request('min_price', '') }}">
                            </div>
                            <div class="col-auto">
                                <span class="fw-600">-</span>
                            </div>
                            <div class="col">
                                <input type="number" name="max_price" class="form-control nsd-price-input" placeholder="Max" min="1"
                                    step="1" value="{{ request('max_price', '') }}">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class=" btn-primary btn-sm py-2">
                                    Apply
                                </button>
                            </div>
                        </div>

                        

                        <!-- Brands -->
                        @php
                            $brands = \App\Models\Brand::all();
                        @endphp
                        <h5 class="nsd-filter-title mt-4"><i class="fa-solid fa-award"></i> Brands</h5>
                        <div class="bg-white mb-3">
                            <ul class="list-unstyled" id="brand-list">
                                @foreach($brands as $index => $brand)
                                    @php
                                        $products_count = \App\Models\Product::where('brand_id', $brand->id)->count();
                                    @endphp
                                    <li class="mb-2 brand-item {{ $index >= 10 ? 'd-none extra-brand' : '' }}">
                                        <div class="form-check d-flex justify-content-between align-items-center">
                                            <div>
                                                <input class="form-check-input" type="checkbox" name="brands[]"
                                                    value="{{ $brand->id }}" id="brand_{{ $brand->id }}"
                                                    @if(is_array(request('brands')) && in_array($brand->id, request('brands')))
                                                    checked @endif>
                                                <label class="form-check-label" for="brand_{{ $brand->id }}">
                                                    {{ $brand->getTranslation('name') }}
                                                </label>
                                            </div>
                                            <span class="brand-count">({{ $products_count ?? 0 }})</span>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            @if(count($brands) > 10)
                                <div class="text-center mt-2">
                                    <button type="button" class="btn btn-link p-0" id="toggle-brands">Show More</button>
                                </div>
                            @endif
                        </div>

                        


                        <!-- Apply Filter Button -->
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="las la-filter"></i> {{ translate('Apply Filters') }}
                            </button>
                        </div>
                    </aside>

                    <!-- Main Content -->
                    <div class="col-12 col-md-8 col-lg-9">
                        <!-- Top Filters -->
                        <div class="text-left nsd-listing-header">
                            <div class="row gutters-5 flex-wrap align-items-center">

                                <!-- Page Title -->
                                <div class="col-lg col-12 mb-3">
                                    <h1 class="fs-20 fs-md-24 fw-700 text-dark">
                                        @if(isset($category_id))
                                            {{ $category->getTranslation('name') }}
                                        @elseif(isset($query))
                                            {{ translate('Search result for ') }}"{{ $query }}"
                                        @else
                                            {{ translate('All Products') }}
                                        @endif
                                    </h1>
                                    <input type="hidden" name="keyword" value="{{ $query }}">
                                </div>

                                <!-- Sort Dropdown + View Toggle -->
                                <div class="col-12 col-lg-auto mb-3 text-lg-right">
                                    <div class="d-flex align-items-center flex-wrap justify-content-lg-end">
                                        <div class="me-3 mb-2 mb-lg-0">
                                            <label for="sort" class="me-2 fw-600">{{ translate('Sort By') }}:</label>
                                            <select class="form-select form-select-sm d-inline w-auto nsd-sort-select" id="sort"
                                                name="sort_by" onchange="this.form.submit()">
                                                <option value="">{{ translate('Sort by') }}</option>
                                                <option value="newest" @if(request('sort_by') == 'newest') selected @endif>
                                                    {{ translate('Newest') }}</option>
                                                <option value="oldest" @if(request('sort_by') == 'oldest') selected @endif>
                                                    {{ translate('Oldest') }}</option>
                                                <option value="price-asc" @if(request('sort_by') == 'price-asc') selected
                                                @endif>{{ translate('Price low to high') }}</option>
                                                <option value="price-desc" @if(request('sort_by') == 'price-desc') selected
                                                @endif>{{ translate('Price high to low') }}</option>
                                            </select>
                                        </div>
                                        <div class="view-toggle btn-group" role="group" aria-label="View Toggle">
                                            <button type="button" id="gridViewBtn" aria-label="{{ translate('Grid view') }}" aria-pressed="@if(request('view') != 'list') true @else false @endif"
                                                class="mr-1 nsd-view-btn @if(request('view') != 'list') active @endif"
                                                onclick="setView('grid')" title="Grid View">
                                                <i class="las la-th-large"></i>
                                            </button>
                                            <button type="button" id="listViewBtn" aria-label="{{ translate('List view') }}" aria-pressed="@if(request('view') == 'list') true @else false @endif"
                                                class="nsd-view-btn @if(request('view') == 'list') active @endif"
                                                onclick="setView('list')" title="List View">
                                                <i class="las la-list"></i>
                                            </button>
                                        </div>

                                        

                                    </div>
                                </div>
                            </div>

                            <!-- Applied Filters -->
                           
                            @if (isset($_GET) && !empty($_GET))
                           
                            <div class="row">
                                <div class="col-12 mb-5">
                                    <!-- Filters -->
                                    <div class="d-flex flex-wrap gap-2">
                                           
                                           @php
                                            $querys = request()->query(); // all query parameters
                                           
                                               $badges = [];


                                               // Handle brand filters
                                               if (!empty($querys['brands'])) {


                                                   $brands = \App\Models\Brand::whereIn('id', $querys['brands'])->pluck('name','id');
                                                   foreach ($brands as $id => $name) {
                                                       $temp = $querys;
                                                       $temp['brands'] = array_diff($temp['brands'], [$id]); // remove current brand
                                                       $badges[] = [
                                                           'label' => "Brand: $name",
                                                           'remove_url' => request()->url().'?'.http_build_query($temp)
                                                       ];
                                                   }
                                               }

                                               // Handle price filter
                                               if (!empty($querys['min_price']) || !empty($querys['max_price'])) {
                                                   $temp = $querys;
                                                   unset($temp['min_price'], $temp['max_price']);
                                                   $badges[] = [
                                                       'label' => "Price: {$querys['min_price']} - {$querys['max_price']}",
                                                       'remove_url' => request()->url().'?'.http_build_query($temp)
                                                   ];
                                               }

                                               // Handle sort_by filter
                                               if (!empty($querys['sort_by'])) {
                                                   $labels = [
                                                       'newest' => 'Newest',
                                                       'oldest' => 'Oldest',
                                                       'price-asc' => 'Price low to high',
                                                       'price-desc' => 'Price high to low',
                                                   ];
                                                   $temp = $querys;
                                                   unset($temp['sort_by']);
                                                   $badges[] = [
                                                       'label' => "Sort By: ".($labels[$querys['sort_by']] ?? $querys['sort_by']),
                                                       'remove_url' => request()->url().'?'.http_build_query($temp)
                                                   ];
                                               }
                                           @endphp

                                           @if (count($badges))
                                           <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                               <strong>{{ __('Applied Filters:') }}</strong>
                                               @foreach ($badges as $badge)
                                                   <span class="nsd-applied-badge">
                                                       {{ $badge['label'] }}
                                                       <a href="{{ $badge['remove_url'] }}" 
                                                       class="btn-close btn-close-sm ms-2 flex-shrink-0" aria-label="Remove"></a>
                                                   </span>
                                               @endforeach

                                               {{-- Clear all --}}
                                               <a href="{{ request()->url() }}" class="ms-2 text-decoration-none text-danger fw-600">Clear All</a>
                                           </div>
                                           @endif


                                          
                                          
                                       </div>
                                </div>
                            </div>
                            @endif

                         


                        </div>


                        <!-- Products -->
                        <div>
                        @if ($products->count() > 0)
                            {{-- <div id="product-list" class=" row gutters-16 row-cols-xxl-6 row-cols-xl-5 row-cols-lg-5 row-cols-md-4 row-cols-2"> --}}
                            <div id="product-list" class=" row 
                             @if(request('view') != 'list') 
                                row-cols-xxl-4 row-cols-xl-4 row-cols-lg-3 row-cols-md-1 row-cols-1 
                            @else 
                                
                                row-cols-1', 'row-cols-sm-1', 'row-cols-md-2', 'row-cols-lg-3 list-view
                            @endif
                           
                            ">
                              
                              
                               @foreach ($products as $key => $new_product)
                                    @php
                                        $seller_id = $new_product->user_id ?? null;
                                        $seller_map = \App\Models\ProductSellerMap::where('product_id', $new_product->id)->where('seller_id', $seller_id)->where('source_seller_id', $seller_id)->first();
                                        $encrypted_skin = $seller_map->encrypted_hash ?? '';
                                        $product_url = url('/product/' . $new_product->slug . '/' . $encrypted_skin);
                                        $new_product->product_custom_url = $product_url;
                                    @endphp
                                    <div class="col">
                                        @include('frontend.' . get_setting('homepage_select') . '.partials.product_box_1', ['product' => $new_product])
                                    </div>
                                @endforeach

                               

                            </div>
                            
                            @else
                                <div class="text-center mt-5">
                                   
                                    
                                    <!-- Main Title -->
                                    <h2 class="fw-bold text-dark">No Results Found</h2> 
                                    
                                    <!-- Subtitle -->
                                    <p class="text-muted mt-2">
                                        We're sorry, but we couldn’t find any matches for your search term.
                                    </p>
                                     <!-- Search Icon -->
                                     <div class="mt-1">
                                        <i class="las la-search fs-1 text-muted"></i>
                                    </div>
                                </div>
                               


                                @endif
                        </div>

                        <!-- Pagination -->
                        <div class="aiz-pagination mt-4">
                            {{ $products->appends(request()->query())->links() }}
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
    {{-- produt filter section end   --}}


@endsection

@section('script')
    <script type="text/javascript">
        function filter() {
            $('#search-form').submit();
        }
        function rangefilter(arg) {
            $('input[name=min_price]').val(arg[0]);
            $('input[name=max_price]').val(arg[1]);
            filter();
        }

        function getVals() {
            // Get slider values
            let parent = this.parentNode;
            let slides = parent.getElementsByTagName("input");
            let slide1 = parseFloat(slides[0].value);
            let slide2 = parseFloat(slides[1].value);
            // Neither slider will clip the other, so make sure we determine which is larger
            if (slide1 > slide2) { let tmp = slide2; slide2 = slide1; slide1 = tmp; }

            let displayElement = parent.getElementsByClassName("rangeValues")[0];
            displayElement.textContent = "Rs " + slide1 + " - Rs " + slide2;
        }

        window.onload = function () {
            // Initialize Sliders
            let sliderSections = document.getElementsByClassName("range-slider");
            for (let x = 0; x < sliderSections.length; x++) {
                let sliders = sliderSections[x].getElementsByTagName("input");
                for (let y = 0; y < sliders.length; y++) {
                    if (sliders[y].type === "range") {
                        sliders[y].oninput = getVals;
                        // Manually trigger event first time to display values
                        sliders[y].oninput();
                    }
                }
            }
        }



    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const toggleBtn = document.getElementById("toggle-brands");
            const extraBrands = document.querySelectorAll(".extra-brand");

            if (toggleBtn) {
                toggleBtn.addEventListener("click", function () {
                    extraBrands.forEach(item => {
                        item.classList.toggle("d-none");
                    });

                    toggleBtn.textContent =
                        toggleBtn.textContent === "Show More" ? "Show Less" : "Show More";
                });
            }
        });
    </script>
    <script>
    function setView(view) {
        const container = document.getElementById('product-list');

        // View toggle buttons
        const gridBtn = document.getElementById('gridViewBtn');
        const listBtn = document.getElementById('listViewBtn');

        // Grid column classes
        const gridCols = ['row-cols-xxl-4', 'row-cols-xl-4', 'row-cols-lg-3', 'row-cols-md-1', 'row-cols-1'];

        // List column classes based on screen sizes
        const listCols = ['row-cols-1', 'row-cols-sm-1', 'row-cols-md-2', 'row-cols-lg-3'];

        if (view === 'list') {
            // Remove any previous column classes
            container.classList.remove(...gridCols);
            container.classList.remove('list-view');
            container.classList.add(...listCols, 'list-view');

            document.querySelectorAll('.product-card').forEach(card => {
                card.classList.add('list-mode');
            });

            // Toggle active button
            listBtn.classList.add('active');
            gridBtn.classList.remove('active');
            listBtn.setAttribute('aria-pressed', 'true');
            gridBtn.setAttribute('aria-pressed', 'false');
        } else {
            container.classList.remove(...listCols, 'list-view');
            container.classList.add(...gridCols);

            document.querySelectorAll('.product-card').forEach(card => {
                card.classList.remove('list-mode');
            });

            // Toggle active button
            gridBtn.classList.add('active');
            listBtn.classList.remove('active');
            gridBtn.setAttribute('aria-pressed', 'true');
            listBtn.setAttribute('aria-pressed', 'false');
        }

        // Update URL without reload
        const url = new URL(window.location);
        url.searchParams.set('view', view);
        window.history.replaceState({}, '', url);
    }


    // On page load, apply the view from the URL
    document.addEventListener('DOMContentLoaded', () => {
        const view = new URLSearchParams(window.location.search).get('view') || 'grid';
        setView(view);
    });
    </script>
@endsection
