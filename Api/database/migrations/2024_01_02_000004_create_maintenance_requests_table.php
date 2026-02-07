<?php

/**
 * ==========================================================
 * Migration: Create Maintenance Requests Table
 * ==========================================================
 * Members can submit maintenance requests for their units
 * or common areas. Admins manage the workflow from
 * pending → in_progress → completed/rejected.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->string('title');
            $table->text('description');

            // Categorize the request
            $table->enum('category', [
                'plumbing', 'electrical', 'structural',
                'cleaning', 'elevator', 'parking', 'other'
            ])->default('other');

            // Priority level
            $table->enum('priority', [
                'low', 'medium', 'high', 'urgent'
            ])->default('medium');

            // Status workflow
            $table->enum('status', [
                'pending', 'in_progress', 'completed', 'rejected'
            ])->default('pending');

            $table->string('location')->nullable();  // Where the issue is
            $table->text('admin_notes')->nullable();  // Admin response
            $table->date('resolved_at')->nullable();  // When resolved
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('priority');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_requests');
    }
};
