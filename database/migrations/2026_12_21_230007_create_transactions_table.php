<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('transaction_categories')->nullOnDelete();
            $table->foreignId('transfer_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('type', 20); // income, expense, transfer_in, transfer_out, adjustment
            $table->decimal('amount', 14, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->date('occurred_on');
            $table->string('description', 255)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
