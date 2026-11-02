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
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-design-tokens.css?v=20261102.01')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-design-components.css?v=20261102.01')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/bighouz-design-system.css?v=20261102.01')) ?>">
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/js/inertia.js']) ?>
    <style>
        :root {
            --bh-font-interface: 'Inter', system-ui, -apple-system, sans-serif !important;
            --bh-font-heading: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif !important;
        }
        .bh-storefront-shell__primary-inner, .bh-primary-nav__inner, .bh-primary-nav__list, .bh-primary-nav__track { overflow: visible !important; scrollbar-width: none !important; -ms-overflow-style: none !important; }
        .bh-storefront-shell__primary-inner::-webkit-scrollbar, .bh-primary-nav__inner::-webkit-scrollbar, .bh-primary-nav__list::-webkit-scrollbar, .bh-primary-nav__track::-webkit-scrollbar { display: none !important; width: 0 !important; height: 0 !important; }
        .bh-header-search > .bh-header-search__lead { display: none !important; }
    </style>
</head>
<body class="bh-inertia bh-homepage">
    <div id="app" data-page="<?= e($pageJson) ?>"></div>
</body>
</html>
