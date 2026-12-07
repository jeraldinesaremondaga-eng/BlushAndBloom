<?php
$faq = [
    ['How do I choose a shade?', 'Tell us your skin tone and what you usually wear, and we will suggest where to start. Use the form on this page.'],
    ['How long does delivery take?', 'Standard delivery takes ' . config('shipping.standard.eta') . ' and express takes ' . config('shipping.express.eta') . '.'
        . ((int) config('free_shipping_over_cents') > 0 ? ' Standard shipping is free on orders over ' . money((int) config('free_shipping_over_cents')) . '.' : '')],
    ['How do I pay?', 'You do not pay online. Choose "' . config('payment.delivery.label') . '" or "' . config('payment.transfer.label') . '" at checkout. We confirm every order by email first.'],
    ['Can I change or cancel an order?', 'Yes, until it ships. Write to us with your order number as soon as you can.'],
];
?>
<section class="page-head">
    <div class="container">
        <h1 class="page-head__title">Contact us</h1>
        <p class="page-head__note">Questions about a shade, an order or wholesale? Send us a note and we'll reply within <?= e(config('reply_time')) ?>.</p>
    </div>
</section>

<section class="section section--flush">
    <div class="container contact">
        <div class="contact__side">
            <dl class="contact__list">
                <div>
                    <dt>Email</dt>
                    <dd><a href="mailto:<?= e(config('email')) ?>"><?= e(config('email')) ?></a></dd>
                </div>
                <?php if (config('phone')): ?>
                    <div>
                        <dt>Phone</dt>
                        <dd><a href="tel:<?= e(preg_replace('#\s+#', '', (string) config('phone'))) ?>"><?= e(config('phone')) ?></a></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Hours</dt>
                    <dd><?= e(config('hours')) ?></dd>
                </div>
            </dl>

            <div class="faq" id="faq">
                <h2 class="faq__title">Quick answers</h2>
                <?php foreach ($faq as [$question, $answer]): ?>
                    <details>
                        <summary><?= e($question) ?></summary>
                        <p><?= e($answer) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="contact__form panel" id="write">
            <?php if ($sent): ?>
                <div class="sent" role="status" data-sent>
                    <?php $this->partial('bloom-mark', ['class' => 'sent__mark']) ?>
                    <h2 class="sent__title">Message received, <?= e($sentName) ?>.</h2>
                    <p>We'll reply within <?= e(config('reply_time')) ?>.</p>
                    <a class="btn btn-ink" href="/shop">Back to the shop</a>
                </div>
            <?php else: ?>
                <h2 class="panel__title">Write to us</h2>
                <form method="post" action="/contact" class="fields fields--one" data-contact>
                    <?= $this->csrfField() ?>
                    <?php $this->partial('field', ['prefix' => 'ct', 'name' => 'name', 'label' => 'Your name', 'autocomplete' => 'name', 'maxlength' => 80]) ?>
                    <?php $this->partial('field', ['prefix' => 'ct', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 120]) ?>
                    <?php $this->partial('field', ['prefix' => 'ct', 'name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'rows' => 6, 'maxlength' => 1000, 'counter' => true]) ?>
                    <div><button class="btn btn-bloom btn-lg" type="submit" data-submit>Send message</button></div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
