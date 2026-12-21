<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('deduction_concepts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = sistema/oficial
            $table->string('country_code', 2)->nullable();
            $table->string('code', 50)->nullable();
            $table->string('name', 120);
            $table->string('source_type', 20); // official|personalized|estimated
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('user_deduction_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deduction_concept_id')->nullable()->constrained('deduction_concepts')->nullOnDelete();
            $table->string('name', 120);
            $table->string('source_type', 20); // official|personalized|estimated
            $table->string('calculation_type', 20); // fixed|percentage|rule
            $table->decimal('amount', 14, 2)->nullable();
            $table->decimal('percentage', 7, 4)->nullable();
            $table->string('base_type', 30)->default('gross_salary'); // gross_salary|manual_base_amount
            $table->decimal('manual_base_amount', 14, 2)->nullable();
            $table->string('currency_code', 3)->default('USD');
            $table->string('frequency', 30)->default('monthly'); // weekly|biweekly|monthly|annual|per_payment_eventual
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('country_code', 2)->nullable();
            $table->string('currency_code', 3)->default('USD');
            $table->decimal('gross_amount', 14, 2);
            $table->decimal('total_deductions', 14, 2);
            $table->decimal('net_amount', 14, 2);
            $table->string('result_type', 30); // official_calculated|estimated
            $table->string('period_type', 30)->nullable();
            $table->string('period_reference', 30)->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();
        });

        Schema::create('payroll_calculation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_calculation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_deduction_setting_id')->nullable()->constrained('user_deduction_settings')->nullOnDelete();
            $table->string('concept_name', 120);
            $table->string('source_type', 20);
            $table->string('calculation_type', 20);
            $table->string('base_type', 30)->nullable();
            $table->decimal('base_amount', 14, 2)->nullable();
            $table->decimal('input_rate', 7, 4)->nullable();
            $table->decimal('input_amount', 14, 2)->nullable();
            $table->decimal('calculated_amount', 14, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->string('frequency', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_calculation_items');
        Schema::dropIfExists('payroll_calculations');
        Schema::dropIfExists('user_deduction_settings');
        Schema::dropIfExists('deduction_concepts');
    }
};
