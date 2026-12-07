<section class="section section--flush product-page tone-<?= e($product['category']) ?>">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="/shop">Shop</a>
            <span aria-hidden="true">/</span>
            <a href="/shop?g=<?= e(category_group($product['category'])) ?>"><?= e((string) config('groups.' . category_group($product['category']))) ?></a>
            <span aria-hidden="true">/</span>
            <span><?= e(category_label($product['category'])) ?></span>
        </nav>

        <div class="product">
            <div class="product__stage art">
                <?php $this->partial('product-art', ['category' => $product['category']]) ?>
                <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" onerror="this.remove()">
            </div>

            <div class="product__info">
                <h1 class="product__name"><?= e($product['name']) ?></h1>
                <p class="product__price"><?= e(money((int) $product['price_cents'])) ?></p>
                <p class="product__desc"><?= e($product['description']) ?></p>

                <form class="product__buy" method="post" action="/cart/add" data-add-form>
                    <?= $this->csrfField() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <div class="qty" data-qty>
                        <button class="qty__btn" type="button" data-qty-dec aria-label="One fewer">&minus;</button>
                        <input class="qty__input" name="quantity" type="number" min="1" max="20" value="1" inputmode="numeric" aria-label="Quantity">
                        <button class="qty__btn" type="button" data-qty-inc aria-label="One more">+</button>
                    </div>
                    <button class="btn btn-bloom btn-lg" type="submit">Add to bag</button>
                </form>

                <ul class="facts" role="list">
                    <li>Standard delivery in <?= e(config('shipping.standard.eta')) ?>, express in <?= e(config('shipping.express.eta')) ?>.</li>
                    <?php if ((int) config('free_shipping_over_cents') > 0): ?>
                        <li>Free standard shipping on orders over <?= e(money((int) config('free_shipping_over_cents'))) ?>.</li>
                    <?php endif; ?>
                    <li>Questions about this shade? <a href="/contact">Write to us</a>.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">You might also like</h2>
            <a class="link-plain" href="/shop">View all in the shop</a>
        </div>
        <div class="grid grid--3">
            <?php foreach ($related as $other): ?>
                <?php $this->partial('product-card', ['product' => $other]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
