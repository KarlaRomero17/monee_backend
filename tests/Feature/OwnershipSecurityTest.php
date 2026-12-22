<?php

namespace Tests\Feature;

use App\Models\RelatedPerson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnershipSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_update_other_users_related_person(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $person = RelatedPerson::create([
            'user_id' => $a->id,
            'name' => 'Mamá',
            'relationship_type' => 'family',
            'status' => 'active',
        ]);

        Sanctum::actingAs($b);

        $response = $this->putJson("/api/v1/related-persons/{$person->id}", [
            'name' => 'Hack',
        ]);

        $response->assertStatus(404);
        $this->assertDatabaseHas('related_persons', ['id' => $person->id, 'name' => 'Mamá']);
    }

    public function test_user_only_sees_own_related_people(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        RelatedPerson::create(['user_id'=>$a->id,'name'=>'A','relationship_type'=>'family','status'=>'active']);
        RelatedPerson::create(['user_id'=>$b->id,'name'=>'B','relationship_type'=>'friend','status'=>'active']);

        Sanctum::actingAs($a);
        $response = $this->getJson('/api/v1/related-persons');
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'A');
    }
}
