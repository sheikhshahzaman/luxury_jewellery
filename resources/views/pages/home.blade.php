@extends('layouts.app')

@php $seo = \App\Support\Seo::page('home'); @endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush

@push('preload')
    {{-- The opening film is above the fold: fetch its player alongside the page. --}}
    @foreach (vite_chunks('resources/js/hero-frames.js') as $url)
        <link rel="modulepreload" href="{{ $url }}">
    @endforeach
@endpush

@section('content')
    @include('sections.story')
    @include('sections.marquee')
    @include('sections.categories')
    @include('sections.bestsellers')
    @include('sections.banner')
    @include('sections.values')
    @include('sections.editorial')
    @include('sections.testimonials')
    @include('sections.gallery')
    @include('partials.seo-content')
    @include('sections.newsletter')
@endsection
