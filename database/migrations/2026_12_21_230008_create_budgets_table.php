<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->string('currency_code', 3)->default('USD');
            $table->timestamps();
            $table->unique(['user_id','month','year','name']);
        });
    }
    public function down(): void { Schema::dropIfExists('budgets'); }
};
