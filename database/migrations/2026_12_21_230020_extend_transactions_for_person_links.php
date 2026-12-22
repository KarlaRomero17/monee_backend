<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('related_person_id')->nullable()->after('card_id')->constrained('related_persons')->nullOnDelete();
            $table->foreignId('performed_by_person_id')->nullable()->after('related_person_id')->constrained('related_persons')->nullOnDelete();
            $table->string('person_money_direction', 20)->nullable()->after('notes'); // incoming|outgoing
            $table->string('person_money_type', 40)->nullable()->after('person_money_direction');
            $table->boolean('is_personal_income')->default(false)->after('person_money_type');
            $table->boolean('is_shared')->default(false)->after('is_personal_income');
            $table->string('settlement_status', 20)->default('none')->after('is_shared'); // none|pending|partial|settled
            $table->foreignId('person_loan_id')->nullable()->after('settlement_status')->constrained('person_loans')->nullOnDelete();
        });

        Schema::create('movement_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('target_transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->string('link_type', 40); // reimbursement_of|shared_contribution_for|loan_disbursement|loan_payment|card_purchase_settlement|other
            $table->decimal('linked_amount', 14, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'link_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_links');
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('person_loan_id');
            $table->dropColumn(['person_money_direction','person_money_type','is_personal_income','is_shared','settlement_status']);
            $table->dropConstrainedForeignId('performed_by_person_id');
            $table->dropConstrainedForeignId('related_person_id');
        });
    }
};
