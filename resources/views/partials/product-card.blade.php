<article class="card tone-{{ $product->category }}" data-id="{{ (int) $product->id }}" data-group="{{ category_group($product->category) }}" data-name="{{ strtolower($product->name . ' ' . category_label($product->category)) }}" data-price="{{ (int) $product->price_cents }}" data-sales="{{ (int) ($product->sales_count ?? 0) }}" data-popular="{{ (int) ($product->popularity_score ?? 0) }}" data-index="{{ (int) ($index ?? 0) }}">
    <a class="card__media art" href="{{ route('shop.show', ['slug' => $product->slug]) }}" tabindex="-1" aria-hidden="true">
        @include('partials.product-art', ['category' => $product->category])
        <img src="{{ $product->image_url }}" alt="" loading="lazy" onerror="this.remove()">
    </a>
    <div class="card__body">
        <div class="card__meta">
            <p class="card__type">{{ category_label($product->category) }}</p>
            @if (! empty($product->badge))
                <span class="product-tag product-tag--{{ $product->badge }}">{{ $product->badge === 'trending' ? 'Trending' : 'New' }}</span>
            @endif
        </div>
        <h3 class="card__name"><a href="{{ route('shop.show', ['slug' => $product->slug]) }}">{{ $product->name }}</a></h3>
        <p class="card__desc">{{ $product->description }}</p>
        <form class="card__foot" method="post" action="{{ route('cart.add') }}" data-add-form>
            @csrf
            <input type="hidden" name="product_id" value="{{ (int) $product->id }}">
            <input type="hidden" name="quantity" value="1">
            <span class="price">{{ money((int) $product->price_cents) }}</span>
            <button class="btn btn-bloom btn-sm" type="submit">Add to bag</button>
        </form>
    </div>
</article>
