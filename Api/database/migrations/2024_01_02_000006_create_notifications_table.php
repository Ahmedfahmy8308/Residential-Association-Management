<?php

/**
 * ==========================================================
 * Migration: Create Notifications Table
 * ==========================================================
 * System notifications sent to users. Can be targeted
 * to specific users or broadcast to all members.
 * Used for payment reminders, announcements, etc.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            // Nullable user_id means broadcast to all
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->string('title');
            $table->text('message');

            // Notification type for UI styling/filtering
            $table->enum('type', [
                'info', 'warning', 'success', 'danger',
                'payment_reminder', 'maintenance_update',
                'complaint_update', 'announcement'
            ])->default('info');

            $table->boolean('is_read')->default(false);
            $table->boolean('is_broadcast')->default(false); // Sent to all
            $table->timestamps();

            // Indexes
            $table->index('is_read');
            $table->index('is_broadcast');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
