<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('review_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('review_claim_id')->nullable()->constrained('review_claims')->nullOnDelete();
            $table->foreignId('expert_id')->constrained('users')->cascadeOnDelete();

            $table->text('annotation')->nullable();
            $table->text('comment')->nullable();
            $table->text('problem_identification')->nullable();
            $table->text('improvement_suggestion')->nullable();
            $table->string('sandbox_fork_link')->nullable();

            // SM-04: ReviewResult Status Lifecycle
            $table->enum('review_status', ['Draft', 'Submitted', 'Needs Revision', 'Validated'])->default('Draft');
            $table->timestamp('submit_date')->nullable();
            $table->timestamp('validated_date')->nullable();
            $table->text('revision_note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_results');
    }
};
