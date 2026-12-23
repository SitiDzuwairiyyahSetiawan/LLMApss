<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Services\OllamaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Throwable;

class ChatController extends Controller
{
    public function __construct(
        protected OllamaService $ollama
    ) {}

    /**
     * Membuat system prompt enterprise dan memasukkan dokumen.
     */
    private function buildSystemPrompt(?string $personaPrompt = null): string
    {
        $promptPath = resource_path('prompts/bank_assistant.txt');
        $policyPath = resource_path('prompts/bank_policy.txt');

        if (!file_exists($promptPath) || !file_exists($policyPath)) {
            throw new RuntimeException(
                'File system prompt atau dokumen kebijakan bank tidak ditemukan.'
            );
        }

        $enterprisePrompt = file_get_contents($promptPath);
        $bankPolicy = file_get_contents($policyPath);

        if ($enterprisePrompt === false || $bankPolicy === false) {
            throw new RuntimeException(
                'Gagal membaca file prompt atau dokumen kebijakan.'
            );
        }

        return trim(
            ($personaPrompt ? $personaPrompt . "\n\n" : '')
            . $enterprisePrompt
            . "\n\nDOKUMEN SUMBER BANK:\n"
            . $bankPolicy
        );
    }

    /**
     * Menampilkan halaman AI Chat.
     */
    public function index(Request $request)
    {
        $sessions = ChatSession::where('user_id', Auth::id())
            ->with(['messages', 'aiPersona'])
            ->latest()
            ->get();

        $activeSession = null;

        if ($request->filled('session')) {
            $activeSession = $sessions->firstWhere(
                'id',
                (int) $request->query('session')
            );
        }

        if (!$activeSession) {
            $activeSession = $sessions->first();
        }

        $models = $this->ollama->listModels();
        $ollamaOnline = !empty($models);

        if (empty($models)) {
            $models = [
                config('services.ollama.default_model')
            ];
        }

        $personas = Auth::user()
            ->aiPersonas()
            ->latest()
            ->get();

        return view('chat.index', compact(
            'sessions',
            'activeSession',
            'models',
            'ollamaOnline',
            'personas'
        ));
    }

    /**
     * Membuat sesi chat baru.
     */
    public function storeSession(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'model' => ['nullable', 'string', 'max:100'],
            'ai_persona_id' => ['nullable', 'integer'],
        ]);

        $persona = null;

        if (!empty($validated['ai_persona_id'])) {
            $persona = Auth::user()
                ->aiPersonas()
                ->findOrFail($validated['ai_persona_id']);
        }

        $systemPrompt = $this->buildSystemPrompt(
            $persona?->system_prompt
        );

        $session = ChatSession::create([
            'user_id' => Auth::id(),
            'ai_persona_id' => $persona?->id,
            'title' => 'New Chat',

            'model' => $persona?->default_model
                ?? $validated['model']
                ?? config('services.ollama.default_model'),

            'system_prompt' => $systemPrompt,

            // Temperature 0.0 untuk jawaban faktual dan konsisten.
            'temperature' => 0.0,

            'top_p' => $persona?->top_p ?? 0.9,
            'num_ctx' => $persona?->num_ctx ?? 4096,
            'max_tokens' => $persona?->max_tokens,
        ]);

        return redirect()->route('chat.index', [
            'session' => $session->id,
        ]);
    }

    /**
     * Menghapus sesi chat.
     */
    public function destroySession(
        ChatSession $chatSession
    ): RedirectResponse {
        abort_unless(
            $chatSession->user_id === Auth::id(),
            403
        );

        $chatSession->delete();

        return redirect()->route('chat.index');
    }

    /**
     * Mengirim pesan ke Ollama dan menyimpan jawabannya.
     */
    public function storeMessage(
        Request $request,
        ChatSession $chatSession
    ): JsonResponse {
        abort_unless(
            $chatSession->user_id === Auth::id(),
            403
        );

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
            'model' => ['nullable', 'string', 'max:100'],
        ]);

        $userMessage = null;

        try {
            // Pastikan system prompt tersedia.
            if (empty($chatSession->system_prompt)) {
                $chatSession->system_prompt = $this->buildSystemPrompt(
                    $chatSession->aiPersona?->system_prompt
                );
            }

            // Simpan pesan pengguna.
            $userMessage = $chatSession->messages()->create([
                'role' => 'user',
                'content' => trim($validated['message']),
            ]);

            if (!empty($validated['model'])) {
                $chatSession->model = $validated['model'];
            }

            if ($chatSession->title === 'New Chat') {
                $chatSession->title = mb_substr(
                    trim($validated['message']),
                    0,
                    50
                );
            }

            $chatSession->save();

            // Ambil seluruh riwayat percakapan.
            $messages = $chatSession->messages()
                ->orderBy('id')
                ->get()
                ->map(fn ($message) => [
                    'role' => $message->role,
                    'content' => $message->content,
                ])
                ->all();

            // Tambahkan system prompt enterprise.
            array_unshift($messages, [
                'role' => 'system',
                'content' => $chatSession->system_prompt,
            ]);

            // Opsi model.
            $options = [
                'temperature' => 0.0,
                'top_p' => $chatSession->top_p ?? 0.9,
                'num_ctx' => $chatSession->num_ctx ?? 4096,
            ];

            if ($chatSession->max_tokens !== null) {
                $options['max_tokens'] = $chatSession->max_tokens;
            }

            // Panggil Ollama.
            $reply = $this->ollama->chat(
                $chatSession->model,
                $messages,
                $options
            );

            // Validasi JSON mentah dari AI.
            $result = json_decode($reply, true);

            if (
                !is_array($result)
                || !isset($result['jawaban'])
                || !is_string($result['jawaban'])
                || !isset($result['sumber_ditemukan'])
                || !is_bool($result['sumber_ditemukan'])
                || !isset($result['tingkat_keyakinan'])
                || !in_array(
                    $result['tingkat_keyakinan'],
                    ['tinggi', 'sedang', 'rendah'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Jawaban AI tidak sesuai format JSON yang diwajibkan.'
                );
            }

            // Simpan JSON yang sudah tervalidasi.
            $cleanReply = json_encode(
                $result,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $assistantMessage = $chatSession->messages()->create([
                'role' => 'assistant',
                'content' => $cleanReply,
            ]);

            return response()->json([
                'success' => true,
                'user_message' => $userMessage,
                'assistant_message' => $assistantMessage,
                'session_title' => $chatSession->title,
            ]);

        } catch (Throwable $e) {
            if ($userMessage) {
                $userMessage->delete();
            }

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan jawaban JSON dari Ollama. '
                    . $e->getMessage(),
            ], 502);
        }
    }
}
