<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->unsignedTinyInteger('cut_day')->nullable()->after('credit_limit');
            $table->unsignedTinyInteger('due_day')->nullable()->after('cut_day');
        });

        Schema::create('card_statement_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained('cards')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->boolean('is_paid')->default(false);
            $table->date('paid_on')->nullable();
            $table->timestamps();
            $table->unique(['user_id','card_id','year','month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_statement_checks');
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn(['cut_day','due_day']);
        });
    }
};
