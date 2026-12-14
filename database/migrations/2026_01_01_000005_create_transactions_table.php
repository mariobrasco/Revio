<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();

            $table->enum('transaction_type', [
                'Top-Up',
                'Kunci Bounty',
                'Pencairan Bounty',
                'Pengembalian Dana',
                'Penarikan Saldo',
                'Visibilitas Premium',
                'Langganan Bulanan',
            ]);
            $table->decimal('amount', 14, 2);
            $table->string('payment_method')->default('QRIS');

            // SM-05: Transaction Status Lifecycle
            $table->enum('transaction_status', ['Pending', 'Success', 'Failed'])->default('Pending');
            $table->integer('duration_days')->nullable();
            $table->string('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
