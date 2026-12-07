<?php

declare(strict_types=1);

namespace App\Repository;

final class SettingsRepository extends Repository
{
    public function get(string $key, string $default = ''): string
    {
        $row = $this->run('SELECT value FROM settings WHERE key = :key', ['key' => $key])->fetch();
        return $row ? (string) $row['value'] : $default;
    }

    public function set(string $key, string $value): void
    {
        $this->run(
            'INSERT INTO settings (key, value, updated_at) VALUES (:key, :value, CURRENT_TIMESTAMP)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = CURRENT_TIMESTAMP',
            ['key' => $key, 'value' => $value],
        );
    }

    /** @return array<string, string> */
    public function all(): array
    {
        $rows = $this->run('SELECT key, value FROM settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['key']] = (string) $row['value'];
        }
        return $out;
    }
}
