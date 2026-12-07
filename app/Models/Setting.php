<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, string $default = ''): string
    {
        $row = static::query()->find($key);

        return $row !== null ? (string) ($row->value ?? '') : $default;
    }

    public static function setValue(string $key, string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now()],
        );
    }

    public static function allAsMap(): array
    {
        return static::query()
            ->pluck('value', 'key')
            ->map(static fn (mixed $v): string => (string) ($v ?? ''))
            ->all();
    }
}
