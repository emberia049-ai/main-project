<?php

return [
    'features' => [
        'skin_trademark' => false,
        'show_industrial_depth' => false,
        'unverified_claims' => false,
        'locale_selector' => false,
        'currency_selector' => false,
    ],
    'hero' => [
        'eyebrow' => "Pakistan's connected marketplace",
        'title' => 'Discover.',
        'titleAccent' => 'Compare. Buy.',
        'lead' => 'Everything in one place—from everyday essentials to business supply. Shop verified sellers, compare offers, and buy with confidence.',
        'primaryCta' => 'Explore marketplace',
        'secondaryCta' => 'Sell on Bighouz',
    ],
    'how_it_works' => [
        'title' => 'How Bighouz works',
        'lead' => 'A simple path from browsing to a confident purchase.',
        'steps' => [
            [
                'icon' => 'fa-solid fa-magnifying-glass',
                'title' => 'Discover',
                'sub' => 'Search or browse categories from sellers across the marketplace.',
            ],
            [
                'icon' => 'fa-solid fa-code-compare',
                'title' => 'Compare',
                'sub' => 'Add items to your compare list and review them side by side.',
            ],
            [
                'icon' => 'fa-solid fa-bag-shopping',
                'title' => 'Buy',
                'sub' => 'Checkout online or send an inquiry for wholesale and special lines.',
            ],
        ],
    ],
    'trust_strip' => [
        'title' => 'Shop with confidence',
        'items' => [
            ['icon' => 'fa-solid fa-badge-check', 'title' => 'Verified sellers', 'sub' => 'Structured storefronts and listings'],
            ['icon' => 'fa-solid fa-rotate-left', 'title' => 'Clear policies', 'sub' => 'Returns and support in plain language'],
            ['icon' => 'fa-solid fa-lock', 'title' => 'Secure checkout', 'sub' => 'Protected paths for online orders'],
            ['icon' => 'fa-solid fa-headset', 'title' => 'Help when needed', 'sub' => 'Support links always in the shell'],
        ],
    ],
    'compare_hint' => [
        'title' => 'Compare before you buy',
        'lead' => 'Tap the compare icon on any product card, then open your list from the header to review side by side.',
        'cta' => 'Open compare list',
    ],
    'sections' => [
        'categories' => [
            'eyebrow' => 'Start browsing',
            'title' => 'Shop by category',
            'lead' => 'Jump into the departments shoppers browse most.',
        ],
        'featured' => [
            'eyebrow' => 'Curated for you',
            'title' => 'Featured products',
            'lead' => 'Hand-picked listings from across the marketplace—with compare and quick view on every card.',
        ],
        'popular' => [
            'eyebrow' => 'Trending now',
            'title' => "Today's popular picks",
            'lead' => 'Deals and listings buyers are viewing right now.',
        ],
    ],
    'benefits' => [
        ['icon' => 'fa-solid fa-sitemap', 'title' => 'Multiple commerce roles', 'sub' => 'Brands, sellers, stores & buyers'],
        ['icon' => 'fa-solid fa-network-wired', 'title' => 'Connected identity', 'sub' => 'Structured SKIN catalog'],
        ['icon' => 'fa-solid fa-layer-group', 'title' => 'Multi-tier commerce', 'sub' => 'Retail & wholesale paths'],
        ['icon' => 'fa-solid fa-chart-line', 'title' => 'Wider opportunities', 'sub' => 'More channels & customers'],
    ],
    'skin' => [
        'title' => 'Smarter product identity with SKIN',
        'lead' => 'Listings can carry structured lineage—who published them, how they map upstream, and how store pricing inherits commercial rules.',
        'bullets' => [
            'Structured product information',
            'Connected product lineage',
            'Multi-tier commerce readiness',
        ],
    ],
    'partner_roles' => [
        [
            'id' => 'brand',
            'title' => 'For brands',
            'lead' => 'Publish structured product lines and reach sellers on one mapped catalog.',
            'icon' => 'fa-solid fa-award',
            'route_key' => 'sellerJoin',
            'query' => ['role' => 'brand'],
        ],
        [
            'id' => 'seller',
            'title' => 'For sellers',
            'lead' => 'Import upstream catalogs, set pricing, and fulfill with transparent rules.',
            'icon' => 'fa-solid fa-store',
            'route_key' => 'sellerJoin',
            'query' => ['role' => 'seller'],
        ],
        [
            'id' => 'store',
            'title' => 'For stores',
            'lead' => 'Retail-ready storefronts with mapped inventory and buyer trust signals.',
            'icon' => 'fa-solid fa-shop',
            'route_key' => 'sellerJoin',
            'query' => ['role' => 'store'],
        ],
    ],
    'analytics_events' => [
        'home_view',
        'hero_cta_click',
        'category_tile_click',
        'partner_cta_click',
        'skin_learn_click',
        'featured_product_click',
        'brand_tile_click',
        'how_it_works_view',
        'compare_hint_click',
        'compare_header_click',
    ],
];