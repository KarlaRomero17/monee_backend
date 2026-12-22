<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentMethodSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_update_other_users_payment_method(): void
    {
        [$a,$b] = [User::factory()->create(), User::factory()->create()];
        $pm = PaymentMethod::create(['user_id'=>$a->id,'name'=>'BAC','kind'=>'debit_card','currency_code'=>'USD','balance'=>10,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        Sanctum::actingAs($b);

        $res = $this->putJson("/api/v1/payment-methods/{$pm->id}", ['name'=>'Hack']);
        $res->assertStatus(404);
        $this->assertDatabaseHas('payment_methods', ['id'=>$pm->id,'name'=>'BAC']);
    }

    public function test_user_cannot_delete_other_users_payment_method(): void
    {
        [$a,$b] = [User::factory()->create(), User::factory()->create()];
        $pm = PaymentMethod::create(['user_id'=>$a->id,'name'=>'Cash','kind'=>'cash','currency_code'=>'USD','balance'=>10,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        Sanctum::actingAs($b);

        $res = $this->deleteJson("/api/v1/payment-methods/{$pm->id}");
        $res->assertStatus(404);
        $this->assertDatabaseHas('payment_methods', ['id'=>$pm->id]);
    }

    public function test_user_only_sees_own_payment_methods(): void
    {
        [$a,$b] = [User::factory()->create(), User::factory()->create()];
        PaymentMethod::create(['user_id'=>$a->id,'name'=>'A','kind'=>'cash','currency_code'=>'USD','balance'=>1,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        PaymentMethod::create(['user_id'=>$b->id,'name'=>'B','kind'=>'cash','currency_code'=>'USD','balance'=>2,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        Sanctum::actingAs($a);
        $res = $this->getJson('/api/v1/payment-methods');
        $res->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.name','A');
    }

    public function test_user_cannot_delete_other_users_transaction(): void
    {
        [$a,$b] = [User::factory()->create(), User::factory()->create()];
        $pm = PaymentMethod::create(['user_id'=>$a->id,'name'=>'Cash','kind'=>'cash','currency_code'=>'USD','balance'=>100,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        $tx = Transaction::create(['user_id'=>$a->id,'payment_method_id'=>$pm->id,'type'=>'expense','amount'=>10,'currency_code'=>'USD','occurred_on'=>'2026-05-01','description'=>'x','is_personal_income'=>false,'is_shared'=>false,'settlement_status'=>'none']);
        Sanctum::actingAs($b);
        $res = $this->deleteJson("/api/v1/transactions/{$tx->id}");
        $res->assertStatus(404);
        $this->assertDatabaseHas('transactions', ['id'=>$tx->id]);
    }

    public function test_user_cannot_use_other_users_payment_method_when_creating_transaction(): void
    {
        [$a,$b] = [User::factory()->create(), User::factory()->create()];
        $pm = PaymentMethod::create(['user_id'=>$a->id,'name'=>'Cash','kind'=>'cash','currency_code'=>'USD','balance'=>100,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        Sanctum::actingAs($b);
        $res = $this->postJson('/api/v1/transactions', [
            'type'=>'expense','payment_method_id'=>$pm->id,'amount'=>5,'occurred_on'=>'2026-05-01','description'=>'hack'
        ]);
        $res->assertStatus(404);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_user_cannot_view_other_users_card_statement_detail(): void
    {
        [$a,$b] = [User::factory()->create(), User::factory()->create()];
        $card = PaymentMethod::create(['user_id'=>$a->id,'name'=>'TC BAC','kind'=>'credit_card','currency_code'=>'USD','balance'=>0,'current_debt'=>0,'status'=>'active','ownership_type'=>'own']);
        Sanctum::actingAs($b);
        $res = $this->getJson("/api/v1/reports/card-statements/{$card->id}?month=2026-05");
        $res->assertStatus(404);
    }
}
