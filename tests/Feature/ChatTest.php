<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Halaman AI Chat dapat dibuka oleh pengguna yang login.
     */
    public function test_user_can_open_chat_page(): void
    {
        Http::fake([
            '*/api/tags' => Http::response([
                'models' => [
                    ['name' => 'llama3.2:3b'],
                    ['name' => 'qwen2.5-coder:3b'],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('chat.index'));

        $response->assertOk();
        $response->assertViewIs('chat.index');
        $response->assertViewHas('models');
        $response->assertViewHas('ollamaOnline', true);
    }

    /**
     * Pengguna dapat mengirim pesan dan menerima jawaban Ollama.
     */
    public function test_user_can_send_message_to_ollama(): void
    {
        Http::fake([
            '*/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Halo! Saya AI Assistant.',
                ],
            ], 200),
        ]);

        $user = User::factory()->create();

        $session = ChatSession::create([
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => 'llama3.2:3b',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('chat.messages.store', $session), [
                'message' => 'Halo AI!',
                'model' => 'llama3.2:3b',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'session_title' => 'Halo AI!',
                'assistant_message' => [
                    'role' => 'assistant',
                    'content' => 'Halo! Saya AI Assistant.',
                ],
            ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => 'Halo AI!',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Halo! Saya AI Assistant.',
        ]);
    }

    /**
     * Pengguna tidak dapat mengakses sesi milik pengguna lain.
     */
    public function test_user_cannot_send_message_to_another_users_session(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $session = ChatSession::create([
            'user_id' => $owner->id,
            'title' => 'Private Chat',
            'model' => 'llama3.2:3b',
        ]);

        $response = $this->actingAs($anotherUser)
            ->postJson(route('chat.messages.store', $session), [
                'message' => 'Pesan rahasia',
                'model' => 'llama3.2:3b',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('chat_messages', [
            'chat_session_id' => $session->id,
            'content' => 'Pesan rahasia',
        ]);
    }
}