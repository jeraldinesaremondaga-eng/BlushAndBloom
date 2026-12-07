<?php

declare(strict_types=1);

namespace App;

final class Form
{
    private array $errors = [];

    public function __construct(private array $input)
    {
    }

    public function text(string $key, string $label, int $max = 120, bool $required = true): string
    {
        $value = trim((string) ($this->input[$key] ?? ''));
        if ($value === '' && $required) {
            $this->errors[$key] = "{$label} is required.";
        } elseif (mb_strlen($value) > $max) {
            $this->errors[$key] = "{$label} must be {$max} characters or fewer.";
        }
        return $value;
    }

    public function email(string $key, string $label = 'Email'): string
    {
        $value = trim((string) ($this->input[$key] ?? ''));
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$key] = "{$label} must be a valid address, like name@example.com.";
        }
        return $value;
    }

    public function integer(string $key, string $label, int $min, int $max): int
    {
        $value = filter_var(
            $this->input[$key] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => $min, 'max_range' => $max]],
        );
        if ($value === false) {
            $this->errors[$key] = "{$label} must be a whole number from {$min} to {$max}.";
            return $min;
        }
        return $value;
    }

    public function choice(string $key, string $label, array $allowed): string
    {
        $value = (string) ($this->input[$key] ?? '');
        if (!in_array($value, $allowed, true)) {
            $this->errors[$key] = "Choose a {$label}.";
            return (string) ($allowed[0] ?? '');
        }
        return $value;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function old(): array
    {
        $old = [];
        foreach ($this->input as $key => $value) {
            if (is_string($value) && $key !== '_token') {
                $old[$key] = $value;
            }
        }
        return $old;
    }
}
