@props([
    'title' => null,
    'description' => null,
    'keywords' => null,
    'image' => null,
    'url' => null,
    'type' => null,
])

@php
    $appName = config('app.name', 'DistoQA');
    $defaultTitle = config('seo.title', $appName);
    $defaultDescription = config('seo.description', '');
    $defaultKeywords = config('seo.keywords', '');
    $defaultImage = config('seo.image', asset('images/og-default.png'));
    $defaultType = config('seo.type', 'website');
    $author = config('seo.author', $appName);
    $locale = str_replace('-', '_', app()->getLocale());

    $pageTitle = trim((string) ($title ?? ''));
    if ($pageTitle === '') {
        $pageTitle = $defaultTitle;
    } elseif (!\Illuminate\Support\Str::contains($pageTitle, $appName)) {
        $pageTitle = $pageTitle.' | '.$appName;
    }

    $metaDescription = trim((string) ($description ?? $defaultDescription));
    $metaKeywords = trim((string) ($keywords ?? $defaultKeywords));
    $canonicalUrl = trim((string) ($url ?? url()->current()));
    $ogType = trim((string) ($type ?? $defaultType));
    $metaImage = trim((string) ($image ?? $defaultImage));

    if (!\Illuminate\Support\Str::startsWith($metaImage, ['http://', 'https://'])) {
        $metaImage = url($metaImage);
    }

    $seoJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $appName,
        'url' => config('app.url'),
        'description' => $metaDescription,
    ];
@endphp

<title>{{ $pageTitle }}</title>
<link rel="icon" type="image/png" href="{{ asset('images/logo-distoqa.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/logo-distoqa.png') }}">
<meta name="description" content="{{ $metaDescription }}">
<meta name="keywords" content="{{ $metaKeywords }}">
<meta name="author" content="{{ $author }}">
<meta name="robots" content="index, follow, max-image-preview:large">
<meta name="theme-color" content="#0f172a">
<link rel="canonical" href="{{ $canonicalUrl }}">

<meta property="og:locale" content="{{ $locale }}">
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:site_name" content="{{ $appName }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $metaImage }}">
<meta property="og:image:alt" content="{{ $pageTitle }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">
@if (filled(config('seo.twitter_site')))
    <meta name="twitter:site" content="{{ config('seo.twitter_site') }}">
@endif
@if (filled(config('seo.twitter_creator')))
    <meta name="twitter:creator" content="{{ config('seo.twitter_creator') }}">
@endif

<script type="application/ld+json">
{!! json_encode($seoJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
