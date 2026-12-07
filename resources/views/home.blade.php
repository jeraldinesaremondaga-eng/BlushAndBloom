@extends('layouts.app')

@section('content')
@php
    $byCategory = [];
    foreach ($products as $product) {
        $byCategory[$product->category] = $product;
    }
    $routine = [
        ['foundation', 'Warm a pump between your fingers, then press it in from the center of your face outward.'],
        ['blush', 'Smile, then sweep along the apples of your cheeks and back toward your temples.'],
        ['lighter', 'Tap onto the tops of your cheekbones and your brow bone. A little goes a long way.'],
        ['lipliner', 'Trace the outer edge of your lips, then fill in so your lipstick has something to hold onto.'],
        ['lipstick', 'Start at the center of your lips and build outward in thin layers.'],
    ];
@endphp
<section class="hero" data-hero>
    <div class="container hero__grid">
        <div class="hero__copy">
            <h1 class="hero__title">
                <span class="line"><span>Five essentials,</span></span>
                <span class="line"><span>worn all day.</span></span>
            </h1>
            <p class="hero__lede">Makeup and skincare for every day, from a first coat of foundation to the last swipe of lipstick. Start with the five essentials.</p>
            <div class="hero__cta">
                <a class="btn btn-bloom btn-lg" href="{{ route('shop.index') }}">Shop the collection</a>
                <a class="link-plain" href="#routine">See the routine</a>
            </div>
        </div>

        <ul class="shades" role="list" aria-label="The five essentials">
            @foreach ($products as $product)
                <li class="shades__item">
                    <a class="shade tone-{{ $product->category }}" href="{{ route('shop.show', ['slug' => $product->slug]) }}">
                        <span class="shade__arch">
                            @include('partials.hero-icon', ['category' => $product->category])
                        </span>
                        <span class="shade__name">{{ category_label($product->category) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="section" id="collection">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">The five essentials</h2>
            <a class="link-plain" href="{{ route('shop.index') }}">Shop all {{ (int) $total }} products</a>
        </div>
        <div class="collection" data-reveal>
            @foreach ($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>

<section class="section section--flush" id="categories">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">Shop by type</h2>
        </div>
        <ul class="tiles" role="list" data-reveal>
            @foreach ($tiles as $tile)
                <li>
                    <a class="tile" href="{{ route('shop.index', ['g' => $tile['group']]) }}">
                        <span class="tile__media art">
                            @include('partials.product-art', ['category' => 'foundation'])
                            <img src="{{ $tile['image'] }}" alt="" loading="lazy" onerror="this.remove()">
                        </span>
                        <span class="tile__name">{{ $tile['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="section section--tint" id="routine">
    <div class="container">
        <div class="section__head section__head--stack">
            <h2 class="section__title">Put it on in this order</h2>
            <p class="section__note">Base first, color next, lips last. Five steps and you are done.</p>
        </div>
        <ol class="routine" role="list">
            @foreach ($routine as $i => [$category, $how])
                @php $product = $byCategory[$category] ?? null; @endphp
                @continue($product === null)
                <li class="routine__step tone-{{ $category }}">
                    <span class="routine__num">{{ $i + 1 }}</span>
                    <h3 class="routine__name"><a href="{{ route('shop.show', ['slug' => $product->slug]) }}">{{ $product->name }}</a></h3>
                    <p>{{ $how }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-panel">
            <div>
                <h2 class="section__title">Not sure which shade is yours?</h2>
                <p>Tell us your skin tone and what you usually wear. We will suggest what to try first and reply within {{ config('shop.reply_time') }}.</p>
            </div>
            <a class="btn btn-ink btn-lg" href="{{ route('contact.show') }}">Ask us</a>
        </div>
    </div>
</section>
@endsection
