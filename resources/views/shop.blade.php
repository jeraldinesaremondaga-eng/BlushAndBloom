@extends('layouts.app')

@section('content')
<section class="page-head">
    <div class="container">
        <h1 class="page-head__title">Shop</h1>
        <p class="page-head__note">Makeup, skincare, tools and fragrance, all made to be worn every day.</p>
    </div>
</section>

<div class="container shoptools">
    <label class="search">
        <span class="visually-hidden">Search products</span>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg>
        <input type="search" placeholder="Search products" autocomplete="off" data-search>
    </label>
    <p class="results" role="status" data-results></p>
</div>

<section class="shopsort" aria-label="Sort products">
    <div class="container">
        <div class="shopsort__inner">
            <span class="shopsort__label" id="sort-label">Sort by</span>
            <div class="shopsort__options" role="group" aria-labelledby="sort-label" data-sort-options>
                <button class="sort-pill is-active" type="button" data-sort-btn="popular" aria-pressed="true">Popular</button>
                <button class="sort-pill" type="button" data-sort-btn="latest" aria-pressed="false">Latest</button>
                <button class="sort-pill" type="button" data-sort-btn="top-sales" aria-pressed="false">Top Sales</button>
                <button class="sort-pill" type="button" data-sort-price aria-pressed="false" aria-label="Sort by price" title="Sort by price">
                    <span>Price</span>
                    <span class="sort-pill__dir" aria-hidden="true">
                        <svg class="sort-pill__icon sort-pill__icon--both" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 6.5 8 3.5l3 3M5 9.5l3 3 3-3"/></svg>
                        <svg class="sort-pill__icon sort-pill__icon--asc" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 13V3M4.5 6.5 8 3l3.5 3.5"/></svg>
                        <svg class="sort-pill__icon sort-pill__icon--desc" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v10M4.5 9.5 8 13l3.5-3.5"/></svg>
                    </span>
                </button>
            </div>
        </div>
    </div>
</section>

<div data-shopbar-sentinel aria-hidden="true"></div>
<div class="shopbar" data-shopbar>
    <div class="container shopbar__inner">
        <div class="filters" role="group" aria-label="Filter by type" data-filters>
            <button class="chip is-active" type="button" data-filter="all" aria-pressed="true">All</button>
            @foreach ((array) config('shop.groups') as $slug => $label)
                <button class="chip" type="button" data-filter="{{ $slug }}" aria-pressed="false">{{ $label }}</button>
            @endforeach
        </div>
    </div>
</div>

<section class="section section--flush shop-results">
    <div class="container">
        <div class="grid" data-grid>
            @foreach ($products as $i => $product)
                @include('partials.product-card', ['product' => $product, 'index' => $i])
            @endforeach
        </div>
        <div class="empty" data-empty hidden>
            <p>Nothing matches that search.</p>
            <button class="btn btn-ink" type="button" data-clear>Clear filters</button>
        </div>
    </div>
</section>
@endsection
