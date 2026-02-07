<?php

/**
 * ==========================================================
 * Migration: Create Subscriptions Table
 * ==========================================================
 * Tracks periodic subscription plans for members.
 * Each subscription defines the type, period, amount,
 * and current status for billing purposes.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Subscription type and period
            $table->enum('type', [
                'monthly', 'quarterly', 'yearly'
            ])->default('monthly');

            $table->decimal('amount', 10, 2);       // Subscription fee
            $table->date('start_date');
            $table->date('end_date');

            // Status tracking
            $table->enum('status', [
                'active', 'expired', 'cancelled', 'pending'
            ])->default('pending');

            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
