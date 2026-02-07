<?php

/**
 * ==========================================================
 * Migration: Create Complaints Table
 * ==========================================================
 * Residents can file complaints about noise, violations,
 * or other issues. Admin reviews and resolves them.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->string('subject');
            $table->text('description');

            // Complaint category
            $table->enum('category', [
                'noise', 'parking', 'cleanliness', 'security',
                'neighbor_dispute', 'rule_violation', 'other'
            ])->default('other');

            // Status workflow
            $table->enum('status', [
                'open', 'under_review', 'resolved', 'closed'
            ])->default('open');

            $table->text('admin_response')->nullable();
            $table->date('resolved_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
