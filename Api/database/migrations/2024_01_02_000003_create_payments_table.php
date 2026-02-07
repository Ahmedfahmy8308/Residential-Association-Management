<?php

/**
 * ==========================================================
 * Migration: Create Payments Table
 * ==========================================================
 * Records all payment transactions made by members.
 * Linked to subscriptions for tracking which subscription
 * a payment covers. Supports different payment methods.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->foreignId('subscription_id')
                  ->nullable()
                  ->constrained('subscriptions')
                  ->nullOnDelete();

            $table->decimal('amount', 10, 2);
            $table->date('payment_date');

            // Payment method
            $table->enum('payment_method', [
                'cash', 'bank_transfer', 'online', 'check'
            ])->default('cash');

            // Status
            $table->enum('status', [
                'paid', 'pending', 'failed', 'refunded'
            ])->default('pending');

            $table->string('receipt_number')->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('payment_date');
            $table->index('payment_method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
