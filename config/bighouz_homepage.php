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
        'eyebrow' => 'Connected Commerce for Everyone',
        'title' => 'One Platform.',
        'titleAccent' => 'Multiple Opportunities.',
        'lead' => 'Connecting brands, sellers, stores, and buyers through a smarter, more connected commerce ecosystem.',
        'primaryCta' => 'Explore Marketplace',
        'secondaryCta' => 'Become a Partner',
    ],
    'benefits' => [
        ['icon' => 'fa-solid fa-sitemap', 'title' => 'Multiple Commerce Roles', 'sub' => 'Brands, sellers, stores & buyers'],
        ['icon' => 'fa-solid fa-network-wired', 'title' => 'Connected Identity', 'sub' => 'Structured SKIN catalog'],
        ['icon' => 'fa-solid fa-layer-group', 'title' => 'Multi-Tier Commerce', 'sub' => 'Retail & wholesale paths'],
        ['icon' => 'fa-solid fa-chart-line', 'title' => 'Wider Business Opportunities', 'sub' => 'More channels & customers'],
    ],
    'skin' => [
        'title' => 'Smarter Product Identity with SKIN',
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
            'title' => 'For Brands',
            'lead' => 'Publish structured product lines and reach sellers on one mapped catalog.',
            'icon' => 'fa-solid fa-award',
            'route_key' => 'sellerJoin',
            'query' => ['role' => 'brand'],
        ],
        [
            'id' => 'seller',
            'title' => 'For Sellers',
            'lead' => 'Import upstream catalogs, set pricing, and fulfill with transparent rules.',
            'icon' => 'fa-solid fa-store',
            'route_key' => 'sellerJoin',
            'query' => ['role' => 'seller'],
        ],
        [
            'id' => 'store',
            'title' => 'For Stores',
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
    ],
];
