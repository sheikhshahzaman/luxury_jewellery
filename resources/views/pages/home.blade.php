@extends('layouts.app')

@php $seo = \App\Support\Seo::page('home'); @endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/home.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset_v('js/home.js') }}" defer></script>
@endpush

@section('content')
    @include('sections.hero')
    @include('sections.marquee')
    @include('sections.home-collections')
    @include('sections.home-gold-plated')
    @include('sections.bestsellers')

    {{-- Product sections: rings first and larger, then the other categories. --}}
    @include('sections.home-products', ['section' => $sections['rings'], 'feature' => true, 'anchor' => 'rings'])
    @include('sections.home-products', ['section' => $sections['silver-rings'], 'alt' => true])
    @include('sections.home-products', ['section' => $sections['pendants'], 'anchor' => 'pendants'])
    @include('sections.home-products', ['section' => $sections['necklaces'], 'alt' => true, 'anchor' => 'necklaces'])
    @include('sections.home-products', ['section' => $sections['earrings'], 'anchor' => 'earrings'])
    @include('sections.home-products', ['section' => $sections['silver'], 'alt' => true, 'anchor' => 'silver'])
    @include('sections.home-products', ['section' => $sections['gold-bars'], 'anchor' => 'gold-bars'])
    @include('sections.home-products', ['section' => $sections['silver-bars'], 'alt' => true, 'anchor' => 'silver-bars'])
    @include('sections.home-products', ['section' => $sections['diamond'], 'anchor' => 'diamond'])

    @include('sections.home-about')
    @include('sections.home-offer')
    @include('sections.home-trust')
    @include('sections.home-record')
    @include('sections.testimonials')
    @include('sections.home-seo')
    @include('sections.home-contact')
    @include('sections.newsletter')
@endsection
