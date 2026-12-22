<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // card_statement_checks -> payment_method_id
        if (Schema::hasTable('card_statement_checks') && !Schema::hasColumn('card_statement_checks', 'payment_method_id')) {
            Schema::table('card_statement_checks', function (Blueprint $table) {
                $table->foreignId('payment_method_id')->nullable()->after('card_id')->constrained('payment_methods')->cascadeOnDelete();
            });
            // backfill from card_id -> legacy_card_id
            $rows = DB::table('card_statement_checks')->get();
            foreach ($rows as $r) {
                $pmId = DB::table('payment_methods')->where('legacy_card_id', $r->card_id)->value('id');
                if ($pmId) DB::table('card_statement_checks')->where('id', $r->id)->update(['payment_method_id' => $pmId]);
            }
        }

        // drop old FKs/constraints on card_statement_checks and repoint unique
        if (Schema::hasTable('card_statement_checks')) {
            // drop foreign key to cards and unique, make card_id nullable
            try { DB::statement('ALTER TABLE card_statement_checks DROP CONSTRAINT IF EXISTS card_statement_checks_card_id_foreign'); } catch (\Throwable $e) {}
            try { DB::statement('ALTER TABLE card_statement_checks DROP CONSTRAINT IF EXISTS card_statement_checks_user_id_card_id_year_month_unique'); } catch (\Throwable $e) {}
            Schema::table('card_statement_checks', function (Blueprint $table) {
                $table->unsignedBigInteger('card_id')->nullable()->change();
            });
            // unique by payment_method when present
            try { DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS card_stmt_user_pm_year_month_unique ON card_statement_checks (user_id, payment_method_id, year, month)'); } catch (\Throwable $e) {}
        }

        // drop FKs from transactions to accounts/cards so we can drop tables
        if (Schema::hasTable('transactions')) {
            try { DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_account_id_foreign'); } catch (\Throwable $e) {}
            try { DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_card_id_foreign'); } catch (\Throwable $e) {}
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('account_id')->nullable()->change();
                $table->unsignedBigInteger('card_id')->nullable()->change();
            });
        }

        // cards may reference accounts
        if (Schema::hasTable('cards')) {
            try { DB::statement('ALTER TABLE cards DROP CONSTRAINT IF EXISTS cards_linked_account_id_foreign'); } catch (\Throwable $e) {}
            try { DB::statement('ALTER TABLE cards DROP CONSTRAINT IF EXISTS cards_primary_card_id_foreign'); } catch (\Throwable $e) {}
            try { DB::statement('ALTER TABLE cards DROP CONSTRAINT IF EXISTS cards_allowed_person_id_foreign'); } catch (\Throwable $e) {}
        }

        // drop legacy tables
        Schema::dropIfExists('cards');
        Schema::dropIfExists('accounts');
    }

    public function down(): void
    {
        // no-op: legacy tables not restored
    }
};
