<article class="card tone-<?= e($product['category']) ?>" data-group="<?= e(category_group($product['category'])) ?>" data-name="<?= e(strtolower($product['name'] . ' ' . category_label($product['category']))) ?>" data-price="<?= (int) $product['price_cents'] ?>" data-index="<?= (int) ($index ?? 0) ?>">
    <a class="card__media art" href="/shop/<?= e($product['slug']) ?>" tabindex="-1" aria-hidden="true">
        <?php $this->partial('product-art', ['category' => $product['category']]) ?>
        <img src="<?= e($product['image_url']) ?>" alt="" loading="lazy" onerror="this.remove()">
    </a>
    <div class="card__body">
        <p class="card__type"><?= e(category_label($product['category'])) ?></p>
        <h3 class="card__name"><a href="/shop/<?= e($product['slug']) ?>"><?= e($product['name']) ?></a></h3>
        <p class="card__desc"><?= e($product['description']) ?></p>
        <form class="card__foot" method="post" action="/cart/add" data-add-form>
            <?= $this->csrfField() ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="quantity" value="1">
            <span class="price"><?= e(money((int) $product['price_cents'])) ?></span>
            <button class="btn btn-bloom btn-sm" type="submit">Add to bag</button>
        </form>
    </div>
</article>
