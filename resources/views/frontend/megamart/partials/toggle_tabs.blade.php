<section class="container bh-product-section" aria-labelledby="new-arrivals-title">
    <div class="bh-product-section__head">
        <div>
            <p class="bh-kicker">Fresh in the marketplace</p>
            <h2 id="new-arrivals-title" class="bh-title">New arrivals</h2>
            <p class="bh-copy">Compare recently listed solar, power and electrical equipment.</p>
        </div>
        <a href="{{ route('search', ['sort_by' => 'newest']) }}" class="bh-section-head__link">View all products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div>
        <div id="newArrivals" class="tab-content">

            <div id="section_newest">
               {!!get_product_skeleton() !!}
            </div>
            
        </div>
        <div id="bestSellers" class="tab-content d-none">
            <!-- Featured Products -->
            <div id="section_featured">

            </div>
        </div>
        <div id="onSale" class="tab-content d-none">
            
        </div>
       
    </div>
</section>
