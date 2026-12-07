@extends('layouts.app')

@section('content')
@php
    $deliveryChoice = old('delivery', 'standard');
    $paymentChoice = old('payment', (string) array_key_first((array) config('shop.payment')));
    $quotes = ['standard' => $standardCents, 'express' => $expressCents];
    $selectedShipping = $quotes[$deliveryChoice] ?? $standardCents;

    $phoneValue = old('phone', '');
    $phoneError = $errors->first('phone');
    $countryValue = old('country', $defaultCountry);
    $countryError = $errors->first('country');
    $cityValue = old('city', '');
    $cityError = $errors->first('city');
    $postcodeValue = old('postcode', '');
    $postcodeError = $errors->first('postcode');
@endphp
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
        <form class="checkout__form" method="post" action="{{ route('checkout.place') }}" data-checkout novalidate>
            @csrf

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">1</span>Contact</legend>
                <div class="fields">
                    @include('partials.field', ['prefix' => 'co', 'name' => 'first_name', 'label' => 'First name', 'autocomplete' => 'given-name', 'maxlength' => 40, 'placeholder' => 'Jane'])
                    @include('partials.field', ['prefix' => 'co', 'name' => 'last_name', 'label' => 'Last name', 'autocomplete' => 'family-name', 'maxlength' => 40, 'placeholder' => 'Doe'])

                    <div class="field{{ $phoneError ? ' has-error' : '' }}" data-phone-field>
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
                                <img class="flag-img" src="/images/flags/{{ $initialPhoneIso }}.svg" alt="{{ strtoupper($initialPhoneIso) }}" data-phone-flag>
                                <span class="phone-wrap__dial" data-phone-dial>{{ $initialPhoneIso === 'ph' ? '+63' : '+1' }}</span>
                                <svg class="phone-wrap__chev" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <input
                                id="co-phone"
                                name="phone"
                                type="tel"
                                required
                                autocomplete="tel"
                                maxlength="30"
                                placeholder="{{ $initialPhoneIso === 'ph' ? '+63 917 123 4567' : '+1 415 555 2671' }}"
                                value="{{ $phoneValue }}"
                                data-phone-input
                                @if ($phoneError) aria-invalid="true" aria-describedby="co-phone-error" @endif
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
                        <p class="field__error" id="co-phone-error" data-error-for="phone"@if (! $phoneError) hidden @endif>{{ $phoneError }}</p>
                    </div>

                    @include('partials.field', ['prefix' => 'co', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 120, 'placeholder' => 'you@gmail.com'])
                </div>
            </fieldset>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">2</span>Delivery</legend>
                <div class="fields">
                    @include('partials.field', ['prefix' => 'co', 'name' => 'address', 'label' => 'Street address', 'autocomplete' => 'street-address', 'maxlength' => 120, 'span' => 'field--full', 'placeholder' => 'House number, street, apartment or suite'])

                    <div class="field field--full{{ $countryError ? ' has-error' : '' }}" data-combobox="country">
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
                                value="{{ $countryValue }}"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="co-country-list"
                                data-combo-input
                                @if ($countryError) aria-invalid="true" aria-describedby="co-country-error" @endif
                            >
                            <button class="combo__toggle" type="button" tabindex="-1" aria-label="Toggle country list" data-combo-toggle>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <ul class="combo__list" id="co-country-list" role="listbox" data-combo-list hidden></ul>
                        </div>
                        <p class="field__error" id="co-country-error" data-error-for="country"@if (! $countryError) hidden @endif>{{ $countryError }}</p>
                    </div>

                    <div class="field{{ $cityError ? ' has-error' : '' }}" data-combobox="city">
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
                                value="{{ $cityValue }}"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="co-city-list"
                                data-combo-input
                                @if ($cityError) aria-invalid="true" aria-describedby="co-city-error" @endif
                            >
                            <button class="combo__toggle" type="button" tabindex="-1" aria-label="Toggle city list" data-combo-toggle>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <ul class="combo__list" id="co-city-list" role="listbox" data-combo-list hidden></ul>
                        </div>
                        <p class="field__error" id="co-city-error" data-error-for="city"@if (! $cityError) hidden @endif>{{ $cityError }}</p>
                    </div>

                    <div class="field{{ $postcodeError ? ' has-error' : '' }}" data-postcode-field>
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
                            value="{{ $postcodeValue }}"
                            data-postcode-input
                            @if ($postcodeError) aria-invalid="true" aria-describedby="co-postcode-error" @endif
                        >
                        <p class="field__error" id="co-postcode-error" data-error-for="postcode"@if (! $postcodeError) hidden @endif>{{ $postcodeError }}</p>
                    </div>

                    @include('partials.field', ['prefix' => 'co', 'name' => 'notes', 'label' => 'Delivery notes', 'type' => 'textarea', 'rows' => 3, 'required' => false, 'maxlength' => 300, 'span' => 'field--full'])
                </div>

                <div class="options" role="radiogroup" aria-label="Delivery speed">
                    @foreach ((array) config('shop.shipping') as $key => $option)
                        @php $cents = $quotes[$key] ?? (int) $option['cents']; @endphp
                        <label class="option">
                            <input type="radio" name="delivery" value="{{ $key }}" data-cents="{{ $cents }}" data-label="{{ $option['label'] }}" @checked($deliveryChoice === $key)>
                            <span class="option__body">
                                <span class="option__title">{{ $option['label'] }}</span>
                                <span class="option__note">{{ $option['eta'] }}</span>
                            </span>
                            <span class="option__price">{{ $cents === 0 ? 'Free' : money($cents) }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($errors->has('delivery'))
                    <p class="field__error">{{ $errors->first('delivery') }}</p>
                @endif
            </fieldset>

            <fieldset class="panel">
                <legend class="panel__title"><span class="panel__num">3</span>Payment</legend>
                <div class="options options--payment" role="radiogroup" aria-label="Payment method">
                    @foreach ((array) config('shop.payment') as $key => $option)
                        <label class="option option--payment">
                            <input type="radio" name="payment" value="{{ $key }}" @checked($paymentChoice === $key)>
                            <span class="option__body">
                                <span class="option__title">{{ $option['label'] }}</span>
                                <span class="option__note">{{ $option['note'] }}</span>
                            </span>
                            @if (! empty($option['icon']))
                                <span class="option__logo{{ ! empty($option['dark_logo']) ? ' option__logo--dark' : '' }}" aria-hidden="true">
                                    <img src="{{ $option['icon'] }}" alt="" loading="lazy">
                                </span>
                            @endif
                        </label>
                    @endforeach
                </div>
                <p class="panel__hint">Choose your preferred payment method. We confirm every order by email before dispatch.</p>
                @if ($errors->has('payment'))
                    <p class="field__error">{{ $errors->first('payment') }}</p>
                @endif

                @php
                    $cardNameError = $errors->first('card_name');
                    $cardNumberError = $errors->first('card_number');
                    $cardExpiryError = $errors->first('card_expiry');
                    $cardCvcError = $errors->first('card_cvc');
                    $showCard = $paymentChoice === 'card';
                @endphp
                <div class="card-panel" data-card-panel @if (! $showCard) hidden @endif>
                    <div class="card-panel__head">
                        <span class="card-panel__title">Card details</span>
                        <div class="card-brands" aria-hidden="true" data-card-brands>
                            <span class="card-brand-pill" data-brand-pill="visa"><img src="/images/payment/visa.svg" alt="Visa"></span>
                            <span class="card-brand-pill" data-brand-pill="mastercard"><img src="/images/payment/mastercard.svg" alt="Mastercard"></span>
                            <span class="card-brand-pill" data-brand-pill="american-express"><img src="/images/payment/amex.svg" alt="American Express"></span>
                            <span class="card-brand-pill" data-brand-pill="discover"><img src="/images/payment/discover.svg" alt="Discover"></span>
                            <span class="card-brand-pill" data-brand-pill="jcb"><img src="/images/payment/jcb.svg" alt="JCB"></span>
                        </div>
                    </div>

                    <div class="fields">
                        <div class="field field--full{{ $cardNameError ? ' has-error' : '' }}">
                            <label for="co-card-name">Name on card</label>
                            <input
                                id="co-card-name"
                                name="card_name"
                                type="text"
                                autocomplete="cc-name"
                                maxlength="80"
                                placeholder="e.g. Jane Doe"
                                value="{{ old('card_name', '') }}"
                                data-card-name
                                @if ($showCard) required @endif
                                @if ($cardNameError) aria-invalid="true" aria-describedby="co-card-name-error" @endif
                            >
                            <p class="field__error" id="co-card-name-error" data-error-for="card_name"@if (! $cardNameError) hidden @endif>{{ $cardNameError }}</p>
                        </div>

                        <div class="field field--full{{ $cardNumberError ? ' has-error' : '' }}">
                            <label for="co-card-number">Card number</label>
                            <div class="card-input">
                                <input
                                    id="co-card-number"
                                    name="card_number"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="cc-number"
                                    maxlength="23"
                                    placeholder="1234 5678 9012 3456"
                                    data-card-number
                                    @if ($showCard) required @endif
                                    @if ($cardNumberError) aria-invalid="true" aria-describedby="co-card-number-error" @endif
                                >
                                <span class="card-input__brand" data-card-brand aria-live="polite">
                                    <svg viewBox="0 0 28 20" width="28" height="20" fill="none" aria-hidden="true"><rect x="1" y="1" width="26" height="18" rx="3" stroke="currentColor" stroke-width="1.5"/><path d="M1 7h26" stroke="currentColor" stroke-width="1.5"/><path d="M5 14h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                                </span>
                            </div>
                            <p class="field__error" id="co-card-number-error" data-error-for="card_number"@if (! $cardNumberError) hidden @endif>{{ $cardNumberError }}</p>
                        </div>

                        <div class="field{{ $cardExpiryError ? ' has-error' : '' }}">
                            <label for="co-card-expiry">Expiry date</label>
                            <input
                                id="co-card-expiry"
                                name="card_expiry"
                                type="text"
                                inputmode="numeric"
                                autocomplete="cc-exp"
                                maxlength="7"
                                placeholder="MM / YY"
                                data-card-expiry
                                @if ($showCard) required @endif
                                @if ($cardExpiryError) aria-invalid="true" aria-describedby="co-card-expiry-error" @endif
                            >
                            <p class="field__error" id="co-card-expiry-error" data-error-for="card_expiry"@if (! $cardExpiryError) hidden @endif>{{ $cardExpiryError }}</p>
                        </div>

                        <div class="field{{ $cardCvcError ? ' has-error' : '' }}">
                            <label for="co-card-cvc" data-card-cvc-label>CVC</label>
                            <input
                                id="co-card-cvc"
                                name="card_cvc"
                                type="text"
                                inputmode="numeric"
                                autocomplete="cc-csc"
                                maxlength="4"
                                placeholder="123"
                                data-card-cvc
                                @if ($showCard) required @endif
                                @if ($cardCvcError) aria-invalid="true" aria-describedby="co-card-cvc-error" @endif
                            >
                            <p class="field__error" id="co-card-cvc-error" data-error-for="card_cvc"@if (! $cardCvcError) hidden @endif>{{ $cardCvcError }}</p>
                        </div>
                    </div>
                </div>
            </fieldset>

            <button class="btn btn-bloom btn-lg checkout__submit" type="submit" data-submit>Place order</button>
        </form>

        <aside class="summary" aria-labelledby="summaryTitle">
            <div class="summary__head">
                <h2 id="summaryTitle">Your order</h2>
                <button class="link-plain" type="button" data-bag-open>Edit bag</button>
            </div>
            <ul class="summary__lines" role="list">
                @foreach ($lines as $line)
                    <li class="summary__line tone-{{ $line['product']->category }}">
                        <span class="thumb art">
                            <img src="{{ $line['product']->image_url }}" alt="" onerror="this.remove()">
                            <span class="thumb__qty" aria-hidden="true">{{ (int) $line['quantity'] }}</span>
                        </span>
                        <span class="summary__name">
                            {{ $line['product']->name }}
                            <span class="visually-hidden">, quantity {{ (int) $line['quantity'] }}</span>
                        </span>
                        <span class="summary__price">{{ money($line['total_cents']) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="totals">
                <div><dt>Subtotal</dt><dd data-subtotal data-cents="{{ $subtotal }}">{{ money($subtotal) }}</dd></div>
                <div><dt>Shipping</dt><dd data-shipping>{{ $selectedShipping === 0 ? 'Free' : money($selectedShipping) }}</dd></div>
                <div class="totals__grand"><dt>Total</dt><dd data-total>{{ money($subtotal + $selectedShipping) }}</dd></div>
            </dl>
        </aside>
    </div>
</section>

<div class="proc-overlay" data-processing-overlay hidden role="dialog" aria-modal="true" aria-labelledby="procTitle" aria-live="polite">
    <div class="proc-card">
        <div class="proc-card__mark" aria-hidden="true">
            <span class="proc-spinner"></span>
            @include('partials.bloom-mark', ['class' => 'proc-bloom'])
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
@endsection
