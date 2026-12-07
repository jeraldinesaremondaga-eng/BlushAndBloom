<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'customer_name',
        'customer_email',
        'phone',
        'address',
        'city',
        'postcode',
        'country',
        'delivery',
        'payment',
        'notes',
        'subtotal_cents',
        'shipping_cents',
        'total_cents',
        'currency_code',
        'exchange_rate',
        'status',
        'tracking_carrier',
        'tracking_number',
        'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_cents' => 'integer',
            'shipping_cents' => 'integer',
            'total_cents' => 'integer',
            'exchange_rate' => 'float',
            'status' => OrderStatus::class,
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public static function findByReferenceAndEmail(string $orderRef, string $email): ?self
    {
        $cleaned = preg_replace('/^BB-?/i', '', trim($orderRef)) ?? '';
        if ($cleaned === '' || ! ctype_digit($cleaned)) {
            return null;
        }

        return static::with('items.product')
            ->where('id', (int) $cleaned)
            ->whereRaw('LOWER(customer_email) = LOWER(?)', [trim($email)])
            ->first();
    }
}
