@forelse ($inhouse_top_brands as $inhouse_top_brand)
    <div class="bh-leader-item">
        <div class="d-flex align-items-center">
            <div class="bh-leader-thumb mr-3">
                <img src="{{ uploaded_asset($inhouse_top_brand->logo) }}" alt="{{ translate('brand') }}"
                    class="h-100 img-fit lazyload" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
            </div>
            <div>
                @php
                    $lang = App::getLocale();
                    $brand = App\Models\BrandTranslation::where('brand_id', $inhouse_top_brand->id)
                        ->where('lang', $lang)
                        ->first();
                @endphp
                <div class="bh-leader-name text-truncate" style="max-width: 170px;">
                    {{ $brand ? $brand->name : translate('Not Found') }}
                </div>
                <div class="fs-11 text-muted">{{ translate('In-house Brand') }}</div>
            </div>
        </div>
        <div class="bh-leader-val">
            {{ single_price($inhouse_top_brand->total) }}
        </div>
    </div>
@empty
    <div class="bh-empty-state">
        <div class="bh-empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                <line x1="7" y1="7" x2="7.01" y2="7"></line>
            </svg>
        </div>
        <div class="bh-empty-title">{{ translate('No Sales Telemetry') }}</div>
        <p class="bh-empty-desc">{{ translate('Delivered customer orders will automatically rank top performing brands for this period.') }}</p>
        <a href="{{ route('brands.index') }}" class="bh-empty-btn">
            <i class="las la-certificate"></i>
            <span>{{ translate('Manage Brands') }}</span>
        </a>
    </div>
@endforelse
