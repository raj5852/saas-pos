@php
    $seoTitle = $seoTitle ?? (($title ?? config('app.name')).' — '.__('All-in-One POS'));
    $metaDescription = $metaDescription ?? __('POS software for shops in Bangladesh. Sales, stock, purchases, dues, IMEI, and reports. Up to 5,000 products. One plan, no per-seat fees.');
    $canonical = $canonical ?? url()->current();
    $ogImage = url('/images/logo.jpg');
    $ogLocale = app()->getLocale() === 'bn' ? 'bn_BD' : 'en_US';
    $jsonLd = $jsonLd ?? [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'ESolution Bd',
        'url' => 'https://esolutionbangla.com/',
        'brand' => [
            '@type' => 'Brand',
            'name' => config('app.name'),
        ],
    ];
@endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ $canonical }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="{{ $ogLocale }}">

    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <script type="application/ld+json">@json($jsonLd)</script>
