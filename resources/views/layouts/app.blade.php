<!DOCTYPE html>
<html lang="{{ trim($__env->yieldContent('html_lang')) ?: str_replace('_', '-', app()->getLocale()) }}" @if ($sw = service_worker_url()) data-sw="{{ $sw }}" @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Site ownership checks: Pinterest and Google Search Console --}}
    <meta name="p:domain_verify" content="f08a544bbb1482cc9eafb701c980ffc5"/>
    <meta name="google-site-verification" content="0Xc_HTiTU8ZVvB65-RfWmbfNUWXgoZgtrny9ARsGgaw" />
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    @php
        // Sections hold already-escaped text, so they are printed raw below.
        $seoTitle = trim($__env->yieldContent('title')) ?: e(setting('store_name', 'Lax Jewellers').' — Fine Jewelry');
        $seoDescription = trim($__env->yieldContent('meta_description')) ?: e(setting('store_tagline', 'Handcrafted fine jewelry in recycled 18k gold.'));
        $seoCanonical = trim($__env->yieldContent('canonical')) ?: e(\App\Support\Seo::canonical());
        $seoRobots = trim($__env->yieldContent('robots')) ?: \App\Support\Seo::robots();
        $seoImage = trim($__env->yieldContent('og_image'));
        // Values typed in the admin (Admin → SEO, or the SEO box on a product / category / article / page) win over generated ones.
        if ($override = \App\Support\SeoOverride::current()) {
            $seoTitle = isset($override['title']) ? e($override['title']) : $seoTitle;
            $seoDescription = isset($override['description']) ? e($override['description']) : $seoDescription;
            $seoCanonical = isset($override['canonical']) ? e($override['canonical']) : $seoCanonical;
            $seoRobots = $override['robots'] ?? $seoRobots;
        }
    @endphp
    <title>{!! $seoTitle !!}</title>
    <meta name="description" content="{!! $seoDescription !!}">
    <link rel="canonical" href="{!! $seoCanonical !!}">
    <meta name="robots" content="{{ $seoRobots }}">
    <meta property="og:site_name" content="{{ \App\Support\Seo::brand() }}">
    <meta property="og:type" content="{{ trim($__env->yieldContent('og_type')) ?: 'website' }}">
    <meta property="og:title" content="{!! $seoTitle !!}">
    <meta property="og:description" content="{!! $seoDescription !!}">
    <meta property="og:url" content="{!! $seoCanonical !!}">
    @stack('meta')
    @if ($seoImage !== '')
        <meta property="og:image" content="{!! $seoImage !!}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @stack('jsonld')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Marcellus&family=Jost:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset_v('css/eluxee.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/shop.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/experience.css') }}">
    @stack('styles')
    {{-- Early-download hints for the 3D chunks a page needs (see vite_chunks()). --}}
    @stack('preload')
</head>
<body>
    @include('partials.announcement')
    @include('partials.navbar')
    @include('partials.flash-public')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.whatsapp-chat')

    <script src="{{ asset_v('js/eluxee.js') }}" defer></script>
    {{-- 3D + motion layer (npm run build). The store works without it. --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/js/storefront.js')
    @endif
    @stack('scripts')
</body>
</html>
