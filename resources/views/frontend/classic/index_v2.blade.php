@extends('frontend.layouts.app')

@section('meta_title', get_setting('meta_title') ?: translate('Bighouz marketplace'))

@section('content')
@php
    $lang = get_system_language() ? get_system_language()->code : null;
    $sliders = get_slider_images(json_decode(get_setting('home_slider_images', null, $lang), true) ?: []);
    $flashDeal = get_featured_flash_deal();
@endphp

<main class="bh-page" id="main-content">
    <section class="bh-hero" aria-labelledby="home-hero-title">
        <div class="bh-container bh-hero__grid">
            <div>
                <span class="bh-hero__eyebrow"><i class="las la-shield-alt" aria-hidden="true"></i>{{ translate('A marketplace built for confident buying') }}</span>
                <h1 id="home-hero-title">{{ translate('Find the right product, seller and deal in one place.') }}</h1>
                <p class="bh-hero__lead">{{ translate('Explore trusted sellers, compare useful product details and move from discovery to enquiry or checkout without the clutter.') }}</p>
                <form class="bh-hero__search" action="{{ route('search') }}" method="GET" role="search">
                    <label class="sr-only" for="home-market-search">{{ translate('Search products and categories') }}</label>
                    <input id="home-market-search" name="keyword" type="search" autocomplete="off" placeholder="{{ translate('What are you looking for?') }}">
                    <button type="submit" aria-label="{{ translate('Search') }}"><i class="las la-search" aria-hidden="true"></i></button>
                </form>
                <div class="bh-hero__actions">
                    <a class="bh-btn bh-btn--primary" href="{{ route('categories.all') }}">{{ translate('Explore categories') }} <i class="las la-arrow-right" aria-hidden="true"></i></a>
                    <a class="bh-btn bh-btn--secondary" href="{{ route('sellers') }}">{{ translate('Meet our sellers') }}</a>
                </div>
            </div>
            <div class="bh-hero__media" aria-label="{{ translate('Marketplace highlights') }}">
                @if (count($sliders) > 0)
                    <div class="aiz-carousel dots-inside-bottom" data-autoplay="true" data-infinite="true" data-arrows="false">
                        @foreach ($sliders as $slider)
                            <div class="carousel-box"><img src="{{ $slider ? my_asset($slider->file_name) : static_asset('assets/img/placeholder-rect.jpg') }}" alt="{{ translate('Bighouz marketplace highlight') }}" width="760" height="620" @if (!$loop->first) loading="lazy" @else fetchpriority="high" @endif onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder-rect.jpg') }}';"></div>
                        @endforeach
                    </div>
                @else
                    <div class="bh-hero__fallback"><div><i class="las la-store" aria-hidden="true"></i><h2>{{ translate('One marketplace. More useful choices.') }}</h2></div></div>
                @endif
            </div>
        </div>
    </section>

    <section class="bh-trust" aria-label="{{ translate('Marketplace benefits') }}">
        <div class="bh-trust__item"><span class="bh-trust__icon"><i class="las la-store-alt" aria-hidden="true"></i></span><div><strong>{{ translate('Multi-seller choice') }}</strong><span>{{ translate('Compare offers in one journey') }}</span></div></div>
        <div class="bh-trust__item"><span class="bh-trust__icon"><i class="las la-search" aria-hidden="true"></i></span><div><strong>{{ translate('Faster discovery') }}</strong><span>{{ translate('Categories and search that guide') }}</span></div></div>
        <div class="bh-trust__item"><span class="bh-trust__icon"><i class="las la-comments" aria-hidden="true"></i></span><div><strong>{{ translate('Enquiry-ready') }}</strong><span>{{ translate('Ask before you commit') }}</span></div></div>
        <div class="bh-trust__item"><span class="bh-trust__icon"><i class="las la-headset" aria-hidden="true"></i></span><div><strong>{{ translate('Support when needed') }}</strong><span>{{ translate('Clear help throughout the journey') }}</span></div></div>
    </section>

    @if ($featured_categories->count() > 0)
        <section class="bh-section bh-section--white" aria-labelledby="featured-categories-title"><div class="bh-container">
            <div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Start broad') }}</p><h2 class="bh-title" id="featured-categories-title">{{ translate('Browse featured categories') }}</h2><p class="bh-copy">{{ translate('Move quickly into the product family that matches your need.') }}</p></div><a class="bh-section-head__link" href="{{ route('categories.all') }}">{{ translate('View all categories') }} <i class="las la-arrow-right" aria-hidden="true"></i></a></div>
            <div class="bh-category-grid">@foreach ($featured_categories->take(12) as $category)<a class="bh-card bh-category" href="{{ route('products.category', $category->slug) }}"><span class="bh-category__image"><img loading="lazy" width="240" height="240" src="{{ isset($category->bannerImage->file_name) ? my_asset($category->bannerImage->file_name) : static_asset('assets/img/placeholder.jpg') }}" alt=""></span><span class="bh-category__name">{{ $category->getTranslation('name') }}</span></a>@endforeach</div>
        </div></section>
    @endif

    @if ($flashDeal)
        @php $flashProducts = get_flash_deal_products($flashDeal->id); @endphp
        @if (count($flashProducts) > 0)
            <section class="bh-section" aria-labelledby="flash-sale-title"><div class="bh-container">
                <div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Limited-time value') }}</p><h2 class="bh-title" id="flash-sale-title">{{ translate('Flash sale') }}</h2><p class="bh-copy">{{ translate('Time-sensitive offers, presented clearly so you can decide quickly.') }}</p></div><a class="bh-section-head__link" href="{{ route('flash-deal-details', $flashDeal->slug) }}">{{ translate('See the full sale') }} <i class="las la-arrow-right" aria-hidden="true"></i></a></div>
                <div class="aiz-carousel sm-gutters-16 arrow-x-0" data-items="5" data-xl-items="4" data-lg-items="3" data-md-items="3" data-sm-items="2" data-xs-items="2" data-arrows="true" data-infinite="false">
                    @foreach ($flashProducts as $flashProduct) @if ($flashProduct->product && $flashProduct->product->published)<div class="carousel-box"><div class="bh-card">@include('frontend.'.get_setting('homepage_select').'.partials.product_box_1', ['product' => $flashProduct->product])</div></div>@endif @endforeach
                </div>
            </div></section>
        @endif
    @endif

    <section class="bh-section bh-section--white" aria-labelledby="featured-products-title"><div class="bh-container">
        <div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Curated now') }}</p><h2 class="bh-title" id="featured-products-title">{{ translate('Featured products') }}</h2><p class="bh-copy">{{ translate('A focused selection from across the marketplace.') }}</p></div><a class="bh-section-head__link" href="{{ route('search') }}">{{ translate('Explore products') }} <i class="las la-arrow-right" aria-hidden="true"></i></a></div>
        <div id="section_featured" class="bh-async-shell" aria-live="polite"></div>
    </div></section>

    <section class="bh-section" aria-labelledby="today-title"><div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Worth a look') }}</p><h2 class="bh-title" id="today-title">{{ translate("Today's deals") }}</h2></div></div><div id="todays_deal" class="bh-async-shell" aria-live="polite"></div></div></section>

    <section class="bh-section bh-section--white" aria-labelledby="best-selling-title"><div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Popular with buyers') }}</p><h2 class="bh-title" id="best-selling-title">{{ translate('Best-selling products') }}</h2></div></div><div id="section_best_selling" class="bh-async-shell" aria-live="polite"></div></div></section>

    <section class="bh-section" aria-labelledby="category-collections-title"><div class="bh-container"><div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Go deeper') }}</p><h2 class="bh-title" id="category-collections-title">{{ translate('Shop category collections') }}</h2></div></div><div id="section_home_categories" class="bh-async-shell" aria-live="polite"></div><div id="auction_products" aria-live="polite"></div></div></section>

    <section class="bh-section bh-section--white" aria-labelledby="marketplace-help-title"><div class="bh-container"><div class="bh-market-callout">
        <div><p class="bh-kicker">{{ translate('Not sure where to begin?') }}</p><h2 id="marketplace-help-title">{{ translate('Discover by category, seller or a specific search.') }}</h2><p>{{ translate('Use the route that fits your buying process. Browse broadly, inspect marketplace sellers, or search for an exact product need.') }}</p></div>
        <div class="bh-market-callout__actions"><a class="bh-btn bh-btn--primary" href="{{ route('search') }}">{{ translate('Search the marketplace') }}</a><a class="bh-btn bh-btn--secondary" href="{{ route('sellers') }}">{{ translate('Browse sellers') }}</a></div>
    </div></div></section>

    @if (get_setting('top_brands'))
        @php $brands = get_brands(json_decode(get_setting('top_brands'))); @endphp
        @if (count($brands) > 0)
            <section class="bh-section" aria-labelledby="brands-title"><div class="bh-container">
                <div class="bh-section-head"><div><p class="bh-kicker">{{ translate('Recognisable names') }}</p><h2 class="bh-title" id="brands-title">{{ translate('Brands on Bighouz') }}</h2></div><a class="bh-section-head__link" href="{{ route('brands.all') }}">{{ translate('View all brands') }} <i class="las la-arrow-right" aria-hidden="true"></i></a></div>
                <div class="bh-category-grid">@foreach ($brands as $brand)<a class="bh-card bh-category" href="{{ route('products.brand', $brand->slug) }}"><span class="bh-category__image"><img loading="lazy" width="240" height="240" src="{{ $brand->logo ? uploaded_asset($brand->logo) : static_asset('assets/img/placeholder.jpg') }}" alt=""></span><span class="bh-category__name">{{ $brand->getTranslation('name') }}</span></a>@endforeach</div>
            </div></section>
        @endif
    @endif
</main>
@endsection
