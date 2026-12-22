<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('person_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_person_id')->constrained('related_persons')->cascadeOnDelete();
            $table->string('direction', 20); // received|given
            $table->decimal('principal_amount', 14, 2);
            $table->decimal('outstanding_amount', 14, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->date('occurred_on');
            $table->date('due_on')->nullable();
            $table->string('status', 20)->default('pending'); // pending|partially_paid|paid|cancelled
            $table->text('notes')->nullable();
            $table->foreignId('source_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'direction', 'status']);
        });

        Schema::create('person_loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_loan_id')->constrained('person_loans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('occurred_on');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('person_loan_payments');
        Schema::dropIfExists('person_loans');
    }
};
