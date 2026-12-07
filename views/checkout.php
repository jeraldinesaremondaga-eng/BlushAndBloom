<?php
$standardCents = App\Shipping::quote('standard', $subtotal);
$expressCents = App\Shipping::quote('express', $subtotal);
$deliveryChoice = $this->old('delivery', 'standard');
$paymentChoice = $this->old('payment', (string) array_key_first(config('payment')));
$quotes = ['standard' => $standardCents, 'express' => $expressCents];
$selectedShipping = $quotes[$deliveryChoice] ?? $standardCents;
?>
<section class="page-head page-head--compact">
    <div class="container">
        <ol class="steps" aria-label="Checkout progress">
            <li class="is-done">Bag</li>
            <li class="is-current" aria-current="step">Your details</li>
            <li>Order placed</li>
        </ol>
        <h1 class="page-head__title">Checkout</h1>
    </div>
</section>

<section class="section section--flush">
    <div class="container checkout">
        <form class="checkout__form" method="post" action="/checkout" data-checkout>
            <?= $this->csrfField() ?>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">1</span>Contact</legend>
                <div class="fields">
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'name', 'label' => 'Full name', 'autocomplete' => 'name', 'maxlength' => 80]) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 120]) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => false, 'autocomplete' => 'tel', 'maxlength' => 30]) ?>
                </div>
            </fieldset>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">2</span>Delivery</legend>
                <div class="fields">
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'address', 'label' => 'Street address', 'autocomplete' => 'street-address', 'maxlength' => 120, 'span' => 'field--full']) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'city', 'label' => 'City', 'autocomplete' => 'address-level2', 'maxlength' => 80]) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'postcode', 'label' => 'Postcode', 'autocomplete' => 'postal-code', 'maxlength' => 20]) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'country', 'label' => 'Country', 'default' => (string) config('default_country'), 'autocomplete' => 'country-name', 'maxlength' => 60, 'span' => 'field--full']) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'notes', 'label' => 'Delivery notes', 'type' => 'textarea', 'rows' => 3, 'required' => false, 'maxlength' => 300, 'span' => 'field--full']) ?>
                </div>

                <div class="options" role="radiogroup" aria-label="Delivery speed">
                    <?php foreach (config('shipping') as $key => $option): ?>
                        <?php $cents = $quotes[$key] ?? (int) $option['cents']; ?>
                        <label class="option">
                            <input type="radio" name="delivery" value="<?= e($key) ?>" data-cents="<?= $cents ?>" data-label="<?= e($option['label']) ?>"<?= $deliveryChoice === $key ? ' checked' : '' ?>>
                            <span class="option__body">
                                <span class="option__title"><?= e($option['label']) ?></span>
                                <span class="option__note"><?= e($option['eta']) ?></span>
                            </span>
                            <span class="option__price"><?= $cents === 0 ? 'Free' : e(money($cents)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if ($this->error('delivery')): ?><p class="field__error"><?= e($this->error('delivery')) ?></p><?php endif; ?>
            </fieldset>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">3</span>Payment</legend>
                <div class="options" role="radiogroup" aria-label="Payment method">
                    <?php foreach (config('payment') as $key => $option): ?>
                        <label class="option">
                            <input type="radio" name="payment" value="<?= e($key) ?>"<?= $paymentChoice === $key ? ' checked' : '' ?>>
                            <span class="option__body">
                                <span class="option__title"><?= e($option['label']) ?></span>
                                <span class="option__note"><?= e($option['note']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="panel__hint">You won't be charged online. We confirm every order by email first.</p>
                <?php if ($this->error('payment')): ?><p class="field__error"><?= e($this->error('payment')) ?></p><?php endif; ?>
            </fieldset>

            <button class="btn btn-bloom btn-lg checkout__submit" type="submit" data-submit>Place order</button>
        </form>

        <aside class="summary" aria-labelledby="summaryTitle">
            <div class="summary__head">
                <h2 id="summaryTitle">Your order</h2>
                <button class="link-plain" type="button" data-bag-open>Edit bag</button>
            </div>
            <ul class="summary__lines" role="list">
                <?php foreach ($lines as $line): ?>
                    <li class="summary__line tone-<?= e($line['product']['category']) ?>">
                        <span class="thumb art">
                            <img src="<?= e($line['product']['image_url']) ?>" alt="" onerror="this.remove()">
                            <span class="thumb__qty" aria-hidden="true"><?= (int) $line['quantity'] ?></span>
                        </span>
                        <span class="summary__name">
                            <?= e($line['product']['name']) ?>
                            <span class="visually-hidden">, quantity <?= (int) $line['quantity'] ?></span>
                        </span>
                        <span class="summary__price"><?= e(money($line['total_cents'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="totals">
                <div><dt>Subtotal</dt><dd data-subtotal data-cents="<?= $subtotal ?>"><?= e(money($subtotal)) ?></dd></div>
                <div><dt>Shipping</dt><dd data-shipping><?= $selectedShipping === 0 ? 'Free' : e(money($selectedShipping)) ?></dd></div>
                <div class="totals__grand"><dt>Total</dt><dd data-total><?= e(money($subtotal + $selectedShipping)) ?></dd></div>
            </dl>
        </aside>
    </div>
</section>
