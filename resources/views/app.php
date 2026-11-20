<?php
$pageTitle = data_get($page, 'props.pageTitle', config('app.name'));
$pageDescription = data_get($page, 'props.pageDescription');
$pageJson = json_encode($page, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
$locale = app()->getLocale();
$direction = in_array($locale, ['ar', 'fa', 'he', 'ur'], true) ? 'rtl' : 'ltr';
$canonicalUrl = url()->current();
$searchAction = route('search').'?keyword={search_term_string}';
$websiteSchema = json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => config('app.name'),
    'url' => url('/'),
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => $searchAction,
        'query-input' => 'required name=search_term_string',
    ],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
?>
<!doctype html>
<html lang="<?= e($locale) ?>" dir="<?= e($direction) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <script>window.dataLayer = window.dataLayer || [];</script>
    <?php if ($pageDescription): ?>
        <meta name="description" content="<?= e($pageDescription) ?>">
    <?php endif; ?>
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <?php if ($pageDescription): ?>
        <meta property="og:description" content="<?= e($pageDescription) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="website">
    <script type="application/ld+json"><?= $websiteSchema ?></script>
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-design-tokens.css?v=20261111.08')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-design-components.css?v=20261111.08')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-design-system.css?v=20261111.08')) ?>">
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/js/inertia.js']) ?>
    <!-- Prefetch shell before hydration; authoritative overrides ship in the Vue bundle after scoped layout CSS. -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-storefront-shell.css?v=20261111.08')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-home-marketplace.css?v=20261120.m7p1')) ?>">
    <style>
        :root {
            --bh-font-interface: 'Inter', system-ui, -apple-system, sans-serif !important;
            --bh-font-heading: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif !important;
            --bh-gradient-action: linear-gradient(135deg, #b00860 0%, #9a0754 52%, #742b70 100%) !important;
            --bh-gradient-action-hover: linear-gradient(135deg, #c40a6a 0%, #b00860 52%, #8d0648 100%) !important;
        }
        .bh-storefront-shell__primary-inner, .bh-primary-nav__inner, .bh-primary-nav__list, .bh-primary-nav__track { overflow: visible !important; scrollbar-width: none !important; -ms-overflow-style: none !important; }
        .bh-storefront-shell__primary-inner::-webkit-scrollbar, .bh-primary-nav__inner::-webkit-scrollbar, .bh-primary-nav__list::-webkit-scrollbar, .bh-primary-nav__track::-webkit-scrollbar { display: none !important; width: 0 !important; height: 0 !important; }
        .bh-header-search > .bh-header-search__lead { display: none !important; }

        /* Storefront Footer Edge-to-Edge Alignment (Prevents horizontal overflow and aligns children with .bh-container) */
        html, body { overflow-x: clip !important; }
        .bh-storefront-shell__footer,
        .bh-site-footer {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            border: none !important;
            background: transparent !important;
        }

        /* Mature & Premium Flat Fill Action Buttons (Diagonal Light-to-Dark Transition, Zero Glossy Overlay) */
        .btn-primary, .btn.btn-primary, .bh-btn--primary, .bh-action:not(.bh-action--secondary),
        .bh-header-search__submit, .bh-site-header .bh-nav-categories, .bh-nav-categories,
        .bh-nav-link--deals, .bh-mobile-search .bh-icon-button, .bh-homepage .bighouz-floating-cart-btn {
            background: var(--bh-gradient-action) !important;
            border: 1px solid rgba(130, 13, 68, 0.35) !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(130, 13, 68, 0.16) !important;
        }
        .btn-primary:hover, .btn.btn-primary:hover, .bh-btn--primary:hover, .bh-action:not(.bh-action--secondary):hover,
        .bh-header-search__submit:hover, .bh-site-header .bh-nav-categories:hover, .bh-nav-categories:hover,
        .bh-nav-link--deals:hover, .bh-mobile-search .bh-icon-button:hover, .bh-homepage .bighouz-floating-cart-btn:hover {
            background: var(--bh-gradient-action-hover) !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.10), 0 4px 8px rgba(130, 13, 68, 0.22) !important;
        }
        .btn-primary:active, .btn.btn-primary:active, .bh-btn--primary:active, .bh-action:not(.bh-action--secondary):active,
        .bh-header-search__submit:active, .bh-site-header .bh-nav-categories:active, .bh-nav-categories:active,
        .bh-nav-link--deals:active, .bh-mobile-search .bh-icon-button:active, .bh-homepage .bighouz-floating-cart-btn:active {
            transform: translateY(1px);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.14) !important;
        }

        /* Storefront shell v2 — global wins over scoped Vue (preview: precision industrial) */
        body.bh-homepage .bh-storefront-shell--v2 .bh-utility-bar,
        body.bh-homepage .bh-storefront-shell--v2.bh-storefront-shell__utility {
            background: #f6f2fb !important;
            border-bottom: 1px solid var(--bh-slate-200) !important;
        }
        body.bh-homepage .bh-storefront-shell--v2 .bh-primary-nav {
            background: var(--bh-primitive-precision-900, #001d4a) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.2) !important;
            min-height: 3rem !important;
        }
        body.bh-homepage .bh-primary-nav .bh-nav-link,
        body.bh-homepage .bh-primary-nav__list a {
            color: rgba(255, 255, 255, 0.94) !important;
            font-weight: 600 !important;
        }
        body.bh-homepage .bh-primary-nav .bh-nav-link:hover,
        body.bh-homepage .bh-primary-nav__list a:hover {
            color: var(--bh-primitive-cyan-accent, #00d1ff) !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }
        .bh-primary-nav .bh-nav-categories {
            color: #FFFFFF !important;
        }
        .bh-primary-nav .bh-nav-categories i {
            color: #FFFFFF !important;
        }
        .bh-primary-nav__actions {
            flex: 0 0 auto !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            margin-left: auto !important;
            z-index: 10 !important;
        }
        .bh-sticky-actions {
            flex: 0 0 auto !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            margin: 0 !important;
        }
    </style>
</head>
<body class="bh-inertia bh-homepage">
    <div id="app" data-page="<?= e($pageJson) ?>"></div>
</body>
</html>
