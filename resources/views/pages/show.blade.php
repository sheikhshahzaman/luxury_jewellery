@extends('layouts.app')

@php
    $seo = [
        'title' => $page->title.' | '.\App\Support\Seo::brand(),
        'description' => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($page->html))), 155, ''),
        'canonical' => $page->url,
    ];
@endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('styles')
<link rel="stylesheet" href="{{ asset_v('css/posts.css') }}">
@endpush
@push('jsonld'){!! \App\Support\Seo::jsonLd([\App\Support\Seo::breadcrumbList([['Home', url('/')], [$page->title, $page->url]]), ['@type' => 'WebPage', 'name' => $page->title, 'url' => $page->url, 'dateModified' => $page->updated_at?->toIso8601String()]]) !!}@endpush

@section('content')
<div class="page-strip">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>{{ $page->title }}</div>
        <h1 class="display">{{ $page->title }}</h1>
    </div>
</div>
<section class="container" style="padding:48px 0 72px">
    <article class="post-body" style="max-width:780px;margin:0 auto">
        {!! $page->html !!}
    </article>
</section>
@endsection