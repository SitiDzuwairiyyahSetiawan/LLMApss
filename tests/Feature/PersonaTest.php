<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Data Persona valid untuk pengujian.
     */
    private function validPersonaData(): array
    {
        return [
            'name' => 'Friendly Assistant',
            'description' => 'Asisten AI yang ramah.',
            'system_prompt' => 'Kamu adalah asisten AI yang ramah dan membantu.',
            'default_model' => 'llama3.2:3b',
            'temperature' => 0.7,
            'top_p' => 0.9,
            'num_ctx' => 4096,
            'max_tokens' => 2048,
            'is_default' => false,
        ];
    }

    /**
     * Persona berhasil dibuat.
     */
    public function test_user_can_create_persona(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('personas.store'), $this->validPersonaData());

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Persona berhasil dibuat.',
            ]);

        $this->assertDatabaseHas('ai_personas', [
            'user_id' => $user->id,
            'name' => 'Friendly Assistant',
        ]);
    }

    /**
     * Temperature di atas batas maksimal harus ditolak.
     */
    public function test_temperature_above_maximum_returns_422(): void
    {
        $user = User::factory()->create();

        $data = $this->validPersonaData();
        $data['temperature'] = 2.5;

        $response = $this->actingAs($user)
            ->postJson(route('personas.store'), $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['temperature']);

        $this->assertDatabaseCount('ai_personas', 0);
    }

    /**
     * Top P di atas batas maksimal harus ditolak.
     */
    public function test_top_p_above_maximum_returns_422(): void
    {
        $user = User::factory()->create();

        $data = $this->validPersonaData();
        $data['top_p'] = 1.2;

        $response = $this->actingAs($user)
            ->postJson(route('personas.store'), $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['top_p']);

        $this->assertDatabaseCount('ai_personas', 0);
    }

    /**
     * Pengguna tidak boleh mengakses Persona milik pengguna lain.
     */
    public function test_user_cannot_access_another_users_persona(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $persona = $owner->aiPersonas()->create(
            $this->validPersonaData()
        );

        $response = $this->actingAs($otherUser)
            ->putJson(route('personas.update', $persona), [
                ...$this->validPersonaData(),
                'name' => 'Modified Persona',
            ]);

        $response->assertStatus(403);

        $this->assertDatabaseHas('ai_personas', [
            'id' => $persona->id,
            'name' => 'Friendly Assistant',
        ]);
    }
}