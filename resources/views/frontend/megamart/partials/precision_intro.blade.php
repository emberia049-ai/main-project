@php
    $discoveryCategories = \App\Models\Category::where('level', 0)->get();
    $inverterCategory = $discoveryCategories->first(fn ($category) => str_contains(strtolower($category->name), 'inverter'));
    $inverterUrl = $inverterCategory ? route('products.category', $inverterCategory->slug) : route('search', ['keyword' => 'inverter']);
@endphp
<div class="bh-discovery">
    <section class="bh-equipment-hero" aria-labelledby="bh-home-title">
        <div class="bh-equipment-hero__copy">
            <p class="bh-eyebrow">Solar · Energy · Electrical</p>
            <h1 id="bh-home-title">The right equipment<br>for <span>every project.</span></h1>
            <p class="bh-equipment-hero__lead">Explore solar panels, inverters, batteries and electrical equipment. Browse available brands, product details and seller offers in one place.</p>
            <div class="bh-equipment-hero__actions">
                <a href="{{ $inverterUrl }}" class="bh-action">Explore inverters <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                <a href="{{ route('categories.all') }}" class="bh-action bh-action--secondary">All categories</a>
            </div>
        </div>
        <div class="bh-equipment-hero__visual" role="img" aria-label="Solar installation with inverter and battery equipment">
            <img class="bh-equipment-hero__inverter" src="{{ static_asset('assets/img/precision/growatt_6kw.webp') }}" alt="" width="284" height="322">
            <img class="bh-equipment-hero__battery" src="{{ static_asset('assets/img/precision/huawei_battery.webp') }}" alt="" width="300" height="360">
        </div>
        <aside class="bh-equipment-guide" aria-label="Buying guidance">
            <a href="{{ route('brands.all') }}"><i class="fa-solid fa-globe" aria-hidden="true"></i><span><strong>Browse available brands</strong><small>See manufacturers listed in the marketplace</small></span></a>
            <a href="{{ route('search') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span><strong>Search by model</strong><small>Find listed equipment by name or model</small></span></a>
            <a href="{{ route('supportpolicy') }}"><i class="fa-regular fa-circle-question" aria-hidden="true"></i><span><strong>Buyer support</strong><small>Read help and purchase policies</small></span></a>
            <a href="{{ url('/track-order') }}"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><span><strong>Track your order</strong><small>Follow your delivery status</small></span></a>
        </aside>
    </section>
    <div class="bh-buying-strip">
        <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i><span><strong>Equipment choice</strong><small>Solar, storage & electrical</small></span></span>
        <span><i class="fa-regular fa-file-lines" aria-hidden="true"></i><span><strong>Product details</strong><small>Review listed specifications</small></span></span>
        <span><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><span><strong>Delivery details</strong><small>Confirm options with the seller</small></span></span>
        <span><i class="fa-solid fa-headset" aria-hidden="true"></i><span><strong>Buyer support</strong><small>Find help for your purchase</small></span></span>
    </div>
    <form class="bh-catalog-finder" action="{{ route('search') }}" method="GET" role="search" aria-label="Find equipment">
        <div class="bh-catalog-finder__intro"><i class="fa-solid fa-sliders" aria-hidden="true"></i><span><strong>Find the right equipment</strong><small>Search by category, model or specification</small></span></div>
        <label>Product category<select name="category_id"><option value="">All equipment</option>@foreach($discoveryCategories as $category)<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>@endforeach</select></label>
        <label class="bh-catalog-finder__query">Model or specification<input name="keyword" type="search" placeholder="e.g. 6kW hybrid inverter"></label>
        <button type="submit" class="bh-action">Find products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
    </form>
    @if($discoveryCategories->isNotEmpty())
    <section class="bh-family-section" aria-labelledby="marketplace-categories-title">
        <div class="bh-discovery-heading"><h2 id="marketplace-categories-title">Explore product categories</h2><a href="{{ route('categories.all') }}">View all categories <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
        <div class="bh-family-grid">
            @foreach($discoveryCategories->take(8) as $category)
            <a class="bh-family-tile" href="{{ route('products.category', $category->slug) }}">
                @if($category->icon)
                <img src="{{ uploaded_asset($category->icon) }}" width="56" height="56" alt="" loading="lazy" decoding="async">
                @else
                <span class="bh-family-tile__fallback" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span>
                @endif
                <span>{{ $category->getTranslation('name') }}</span>
            </a>
            @endforeach
        </div>
    </section>
    <section class="bh-application-section" aria-labelledby="bh-applications-title">
        <div class="bh-discovery-heading"><h2 id="bh-applications-title">Find equipment for your application</h2><a href="{{ route('search') }}">Explore equipment <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
        <div class="bh-application-grid">
            <a class="bh-application bh-application--home" href="{{ route('search', ['keyword' => 'hybrid inverter']) }}"><i class="fa-solid fa-house" aria-hidden="true"></i><span><strong>Home solar & backup</strong><small>Explore inverters and storage<br>for your home.</small><b>Browse equipment →</b></span></a>
            <a class="bh-application bh-application--commercial" href="{{ route('search', ['keyword' => 'solar']) }}"><i class="fa-regular fa-building" aria-hidden="true"></i><span><strong>Commercial energy</strong><small>Solar equipment for shops,<br>offices and facilities.</small><b>Browse equipment →</b></span></a>
            <a class="bh-application bh-application--industrial" href="{{ route('search', ['keyword' => 'electrical']) }}"><i class="fa-solid fa-industry" aria-hidden="true"></i><span><strong>Industrial & electrical</strong><small>Explore components for<br>your next installation.</small><b>Browse equipment →</b></span></a>
        </div>
    </section>
    @endif
</div>
