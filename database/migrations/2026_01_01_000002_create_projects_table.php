<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('developer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('expert_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title');
            $table->string('repository_link');
            $table->string('sandbox_link');
            $table->enum('skill_category', ['HTML/CSS', 'JavaScript', 'Python', 'Algoritma']);
            $table->decimal('bounty_amount', 14, 2);

            // SM-01: Project Status Lifecycle
            $table->enum('project_status', ['Open', 'In Review', 'Pending Validation', 'Completed'])->default('Open');

            // SM-02: Escrow Bounty Status Lifecycle
            $table->enum('bounty_status', ['Locked', 'Released', 'Refunded', 'Disputed'])->default('Locked');

            // Premium Visibility (UC-08, FR-08)
            $table->timestamp('premium_expiry')->nullable();

            // Escrow & Commission timestamps/values (FR-06, FR-07, UC-12, UC-14)
            $table->timestamp('locked_date')->nullable();
            $table->timestamp('released_date')->nullable();
            $table->decimal('commission_amount', 14, 2)->default(0);

            // Preview images (optional gallery slides)
            $table->json('preview_images')->nullable();

            // Admin Dispute Resolution attributes (UC-16, FR-14)
            $table->enum('resolution_decision', ['Release', 'Refund'])->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_date')->nullable();
            $table->text('resolution_note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
