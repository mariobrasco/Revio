<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['Developer', 'Expert', 'Perusahaan', 'Admin'])->default('Developer');
            $table->enum('account_status', ['Active', 'Inactive', 'Deleted'])->default('Active');

            // Financial & Reputation attributes (Developer & Expert)
            $table->decimal('balance', 14, 2)->default(0);
            $table->integer('reputation_score')->default(0);

            // Expert specialized skills & portfolio attributes
            $table->json('skills')->nullable();
            $table->string('portfolio_headline')->nullable();
            $table->text('portfolio_bio')->nullable();
            $table->string('portfolio_link')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->boolean('portfolio_public')->default(true);
            $table->json('hidden_review_ids')->nullable();
            $table->string('portfolio_file')->nullable();
            $table->timestamp('portfolio_upload_date')->nullable();

            // Company subscription attribute (UC-09)
            $table->timestamp('subscription_expiry')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
