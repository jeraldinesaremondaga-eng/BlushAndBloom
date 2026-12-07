<?php
$standardCents = App\Shipping::quote('standard', $subtotal);
$expressCents = App\Shipping::quote('express', $subtotal);
$deliveryChoice = $this->old('delivery', 'standard');
$paymentChoice = $this->old('payment', (string) array_key_first(config('payment')));
$quotes = ['standard' => $standardCents, 'express' => $expressCents];
$selectedShipping = $quotes[$deliveryChoice] ?? $standardCents;

$phoneValue = $this->old('phone', '');
$phoneError = $this->error('phone');
$countryValue = $this->old('country', App\Currency::defaultCountry());
$countryError = $this->error('country');
$cityValue = $this->old('city', '');
$cityError = $this->error('city');
$postcodeValue = $this->old('postcode', '');
$postcodeError = $this->error('postcode');
$initialPhoneIso = strtolower(App\Currency::current()['country_code'] ?: 'ph');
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
        <form class="checkout__form" method="post" action="/checkout" data-checkout novalidate>
            <?= $this->csrfField() ?>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">1</span>Contact</legend>
                <div class="fields">
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'first_name', 'label' => 'First name', 'autocomplete' => 'given-name', 'maxlength' => 40, 'placeholder' => 'Jane']) ?>
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'last_name', 'label' => 'Last name', 'autocomplete' => 'family-name', 'maxlength' => 40, 'placeholder' => 'Doe']) ?>

                    <div class="field<?= $phoneError ? ' has-error' : '' ?>" data-phone-field>
                        <label for="co-phone">Phone</label>
                        <div class="phone-wrap" data-phone-wrap>
                            <button
                                class="phone-wrap__btn"
                                type="button"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                aria-label="Country calling code"
                                data-phone-trigger
                            >
                                <img class="flag-img" src="/images/flags/<?= e($initialPhoneIso) ?>.svg" alt="<?= e(strtoupper($initialPhoneIso)) ?>" data-phone-flag>
                                <span class="phone-wrap__dial" data-phone-dial><?= $initialPhoneIso === 'ph' ? '+63' : '+1' ?></span>
                                <svg class="phone-wrap__chev" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <input
                                id="co-phone"
                                name="phone"
                                type="tel"
                                required
                                autocomplete="tel"
                                maxlength="30"
                                placeholder="<?= $initialPhoneIso === 'ph' ? '+63 917 123 4567' : '+1 415 555 2671' ?>"
                                value="<?= e($phoneValue) ?>"
                                data-phone-input
                                <?= $phoneError ? 'aria-invalid="true" aria-describedby="co-phone-error"' : '' ?>
                            >
                            <div class="phone-menu" data-phone-menu hidden>
                                <input
                                    class="phone-menu__search"
                                    type="search"
                                    placeholder="Search country or +code…"
                                    aria-label="Search country calling code"
                                    data-phone-search
                                >
                                <ul class="phone-menu__list" role="listbox" aria-label="Country calling codes" data-phone-list></ul>
                            </div>
                        </div>
                        <p class="field__error" id="co-phone-error" data-error-for="phone"<?= $phoneError ? '' : ' hidden' ?>><?= e($phoneError ?? '') ?></p>
                    </div>

                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 120, 'placeholder' => 'you@gmail.com']) ?>
                </div>
            </fieldset>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">2</span>Delivery</legend>
                <div class="fields">
                    <?php $this->partial('field', ['prefix' => 'co', 'name' => 'address', 'label' => 'Street address', 'autocomplete' => 'street-address', 'maxlength' => 120, 'span' => 'field--full', 'placeholder' => 'House number, street, apartment or suite']) ?>

                    <div class="field field--full<?= $countryError ? ' has-error' : '' ?>" data-combobox="country">
                        <label for="co-country">Country</label>
                        <div class="combo">
                            <input
                                id="co-country"
                                name="country"
                                type="text"
                                required
                                autocomplete="off"
                                maxlength="80"
                                placeholder="Search and select a country"
                                value="<?= e($countryValue) ?>"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="co-country-list"
                                data-combo-input
                                <?= $countryError ? 'aria-invalid="true" aria-describedby="co-country-error"' : '' ?>
                            >
                            <button class="combo__toggle" type="button" tabindex="-1" aria-label="Toggle country list" data-combo-toggle>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <ul class="combo__list" id="co-country-list" role="listbox" data-combo-list hidden></ul>
                        </div>
                        <p class="field__error" id="co-country-error" data-error-for="country"<?= $countryError ? '' : ' hidden' ?>><?= e($countryError ?? '') ?></p>
                    </div>

                    <div class="field<?= $cityError ? ' has-error' : '' ?>" data-combobox="city">
                        <label for="co-city">City</label>
                        <div class="combo">
                            <input
                                id="co-city"
                                name="city"
                                type="text"
                                required
                                autocomplete="off"
                                maxlength="100"
                                placeholder="Search city"
                                value="<?= e($cityValue) ?>"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="co-city-list"
                                data-combo-input
                                <?= $cityError ? 'aria-invalid="true" aria-describedby="co-city-error"' : '' ?>
                            >
                            <button class="combo__toggle" type="button" tabindex="-1" aria-label="Toggle city list" data-combo-toggle>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <ul class="combo__list" id="co-city-list" role="listbox" data-combo-list hidden></ul>
                        </div>
                        <p class="field__error" id="co-city-error" data-error-for="city"<?= $cityError ? '' : ' hidden' ?>><?= e($cityError ?? '') ?></p>
                    </div>

                    <div class="field<?= $postcodeError ? ' has-error' : '' ?>" data-postcode-field>
                        <label for="co-postcode">
                            Postcode <span class="field__opt" data-postcode-opt hidden>optional</span>
                        </label>
                        <input
                            id="co-postcode"
                            name="postcode"
                            type="text"
                            required
                            autocomplete="postal-code"
                            maxlength="20"
                            placeholder="e.g. 10001"
                            value="<?= e($postcodeValue) ?>"
                            data-postcode-input
                            <?= $postcodeError ? 'aria-invalid="true" aria-describedby="co-postcode-error"' : '' ?>
                        >
                        <p class="field__error" id="co-postcode-error" data-error-for="postcode"<?= $postcodeError ? '' : ' hidden' ?>><?= e($postcodeError ?? '') ?></p>
                    </div>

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
                <div class="options options--payment" role="radiogroup" aria-label="Payment method">
                    <?php foreach (config('payment') as $key => $option): ?>
                        <label class="option option--payment">
                            <input type="radio" name="payment" value="<?= e($key) ?>"<?= $paymentChoice === $key ? ' checked' : '' ?>>
                            <span class="option__body">
                                <span class="option__title"><?= e($option['label']) ?></span>
                                <span class="option__note"><?= e($option['note']) ?></span>
                            </span>
                            <?php if (!empty($option['icon'])): ?>
                                <span class="option__logo<?= !empty($option['dark_logo']) ? ' option__logo--dark' : '' ?>" aria-hidden="true">
                                    <img src="<?= e($option['icon']) ?>" alt="" loading="lazy">
                                </span>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="panel__hint">Choose your preferred payment method. We confirm every order by email before dispatch.</p>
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

