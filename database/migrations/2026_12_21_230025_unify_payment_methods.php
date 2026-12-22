<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payment_methods')) {
            Schema::create('payment_methods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('kind', 30); // cash|bank|savings|debit_card|credit_card|other
                $table->string('bank_name', 80)->nullable();
                $table->foreignId('linked_payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
                $table->string('currency_code', 3)->default('USD');
                $table->decimal('balance', 14, 2)->default(0);
                $table->decimal('credit_limit', 14, 2)->nullable();
                $table->decimal('current_debt', 14, 2)->default(0);
                $table->unsignedTinyInteger('cut_day')->nullable();
                $table->unsignedTinyInteger('due_day')->nullable();
                $table->string('ownership_type', 20)->default('own');
                $table->string('cardholder_label', 100)->nullable();
                $table->foreignId('related_person_id')->nullable()->constrained('related_persons')->nullOnDelete();
                $table->string('status', 20)->default('active');
                $table->unsignedBigInteger('legacy_account_id')->nullable()->index();
                $table->unsignedBigInteger('legacy_card_id')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('transactions', 'payment_method_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreignId('payment_method_id')->nullable()->after('card_id')->constrained('payment_methods')->nullOnDelete();
            });
        }

        // Backfill accounts -> payment_methods
        if (Schema::hasTable('accounts')) {
            $accounts = DB::table('accounts')->get();
            foreach ($accounts as $a) {
                $exists = DB::table('payment_methods')->where('legacy_account_id', $a->id)->exists();
                if ($exists) continue;
                DB::table('payment_methods')->insert([
                    'user_id' => $a->user_id,
                    'name' => $a->name,
                    'kind' => in_array($a->type, ['cash','bank','savings']) ? $a->type : 'other',
                    'bank_name' => $a->institution_name,
                    'linked_payment_method_id' => null,
                    'currency_code' => $a->currency_code ?? 'USD',
                    'balance' => $a->current_balance ?? 0,
                    'credit_limit' => null,
                    'current_debt' => 0,
                    'cut_day' => null,
                    'due_day' => null,
                    'ownership_type' => 'own',
                    'cardholder_label' => null,
                    'related_person_id' => null,
                    'status' => $a->status ?? 'active',
                    'legacy_account_id' => $a->id,
                    'legacy_card_id' => null,
                    'created_at' => $a->created_at,
                    'updated_at' => $a->updated_at,
                ]);
            }
        }

        // Backfill cards -> payment_methods
        if (Schema::hasTable('cards')) {
            $cards = DB::table('cards')->get();
            foreach ($cards as $c) {
                $exists = DB::table('payment_methods')->where('legacy_card_id', $c->id)->exists();
                if ($exists) continue;
                $linkedPm = null;
                if (!empty($c->linked_account_id)) {
                    $linkedPm = DB::table('payment_methods')->where('legacy_account_id', $c->linked_account_id)->value('id');
                }
                DB::table('payment_methods')->insert([
                    'user_id' => $c->user_id,
                    'name' => trim(($c->bank_name ?? '').' '.($c->alias ?? '')),
                    'kind' => $c->card_type === 'credit' ? 'credit_card' : 'debit_card',
                    'bank_name' => $c->bank_name,
                    'linked_payment_method_id' => $linkedPm,
                    'currency_code' => $c->currency_code ?? 'USD',
                    'balance' => 0,
                    'credit_limit' => $c->credit_limit,
                    'current_debt' => $c->current_debt ?? 0,
                    'cut_day' => $c->cut_day,
                    'due_day' => $c->due_day,
                    'ownership_type' => $c->ownership_type ?? 'own',
                    'cardholder_label' => $c->cardholder_label,
                    'related_person_id' => $c->allowed_person_id ?? null,
                    'status' => $c->status ?? 'active',
                    'legacy_account_id' => null,
                    'legacy_card_id' => $c->id,
                    'created_at' => $c->created_at,
                    'updated_at' => $c->updated_at,
                ]);
            }
        }

        // Backfill transactions.payment_method_id (prefer card, else account)
        $txs = DB::table('transactions')->select('id','account_id','card_id','payment_method_id')->get();
        foreach ($txs as $t) {
            if (!empty($t->payment_method_id)) continue;
            $pmId = null;
            if (!empty($t->card_id)) {
                $pmId = DB::table('payment_methods')->where('legacy_card_id', $t->card_id)->value('id');
            }
            if (!$pmId && !empty($t->account_id)) {
                $pmId = DB::table('payment_methods')->where('legacy_account_id', $t->account_id)->value('id');
            }
            if ($pmId) {
                DB::table('transactions')->where('id', $t->id)->update(['payment_method_id' => $pmId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'payment_method_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('payment_method_id');
            });
        }
        Schema::dropIfExists('payment_methods');
    }
};
