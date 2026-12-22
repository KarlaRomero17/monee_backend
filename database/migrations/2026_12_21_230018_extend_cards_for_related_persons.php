<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->foreignId('primary_card_id')->nullable()->after('user_id')->constrained('cards')->nullOnDelete();
            $table->foreignId('allowed_person_id')->nullable()->after('cardholder_label')->constrained('related_persons')->nullOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('allowed_person_id');
            $table->dropConstrainedForeignId('primary_card_id');
        });
    }
};
