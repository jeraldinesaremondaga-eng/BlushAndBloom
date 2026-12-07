<?php

declare(strict_types=1);

namespace App;

final class Flash
{
    public function set(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public function pull(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /** Remembers what a visitor typed and what was wrong, so the form can be shown again. */
    public function setForm(array $old, array $errors): void
    {
        $_SESSION['form'] = ['old' => $old, 'errors' => $errors];
    }

    public function pullForm(): array
    {
        $form = $_SESSION['form'] ?? ['old' => [], 'errors' => []];
        unset($_SESSION['form']);
        return $form;
    }
}
