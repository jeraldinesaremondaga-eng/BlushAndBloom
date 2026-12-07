<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form;
use App\Repository\OrderRepository;
use App\Repository\SettingsRepository;
use App\View;

final class TrackController
{
    public function __construct(
        private View $view,
        private OrderRepository $orders,
        private SettingsRepository $settings,
    ) {
    }

    public function show(): void
    {
        $prefillOrder = trim((string) ($_GET['order'] ?? ''));
        $prefillEmail = trim((string) ($_GET['email'] ?? ''));
        $order = null;
        $notFound = false;

        if ($prefillOrder !== '' && $prefillEmail !== '') {
            $order = $this->orders->findByReferenceAndEmail($prefillOrder, $prefillEmail);
            $notFound = $order === null;
        }

        $this->view->render('track', [
            'title' => 'Track order | Blush and Bloom',
            'order' => $order,
            'notFound' => $notFound,
            'prefillOrder' => $prefillOrder,
            'prefillEmail' => $prefillEmail,
            'storeNotice' => $this->settings->get('store_notice'),
        ]);
    }

    public function lookup(): void
    {
        $form = new Form($_POST);
        $orderRef = $form->text('order_ref', 'Order number', 30);
        $email = $form->email('email');

        if (!$form->passes()) {
            $this->view->render('track', [
                'title' => 'Track order | Blush and Bloom',
                'order' => null,
                'notFound' => false,
                'prefillOrder' => $orderRef,
                'prefillEmail' => $email,
                'formErrors' => $form->errors(),
                'storeNotice' => $this->settings->get('store_notice'),
            ]);
            return;
        }

        $order = $this->orders->findByReferenceAndEmail($orderRef, $email);
        $this->view->render('track', [
            'title' => 'Track order | Blush and Bloom',
            'order' => $order,
            'notFound' => $order === null,
            'prefillOrder' => $orderRef,
            'prefillEmail' => $email,
            'storeNotice' => $this->settings->get('store_notice'),
        ]);
    }
}
