@extends('layouts.app')

@section('content')
@php
    $faq = [
        ['How do I choose a shade?', 'Tell us your skin tone and what you usually wear, and we will suggest where to start. Use the form on this page.'],
        ['How long does delivery take?', 'Standard delivery takes ' . config('shop.shipping.standard.eta') . ' and express takes ' . config('shop.shipping.express.eta') . '.'
            . ((int) config('shop.free_shipping_over_cents') > 0 ? ' Standard shipping is free on orders over ' . money((int) config('shop.free_shipping_over_cents')) . '.' : '')],
        ['How do I pay?', 'At checkout you can choose from ' . implode(', ', array_column((array) config('shop.payment'), 'label')) . '. We confirm every order by email.'],
        ['Can I change or cancel an order?', 'Yes, until it ships. Write to us with your order number as soon as you can.'],
    ];
    $chosenTopic = old('topic', ($prefill['topic'] ?? '') !== '' ? $prefill['topic'] : 'general');
    $topicError = $errors->first('topic');
@endphp
<section class="page-head">
    <div class="container">
        <h1 class="page-head__title">Contact us</h1>
        <p class="page-head__note">Questions about a shade, an order or wholesale? Send us a note and we'll reply within {{ config('shop.reply_time') }}.</p>
    </div>
</section>

<section class="section section--flush">
    <div class="container contact">
        <div class="contact__side">
            <dl class="contact__list">
                <div>
                    <dt>Email</dt>
                    <dd><a href="mailto:{{ config('shop.email') }}">{{ config('shop.email') }}</a></dd>
                </div>
                @if (config('shop.phone'))
                    <div>
                        <dt>Phone</dt>
                        <dd><a href="tel:{{ preg_replace('#\s+#', '', (string) config('shop.phone')) }}">{{ config('shop.phone') }}</a></dd>
                    </div>
                @endif
                <div>
                    <dt>Hours</dt>
                    <dd>{{ config('shop.hours') }}</dd>
                </div>
            </dl>

            <div class="faq" id="faq">
                <h2 class="faq__title">Quick answers</h2>
                @foreach ($faq as [$question, $answer])
                    <details>
                        <summary>{{ $question }}</summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>

        <div class="contact__form panel" id="write">
            @if ($sent)
                <div class="sent" role="status" data-sent>
                    @include('partials.bloom-mark', ['class' => 'sent__mark'])
                    <h2 class="sent__title">Message received, {{ $sentName }}.</h2>
                    <p>We'll reply within {{ config('shop.reply_time') }}.</p>
                    <a class="btn btn-ink" href="{{ route('shop.index') }}">Back to the shop</a>
                </div>
            @else
                <h2 class="panel__title">Write to us</h2>
                <form method="post" action="{{ route('contact.send') }}" class="fields" data-contact>
                    @csrf
                    @include('partials.field', ['prefix' => 'ct', 'name' => 'name', 'label' => 'Your name', 'autocomplete' => 'name', 'maxlength' => 80, 'default' => (string) ($prefill['name'] ?? '')])
                    @include('partials.field', ['prefix' => 'ct', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 120, 'default' => (string) ($prefill['email'] ?? '')])
                    <div class="field{{ $topicError ? ' has-error' : '' }}">
                        <label for="ct-topic">Topic</label>
                        <select id="ct-topic" name="topic" required>
                            @foreach ($topics as $key => $label)
                                <option value="{{ $key }}" @selected($chosenTopic === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if ($topicError)
                            <p class="field__error">{{ $topicError }}</p>
                        @endif
                    </div>
                    @include('partials.field', ['prefix' => 'ct', 'name' => 'order_ref', 'label' => 'Order number', 'required' => false, 'maxlength' => 30, 'placeholder' => 'e.g. BB-00001', 'default' => (string) ($prefill['order_ref'] ?? '')])
                    @include('partials.field', ['prefix' => 'ct', 'name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'rows' => 6, 'maxlength' => 1000, 'counter' => true, 'span' => 'field--full'])
                    <div class="field--full"><button class="btn btn-bloom btn-lg" type="submit" data-submit>Send message</button></div>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
