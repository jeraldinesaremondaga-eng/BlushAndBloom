<?php

declare(strict_types=1);

namespace App\Controller;

use App\Flash;
use App\OrderStatus;
use App\Repository\MessageRepository;
use App\Repository\OrderRepository;
use App\View;

final class AdminController
{
    public function __construct(
        private View $view,
        private OrderRepository $orders,
        private MessageRepository $messages,
        private Flash $flash,
    ) {
    }

    public function index(): void
    {
        $this->view->render('admin', [
            'title' => 'Admin | Blush and Bloom',
            'orders' => $this->orders->all(),
            'messages' => $this->messages->all(),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function updateOrder(): void
    {
        $status = OrderStatus::tryFrom((string) ($_POST['status'] ?? ''));
        if ($status === null) {
            $this->finish('danger', 'Choose a valid order status.');
        }
        $this->orders->updateStatus($this->postedId(), $status);
        $this->finish('success', 'Order status saved.');
    }

    public function deleteOrder(): void
    {
        $this->orders->delete($this->postedId());
        $this->finish('success', 'Order deleted.');
    }

    public function deleteMessage(): void
    {
        $this->messages->delete($this->postedId());
        $this->finish('success', 'Message deleted.');
    }

    private function postedId(): int
    {
        return (int) ($_POST['id'] ?? 0);
    }

    private function finish(string $type, string $message): never
    {
        $this->flash->set($type, $message);
        redirect('/admin');
    }
}
