<?php

declare(strict_types=1);

namespace App\Controller;

use App\Flash;
use App\Form;
use App\Repository\MessageRepository;
use App\View;

final class ContactController
{
    public function __construct(
        private View $view,
        private MessageRepository $messages,
        private Flash $flash,
    ) {
    }

    public function show(): void
    {
        $sent = ($_SESSION['message_sent'] ?? null) !== null;
        $name = (string) ($_SESSION['message_sent'] ?? '');
        unset($_SESSION['message_sent']);
        $this->view->render('contact', ['title' => 'Contact | Blush and Bloom', 'sent' => $sent, 'sentName' => $name]);
    }

    public function send(): void
    {
        $form = new Form($_POST);
        $name = $form->text('name', 'Your name', 80);
        $email = $form->email('email');
        $body = $form->text('message', 'Message', 1000);

        if (!$form->passes()) {
            $this->flash->setForm($form->old(), $form->errors());
            redirect('/contact#write');
        }

        $this->messages->create($name, $email, $body);
        $_SESSION['message_sent'] = $name;
        redirect('/contact#write');
    }
}
