<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('review_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('expert_id')->constrained('users')->cascadeOnDelete();

            // SM-03: ReviewClaim Status Lifecycle
            $table->enum('claim_status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
            $table->text('pitch_note')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'expert_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_claims');
    }
};