<div class="proc-overlay" data-processing-overlay hidden role="dialog" aria-modal="true" aria-labelledby="procTitle" aria-live="polite">
    <div class="proc-card">
        <div class="proc-card__mark" aria-hidden="true">
            <span class="proc-spinner"></span>
            <?php $this->partial('bloom-mark', ['class' => 'proc-bloom']) ?>
        </div>
        <h2 id="procTitle" class="proc-card__title" data-proc-heading>Processing your order</h2>
        <p class="proc-card__sub" data-proc-sub>Please keep this window open while we confirm everything.</p>
        <div class="proc-bar" aria-hidden="true">
            <span class="proc-bar__fill" data-proc-bar></span>
        </div>
        <ol class="proc-steps" data-proc-steps>
            <li data-proc-step="0">
                <span class="proc-step__icon" aria-hidden="true">1</span>
                <span class="proc-step__text">Validating contact &amp; delivery details</span>
            </li>
            <li data-proc-step="1">
                <span class="proc-step__icon" aria-hidden="true">2</span>
                <span class="proc-step__text" data-proc-pay-label>Authorizing payment method</span>
            </li>
            <li data-proc-step="2">
                <span class="proc-step__icon" aria-hidden="true">3</span>
                <span class="proc-step__text" data-proc-ship-label>Scheduling delivery dispatch</span>
            </li>
            <li data-proc-step="3">
                <span class="proc-step__icon" aria-hidden="true">4</span>
                <span class="proc-step__text">Generating order &amp; tracking number</span>
            </li>
        </ol>
    </div>
</div>
