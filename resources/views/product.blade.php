@extends('layouts.app')

@section('content')
<section class="section section--flush product-page tone-{{ $product->category }}">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="{{ route('shop.index') }}">Shop</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('shop.index', ['g' => category_group($product->category)]) }}">{{ (string) config('shop.groups.' . category_group($product->category)) }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ category_label($product->category) }}</span>
        </nav>

        <div class="product">
            <div class="product__stage art">
                @include('partials.product-art', ['category' => $product->category])
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" onerror="this.remove()">
            </div>

            <div class="product__info">
                @if (! empty($product->badge))
                    <span class="product-tag product-tag--{{ $product->badge }}">{{ $product->badge === 'trending' ? 'Trending' : 'New' }}</span>
                @endif
                <h1 class="product__name">{{ $product->name }}</h1>
                <p class="product__price">{{ money((int) $product->price_cents) }}</p>
                <p class="product__desc">{{ $product->description }}</p>

                <form class="product__buy" method="post" action="{{ route('cart.add') }}" data-add-form>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ (int) $product->id }}">
                    <div class="qty" data-qty>
                        <button class="qty__btn" type="button" data-qty-dec aria-label="One fewer">&minus;</button>
                        <input class="qty__input" name="quantity" type="number" min="1" max="20" value="1" inputmode="numeric" aria-label="Quantity">
                        <button class="qty__btn" type="button" data-qty-inc aria-label="One more">+</button>
                    </div>
                    <button class="btn btn-bloom btn-lg" type="submit">Add to bag</button>
                </form>

                <ul class="facts" role="list">
                    <li>Standard delivery in {{ config('shop.shipping.standard.eta') }}, express in {{ config('shop.shipping.express.eta') }}.</li>
                    @if ((int) config('shop.free_shipping_over_cents') > 0)
                        <li>Free standard shipping on orders over {{ money((int) config('shop.free_shipping_over_cents')) }}.</li>
                    @endif
                    <li>Questions about this shade? <a href="{{ route('contact.show') }}">Write to us</a>.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">You might also like</h2>
            <a class="link-plain" href="{{ route('shop.index') }}">View all in the shop</a>
        </div>
        <div class="grid grid--3">
            @foreach ($related as $other)
                @include('partials.product-card', ['product' => $other])
            @endforeach
        </div>
    </div>
</section>
@endsection
