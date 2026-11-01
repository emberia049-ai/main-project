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

    <section class="text-center d-flex justify-content-center align-items-center position-relative"
        style="height: 350px; background: url('https://img.freepik.com/premium-photo/black-friday-cyber-monday-sale-concept-black-recyclable-paper-shopping-bag-with-discount-percent-sign-black-background_391310-808.jpg?uid=R186178891&ga=GA1.1.620024412.1726558842&semt=ais_hybrid') no-repeat center center; background-size: cover;">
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






    <section class=" mb-4 pt-4">
        <div class="container sm-px-0 pt-2">
            <form id="search-form" action="" method="GET">
                <div class="row">
                    <!-- Left Sidebar -->
                    <aside class="col-md-3">

                        <!-- Price Range -->
                        <!-- Price Range -->
                        <h5 class="mb-2">Price Range</h5>
                        <div class="row g-2 align-items-center mb-3">
                            <div class="col">
                                <input type="number" name="min_price" class="form-control" placeholder="Min" min="0"
                                    step="100" value="{{ request('min_price', '') }}">
                            </div>
                            <div class="col-auto">
                                <span class="fw-600">-</span>
                            </div>
                            <div class="col">
                                <input type="number" name="max_price" class="form-control" placeholder="Max" min="0"
                                    step="100" value="{{ request('max_price', '') }}">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class=" btn-primary btn-sm py-2">
                                    Apply
                                </button>
                            </div>
                        </div>

                        <h5 class="">Price Range</h5>
                        <div class="range-slider mb-3">
                            <span class="rangeValues"></span>
                            <input value="{{ request('min_price', 100) }}" name="min_price" min="100" max="100000"
                                step="500" type="range">
                            <input value="{{ request('max_price', 100000) }}" name="max_price" min="100" max="100000"
                                step="500" type="range">
                        </div>

                        <!-- Brands -->
                        @php
                            $brands = \App\Models\Brand::all();
                        @endphp
                        <h5 class="mt-3">Brands</h5>
                        <div class="bg-white mb-3">
                            <ul class="list-unstyled">
                                @foreach($brands as $brand)
                                    @php
                                        $products_count = \App\Models\Product::where('brand_id', $brand->id)->count();
                                    @endphp
                                    <li class="mb-2">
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
                        </div>

                        <!-- Apply Filter Button -->
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="las la-filter"></i> {{ translate('Apply Filters') }}
                            </button>
                        </div>
                    </aside>

                    <!-- Main Content -->
                    <div class="col-xl-9">
                        <!-- Top Filters -->
                        <div class="text-left">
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

                                <!-- Category Dropdown -->
                                <div class="col-12 col-lg-auto mb-3 text-lg-right">
                                    <label for="category" class="me-2 fw-600">{{ translate('Choose Category') }}:</label>
                                    <select name="category" id="category" class="form-select form-select-sm d-inline w-auto"
                                        onchange="window.location.href=this.value">
                                        @if (!isset($category_id))
                                            <option value="">{{ translate('All Categories') }}</option>
                                            @foreach ($categories as $category)
                                                @php
                                                    $products_count = \App\Models\Product::where('category_id', $category->id)->count();
                                                @endphp
                                                <option value="{{ route('products.category', $category->slug) }}">
                                                    {{ $category->getTranslation('name') }} ({{ $products_count ?? 0 }})
                                                </option>
                                            @endforeach
                                        @else
                                            <option value="{{ route('search') }}">
                                                {{ translate('All Categories') }}
                                            </option>

                                            @if ($category->parent_id != 0)
                                                <option
                                                    value="{{ route('products.category', get_single_category($category->parent_id)->slug) }}">
                                                    {{ get_single_category($category->parent_id)->getTranslation('name') }}
                                                </option>
                                            @endif

                                            <option value="{{ route('products.category', $category->slug) }}" selected>
                                                {{ $category->getTranslation('name') }}
                                            </option>

                                            @foreach ($category->childrenCategories as $immediate_children_category)
                                                @php
                                                    $products_count = \App\Models\Product::where('category_id', $immediate_children_category->id)->count();
                                                @endphp
                                                <option
                                                    value="{{ route('products.category', $immediate_children_category->slug) }}">
                                                    └ {{ $immediate_children_category->getTranslation('name') }}
                                                    ({{ $products_count ?? 0 }})
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>

                                <!-- Sort Dropdown + View Toggle -->
                                <div class="col-12 col-lg-auto mb-3 text-lg-right">
                                    <div class="d-flex align-items-center flex-wrap justify-content-lg-end">
                                        <div class="me-3 mb-2 mb-lg-0">
                                            <label for="sort" class="me-2 fw-600">{{ translate('Sort By') }}:</label>
                                            <select class="form-select form-select-sm d-inline w-auto" id="sort"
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
                                            <button type="button"
                                                class="mr-1 btn-outline-secondary btn-xs @if(request('view') != 'list') active @endif"
                                                onclick="setView('grid')" title="Grid View">
                                                <i class="las la-th-large"></i>
                                            </button>
                                            <button type="button"
                                                class=" btn-outline-secondary btn-xs @if(request('view') == 'list') active @endif"
                                                onclick="setView('list')" title="List View">
                                                <i class="las la-list"></i>
                                            </button>
                                        </div>

                                        <script>
                                            function setView(view) {
                                                let url = new URL(window.location.href);
                                                url.searchParams.set('view', view);
                                                window.location.href = url.toString();
                                            }
                                        </script>

                                    </div>
                                </div>
                            </div>

                            <!-- Applied Filters -->
                            <div class="row gutters-5 flex-wrap align-items-center">
                                <div class="col-12 col-lg-auto mb-3 text-lg-right">
                                    <strong>{{ translate('Filtered By') }}:</strong>
                                    <div class="filter-applied d-inline">
                                        <span class="badge bg-light text-dark border">
                                            Brand: Honor <button class="btn-close btn-close-sm ms-1"></button>
                                        </span>
                                        <span class="badge bg-light text-dark border">
                                            Price: 999- <button class="btn-close btn-close-sm ms-1"></button>
                                        </span>
                                        <span class="badge bg-light text-dark border">
                                            4G <button class="btn-close btn-close-sm ms-1"></button>
                                        </span>
                                        <a href="#" class="ms-2 text-decoration-none text-danger fw-600">Clear All</a>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <!-- Products -->
                        <div>
                            <div class="row gutters-16 row-cols-xxl-6 row-cols-xl-5 row-cols-lg-5 row-cols-md-4 row-cols-2">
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
                        </div>

                        <!-- Pagination -->
                        <div class="aiz-pagination mt-4">
                            {{ $products->appends(request()->input())->links() }}
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>


    <section class="d-none mb-4 pt-4">
        <div class="container sm-px-0 pt-2">
            <form class="" id="search-form" action="" method="GET">
                <div class="row">
                    <aside class="col-md-3">
                        <h5>All Categories</h5>
                        <div class="bg-white mb-3">
                            <div class="collapse show" id="collapse_1">
                                <ul class="list-group mb-0">

                                    @if (!isset($category_id))
                                        @foreach ($categories as $category)
                                            @php
                                                $products_count = \App\Models\Product::where('category_id', $category->id)->count();
                                            @endphp
                                            <li class="list-group-item text-dark d-flex justify-content-between align-items-center">
                                                <a class="text-reset fs-14 hov-text-primary"
                                                    href="{{ route('products.category', $category->slug) }}">
                                                    {{ $category->getTranslation('name') }}
                                                </a>
                                                <span class="category-count">({{ $products_count ?? 0 }})</span>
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
                                                <a class="text-reset fs-14 fw-600 hov-text-primary"
                                                    href="{{ route('products.category', get_single_category($category->parent_id)->slug) }}">
                                                    <i class="las la-angle-left"></i>
                                                    {{ get_single_category($category->parent_id)->getTranslation('name') }}
                                                </a>
                                            </li>
                                        @endif

                                        <li class="list-group-item">
                                            <a class="text-reset fs-14 fw-600 hov-text-primary"
                                                href="{{ route('products.category', $category->slug) }}">
                                                <i class="las la-angle-left"></i>
                                                {{ $category->getTranslation('name') }}
                                            </a>
                                        </li>

                                        @foreach ($category->childrenCategories as $immediate_children_category)
                                            @php
                                                $products_count = \App\Models\Product::where('category_id', $immediate_children_category->id)->count();
                                            @endphp
                                            <li class="list-group-item d-flex justify-content-between align-items-center ml-4">
                                                <a class="text-reset fs-14 hov-text-primary"
                                                    href="{{ route('products.category', $immediate_children_category->slug) }}">
                                                    {{ $immediate_children_category->getTranslation('name') }}
                                                </a>
                                                <span class="category-count">({{ $products_count ?? 0 }})</span>
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>
                            </div>
                        </div>


                        {{-- <h5 class="mt-5">Size</h5>
                        <div class="d-flex size-circle mb-5">
                            <div class="size">S</div>
                            <div class="size m">M</div>
                            <div class="size l">L</div>
                            <div class="size xl">XL</div>
                        </div> --}}


                        <h5 class="mt-5">Price Range</h5>


                        <div class="range-slider mb-5">
                            <span class="rangeValues"></span>
                            <input value="100" min="100" max="100000" step="500" type="range">
                            <input value="100000" min="100" max="100000" step="500" type="range">

                        </div>

                        {{-- <h5 class="mt-5">Colors</h5>
                        <div class="color-selector mb-5">
                            <input type="radio" id="pink" name="color" checked>
                            <label for="pink">
                                <span class="color-dot" style="background-color: pink;"></span> Pink
                            </label>

                            <input type="radio" id="red" name="color">
                            <label for="red">
                                <span class="color-dot" style="background-color: red;"></span> Red
                            </label>

                            <input type="radio" id="green" name="color">
                            <label for="green">
                                <span class="color-dot" style="background-color: lightgreen;"></span> Green
                            </label>

                            <input type="radio" id="yellow" name="color">
                            <label for="yellow">
                                <span class="color-dot" style="background-color: gold;"></span> Yellow
                            </label>

                            <input type="radio" id="purple" name="color">
                            <label for="purple">
                                <span class="color-dot" style="background-color: purple;"></span> Purple
                            </label>

                            <input type="radio" id="black" name="color">
                            <label for="black">
                                <span class="color-dot" style="background-color: black;"></span> Black
                            </label>

                            <input type="radio" id="white" name="color">
                            <label for="white">
                                <span class="color-dot" style="background-color: beige;"></span> White
                            </label>
                        </div> --}}

                        <!-- Brands Section -->
                        <!-- Brands Section -->
                        @php
                            $brands = \App\Models\Brand::all();
                          @endphp
                        <h5 class="mt-3">Brands</h5>
                        <div class="bg-white mb-3">
                            <ul class="list-unstyled">
                                @foreach($brands as $brand)

                                    @php
                                        $products_count = \App\Models\Product::where('brand_id', $brand->id)->count();
                                    @endphp
                                    <li class="mb-2">
                                        <div class="form-check d-flex justify-content-between align-items-center">
                                            <div>
                                                <input class="form-check-input" type="checkbox" value="{{ $brand->id }}"
                                                    id="brand_{{ $brand->id }}">
                                                <label class="form-check-label" for="brand_{{ $brand->id }}">
                                                    {{ $brand->getTranslation('name') }}
                                                </label>
                                            </div>
                                            <span class="brand-count">({{ $products_count ?? 0 }})</span>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>



                    </aside>

                    {{-- <div class="col-xl-3">
                        <div class="aiz-filter-sidebar collapse-sidebar-wrap sidebar-xl sidebar-right z-1035">
                            <div class="overlay overlay-fixed dark c-pointer" data-toggle="class-toggle"
                                data-target=".aiz-filter-sidebar" data-same=".filter-sidebar-thumb"></div>
                            <div class="collapse-sidebar c-scrollbar-light text-left">
                                <div class="d-flex d-xl-none justify-content-between align-items-center pl-3 border-bottom">
                                    <h3 class="h6 mb-0 fw-600">{{ translate('Filters') }}</h3>
                                    <button type="button" class="btn btn-sm p-2 filter-sidebar-thumb"
                                        data-toggle="class-toggle" data-target=".aiz-filter-sidebar">
                                        <i class="las la-times la-2x"></i>
                                    </button>
                                </div>

                                <!-- Categories -->
                                <div class="bg-white border mb-3">
                                    <div class="fs-16 fw-700 p-3">
                                        <a href="#collapse_1"
                                            class="dropdown-toggle filter-section text-dark d-flex align-items-center justify-content-between"
                                            data-toggle="collapse">
                                            {{ translate('Categories')}}
                                        </a>
                                    </div>
                                    <div class="collapse show" id="collapse_1">
                                        <ul class="p-3 mb-0 list-unstyled">
                                            @if (!isset($category_id))
                                            @foreach ($categories as $category)
                                            <li class="mb-3 text-dark">
                                                <a class="text-reset fs-14 hov-text-primary"
                                                    href="{{ route('products.category', $category->slug) }}">
                                                    {{ $category->getTranslation('name') }}
                                                </a>
                                            </li>
                                            @endforeach
                                            @else
                                            <li class="mb-3">
                                                <a class="text-reset fs-14 fw-600 hov-text-primary"
                                                    href="{{ route('search') }}">
                                                    <i class="las la-angle-left"></i>
                                                    {{ translate('All Categories')}}
                                                </a>
                                            </li>

                                            @if ($category->parent_id != 0)
                                            <li class="mb-3">
                                                <a class="text-reset fs-14 fw-600 hov-text-primary"
                                                    href="{{ route('products.category', get_single_category($category->parent_id)->slug) }}">
                                                    <i class="las la-angle-left"></i>
                                                    {{ get_single_category($category->parent_id)->getTranslation('name') }}
                                                </a>
                                            </li>
                                            @endif
                                            <li class="mb-3">
                                                <a class="text-reset fs-14 fw-600 hov-text-primary"
                                                    href="{{ route('products.category', $category->slug) }}">
                                                    <i class="las la-angle-left"></i>
                                                    {{ $category->getTranslation('name') }}
                                                </a>
                                            </li>
                                            @foreach ($category->childrenCategories as $key => $immediate_children_category)
                                            <li class="ml-4 mb-3">
                                                <a class="text-reset fs-14 hov-text-primary"
                                                    href="{{ route('products.category', $immediate_children_category->slug) }}">
                                                    {{ $immediate_children_category->getTranslation('name') }}
                                                </a>
                                            </li>
                                            @endforeach
                                            @endif
                                        </ul>
                                    </div>
                                </div>

                                <!-- Price range -->
                                <div class="bg-white border mb-3">
                                    <div class="fs-16 fw-700 p-3">
                                        {{ translate('Price range')}}
                                    </div>
                                    <div class="p-3 mr-3">
                                        @php
                                        $product_count = get_products_count()
                                        @endphp
                                        <div class="aiz-range-slider">
                                            <div id="input-slider-range"
                                                data-range-value-min="@if($product_count < 1) 0 @else {{ get_product_min_unit_price() }} @endif"
                                                data-range-value-max="@if($product_count < 1) 0 @else {{ get_product_max_unit_price() }} @endif">
                                            </div>

                                            <div class="row mt-2">
                                                <div class="col-6">
                                                    <span class="range-slider-value value-low fs-14 fw-600 opacity-70" @if
                                                        (isset($min_price)) data-range-value-low="{{ $min_price }}"
                                                        @elseif($products->min('unit_price') > 0)
                                                        data-range-value-low="{{ $products->min('unit_price') }}"
                                                        @else
                                                        data-range-value-low="0"
                                                        @endif
                                                        id="input-slider-range-value-low"
                                                        ></span>
                                                </div>
                                                <div class="col-6 text-right">
                                                    <span class="range-slider-value value-high fs-14 fw-600 opacity-70" @if
                                                        (isset($max_price)) data-range-value-high="{{ $max_price }}"
                                                        @elseif($products->max('unit_price') > 0)
                                                        data-range-value-high="{{ $products->max('unit_price') }}"
                                                        @else
                                                        data-range-value-high="0"
                                                        @endif
                                                        id="input-slider-range-value-high"
                                                        ></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Hidden Items -->
                                    <input type="hidden" name="min_price" value="">
                                    <input type="hidden" name="max_price" value="">
                                </div>

                                <!-- Attributes -->
                                @foreach ($attributes as $attribute)
                                <div class="bg-white border mb-3">
                                    <div class="fs-16 fw-700 p-3">
                                        <a href="#"
                                            class="dropdown-toggle text-dark filter-section collapsed d-flex align-items-center justify-content-between"
                                            data-toggle="collapse"
                                            data-target="#collapse_{{ str_replace(' ', '_', $attribute->name) }}"
                                            style="white-space: normal;">
                                            {{ $attribute->getTranslation('name') }}
                                        </a>
                                    </div>
                                    @php
                                    $show = '';
                                    foreach ($attribute->attribute_values as $attribute_value){
                                    if(in_array($attribute_value->value, $selected_attribute_values)){
                                    $show = 'show';
                                    }
                                    }
                                    @endphp
                                    <div class="collapse {{ $show }}"
                                        id="collapse_{{ str_replace(' ', '_', $attribute->name) }}">
                                        <div class="p-3 aiz-checkbox-list">
                                            @foreach ($attribute->attribute_values as $attribute_value)
                                            <label class="aiz-checkbox mb-3">
                                                <input type="checkbox" name="selected_attribute_values[]"
                                                    value="{{ $attribute_value->value }}" @if
                                                    (in_array($attribute_value->value, $selected_attribute_values)) checked
                                                @endif
                                                onchange="filter()"
                                                >
                                                <span class="aiz-square-check"></span>
                                                <span class="fs-14 fw-400 text-dark">{{ $attribute_value->value }}</span>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @endforeach

                                <!-- Color -->
                                @if (get_setting('color_filter_activation'))
                                <div class="bg-white border mb-3">
                                    <div class="fs-16 fw-700 p-3">
                                        <a href="#"
                                            class="dropdown-toggle text-dark filter-section collapsed d-flex align-items-center justify-content-between"
                                            data-toggle="collapse" data-target="#collapse_color">
                                            {{ translate('Filter by color')}}
                                        </a>
                                    </div>
                                    @php
                                    $show = '';
                                    foreach ($colors as $key => $color){
                                    if(isset($selected_color) && $selected_color == $color->code){
                                    $show = 'show';
                                    }
                                    }
                                    @endphp
                                    <div class="collapse {{ $show }}" id="collapse_color">
                                        <div class="p-3 aiz-radio-inline">
                                            @foreach ($colors as $key => $color)
                                            <label class="aiz-megabox pl-0 mr-2" data-toggle="tooltip"
                                                data-title="{{ $color->name }}">
                                                <input type="radio" name="color" value="{{ $color->code }}"
                                                    onchange="filter()" @if(isset($selected_color) &&
                                                    $selected_color==$color->code) checked @endif
                                                >
                                                <span
                                                    class="aiz-megabox-elem rounded d-flex align-items-center justify-content-center p-1 mb-2">
                                                    <span class="size-30px d-inline-block rounded"
                                                        style="background: {{ $color->code }};"></span>
                                                </span>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div> --}}

                    <!-- Contents -->
                    <div class="col-xl-9">

                        <!-- Breadcrumb -->


                        <!-- Top Filters -->
                        <div class="text-left">
                            <div class="row gutters-5 flex-wrap align-items-center">
                                <div class="col-lg col-10">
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
                                <div class="col-2 col-lg-auto d-xl-none mb-lg-3 text-right">
                                    <button type="button" class="btn btn-icon p-0" data-toggle="class-toggle"
                                        data-target=".aiz-filter-sidebar">
                                        <i class="la la-filter la-2x"></i>
                                    </button>
                                </div>
                                {{-- <div class="col-6 col-lg-auto mb-3 w-lg-200px mr-xl-4 mr-lg-3">
                                    @if (Route::currentRouteName() != 'products.brand')
                                    <select class="form-control form-control-sm aiz-selectpicker rounded-0"
                                        data-live-search="true" name="brand" onchange="filter()">
                                        <option value="">{{ translate('Brands')}}</option>
                                        @foreach (get_all_brands() as $brand)
                                        <option value="{{ $brand->slug }}" @isset($brand_id) @if ($brand_id==$brand->id)
                                            selected @endif @endisset>{{ $brand->getTranslation('name') }}</option>
                                        @endforeach
                                    </select>
                                    @endif
                                </div> --}}
                                <div class="col-6 col-lg-auto mb-3 w-lg-200px">
                                    {{-- <select class="form-control form-control-sm aiz-selectpicker rounded-0"
                                        name="sort_by" onchange="filter()">
                                        <option value="">{{ translate('Sort by')}}</option>
                                        <option value="newest" @isset($sort_by) @if ($sort_by=='newest' ) selected @endif
                                            @endisset>{{ translate('Newest')}}</option>
                                        <option value="oldest" @isset($sort_by) @if ($sort_by=='oldest' ) selected @endif
                                            @endisset>{{ translate('Oldest')}}</option>
                                        <option value="price-asc" @isset($sort_by) @if ($sort_by=='price-asc' ) selected
                                            @endif @endisset>{{ translate('Price low to high')}}</option>
                                        <option value="price-desc" @isset($sort_by) @if ($sort_by=='price-desc' ) selected
                                            @endif @endisset>{{ translate('Price high to low')}}</option>
                                    </select> --}}
                                </div>
                            </div>
                        </div>

                        <!-- Products -->
                        <div class="">
                            <div
                                class="row gutters-16 row-cols-xxl-6 row-cols-xl-5 row-cols-lg-5 row-cols-md-4 row-cols-2 ">
                                @foreach ($products as $key => $new_product)

                                    @php
                                        $seller_id = $new_product->user_id ?? null;
                                        $seller_map = \App\Models\ProductSellerMap::where('product_id', $new_product->id)->where('seller_id', $seller_id)->where('source_seller_id', $seller_id)->first();
                                        $encrypted_skin = $seller_map->encrypted_hash ?? '';
                                        $product_url = url('/product/' . $new_product->slug . '/' . $encrypted_skin);
                                        $new_product->product_custom_url = $product_url;
                                        // dd($new_product);

                                    @endphp

                                    <div class="col">
                                        @include('frontend.' . get_setting('homepage_select') . '.partials.product_box_1', ['product' => $new_product])
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="aiz-pagination mt-4">
                            {{ $products->appends(request()->input())->links() }}
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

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
            displayElement.innerHTML = "Rs " + slide1 + " - Rs " + slide2;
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
@endsection