<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('employment_status', 30)->nullable();
            $table->string('occupation_type', 30)->nullable();
            $table->string('employment_sector', 30)->nullable();
            $table->string('pay_frequency', 30)->nullable();
            $table->boolean('has_salary')->default(false);
            $table->decimal('declared_monthly_income', 14, 2)->nullable();
            $table->decimal('declared_monthly_expenses', 14, 2)->nullable();
            $table->boolean('has_savings')->default(false);
            $table->decimal('savings_balance', 14, 2)->nullable();
            $table->boolean('has_debts')->default(false);
            $table->decimal('debts_balance', 14, 2)->nullable();
            $table->json('goals')->nullable();
            $table->json('expense_categories')->nullable();
            $table->timestamps();
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_profiles');
    }
};
