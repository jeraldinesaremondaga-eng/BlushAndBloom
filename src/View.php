<?php

declare(strict_types=1);

namespace App;

final class View
{
    private array $form = ['old' => [], 'errors' => []];

    public function __construct(
        private string $directory,
        private Flash $flash,
        private Csrf $csrf,
        private Cart $cart,
    ) {
    }

    public function render(string $template, array $data = []): void
    {
        $this->form = $this->flash->pullForm();
        $content = $this->capture($template, $data);
        $this->output('layout', $data + ['content' => $content]);
    }

    public function partial(string $name, array $data = []): void
    {
        $this->output("partials/{$name}", $data);
    }

    public function flash(): ?array
    {
        return $this->flash->pull();
    }

    public function cartState(): array
    {
        return $this->cart->state();
    }

    public function csrfToken(): string
    {
        return $this->csrf->token();
    }

    public function csrfField(): string
    {
        return '<input type="hidden" name="_token" value="' . e($this->csrf->token()) . '">';
    }

    /** What the visitor typed into a field last time, or a default. */
    public function old(string $key, string $default = ''): string
    {
        return (string) ($this->form['old'][$key] ?? $default);
    }

    public function error(string $key): ?string
    {
        return $this->form['errors'][$key] ?? null;
    }

    public function hasErrors(): bool
    {
        return $this->form['errors'] !== [];
    }

    private function capture(string $template, array $data): string
    {
        ob_start();
        $this->output($template, $data);
        return (string) ob_get_clean();
    }

    private function output(string $template, array $data): void
    {
        extract($data, EXTR_SKIP);
        require "{$this->directory}/{$template}.php";
    }
}
