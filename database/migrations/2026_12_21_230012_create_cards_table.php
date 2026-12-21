<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 80);
            $table->string('bank_name', 80);
            $table->string('card_type', 20); // credit|debit
            $table->string('ownership_type', 20)->default('own'); // own|third_party
            $table->string('cardholder_label', 100)->nullable();
            $table->string('last_four', 4)->nullable();
            $table->string('currency_code', 3)->default('USD');
            $table->decimal('credit_limit', 14, 2)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('cards'); }
};
