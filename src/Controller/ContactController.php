<?php

declare(strict_types=1);

namespace App\Controller;

use App\Flash;
use App\Form;
use App\Repository\MessageRepository;
use App\Repository\SettingsRepository;
use App\View;
use App\Webhook;

final class ContactController
{
    public const TOPICS = [
        'order' => 'Order inquiry',
        'shipping' => 'Shipping & tracking',
        'shade' => 'Shade recommendation',
        'cancel' => 'Change or cancel order',
        'wholesale' => 'Wholesale',
        'general' => 'General question',
    ];

    public function __construct(
        private View $view,
        private MessageRepository $messages,
        private Flash $flash,
        private SettingsRepository $settings,
    ) {
    }

    public function show(): void
    {
        $sent = ($_SESSION['message_sent'] ?? null) !== null;
        $name = (string) ($_SESSION['message_sent'] ?? '');
        unset($_SESSION['message_sent']);
        $this->view->render('contact', [
            'title' => 'Contact | Blush and Bloom',
            'sent' => $sent,
            'sentName' => $name,
            'topics' => self::TOPICS,
            'prefill' => [
                'order_ref' => trim((string) ($_GET['order'] ?? '')),
                'email' => trim((string) ($_GET['email'] ?? '')),
                'name' => trim((string) ($_GET['name'] ?? '')),
                'topic' => trim((string) ($_GET['topic'] ?? '')),
            ],
        ]);
    }

    public function send(): void
    {
        $form = new Form($_POST);
        $name = $form->text('name', 'Your name', 80);
        $email = $form->email('email');
        $topic = $form->choice('topic', 'topic', array_keys(self::TOPICS));
        $orderRef = $form->text('order_ref', 'Order number', 30, false);
        $body = $form->text('message', 'Message', 1000);

        if (!$form->passes()) {
            $this->flash->setForm($form->old(), $form->errors());
            redirect('/contact#write');
        }

        $this->messages->create($name, $email, $body, $topic, $orderRef);
        Webhook::notify($this->settings, 'message.created', 'New customer message', [
            'From' => "{$name} ({$email})",
            'Topic' => self::TOPICS[$topic] ?? $topic,
            'Order' => $orderRef !== '' ? strtoupper($orderRef) : 'None',
            'Message' => mb_strimwidth($body, 0, 200, '…'),
        ]);
        $_SESSION['message_sent'] = $name;
        redirect('/contact#write');
    }
}
