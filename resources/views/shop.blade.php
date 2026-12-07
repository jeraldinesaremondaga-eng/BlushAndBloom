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
    <label class="sort">
        <span class="visually-hidden">Sort by</span>
        <select data-sort>
            <option value="featured">Featured</option>
            <option value="price-asc">Price, low to high</option>
            <option value="price-desc">Price, high to low</option>
            <option value="name">Name, A to Z</option>
        </select>
    </label>
    <p class="results" role="status" data-results></p>
</div>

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
