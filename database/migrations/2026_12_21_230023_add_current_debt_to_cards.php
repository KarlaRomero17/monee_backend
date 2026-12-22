<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->decimal('current_debt', 14, 2)->default(0)->after('credit_limit');
        });
    }
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn('current_debt');
        });
    }
};
