<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_name');
            $table->string('customer_email')->index();
            $table->string('phone', 40)->default('');
            $table->string('address')->default('');
            $table->string('city', 120)->default('');
            $table->string('postcode', 30)->default('');
            $table->string('country', 100)->default('');
            $table->string('delivery', 40)->default('standard');
            $table->string('payment', 40)->default('gcash');
            $table->string('notes', 500)->default('');
            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->unsignedInteger('shipping_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->string('currency_code', 10)->default('USD');
            $table->double('exchange_rate')->default(1.0);
            $table->string('status', 30)->default('pending')->index();
            $table->string('tracking_carrier', 80)->default('');
            $table->string('tracking_number', 100)->default('');
            $table->string('admin_note', 500)->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
