@forelse ($inhouse_top_categories as $inhouse_top_category)
    <div class="bh-leader-item">
        <div class="d-flex align-items-center">
            <div class="bh-leader-thumb mr-3">
                <img src="{{ uploaded_asset($inhouse_top_category->cover_image) }}" alt="{{ translate('category') }}" 
                    class="h-100 img-fit lazyload" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
            </div>
            <div>
                @php
                    $lang = App::getLocale();
                    $category = App\Models\CategoryTranslation::where('category_id', $inhouse_top_category->id)
                    ->where('lang', $lang)
                    ->first();
                @endphp
                <div class="bh-leader-name text-truncate" style="max-width: 170px;">
                    {{ $category ? $category->name : translate('Not Found') }}
                </div>
                <div class="fs-11 text-muted">{{ translate('In-house Category') }}</div>
            </div>
        </div>
        <div class="bh-leader-val">
            {{ single_price($inhouse_top_category->total) }}
        </div>
    </div>
@empty
    <div class="bh-empty-state">
        <div class="bh-empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
        </div>
        <div class="bh-empty-title">{{ translate('No Sales Telemetry') }}</div>
        <p class="bh-empty-desc">{{ translate('Delivered customer orders will automatically rank top performing categories for this period.') }}</p>
        <a href="{{ route('categories.index') }}" class="bh-empty-btn">
            <i class="las la-sitemap"></i>
            <span>{{ translate('Manage Categories') }}</span>
        </a>
    </div>
@endforelse
