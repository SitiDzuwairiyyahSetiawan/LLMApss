<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class OllamaService
{
    public function listModels(): array
    {
        $baseUrl = rtrim(config('services.ollama.base_url'), '/');

        try {
            $response = Http::timeout(5)
                ->get("$baseUrl/api/tags")
                ->throw()
                ->json();

            return collect($response['models'] ?? [])
                ->pluck('name')
                ->filter(fn ($name) => is_string($name)
                    && !str_contains(strtolower($name), 'embed'))
                ->values()
                ->all();

        } catch (Throwable $e) {
            Log::warning('Failed to retrieve Ollama models', [
                'exception' => $e->getMessage(),
            ]);

            return [];
        }
    }

    public function chat(
        string $model,
        array $messages,
        array $options = []
    ): string {
        $baseUrl = rtrim(config('services.ollama.base_url'), '/');
        $timeout = config('services.ollama.timeout', 120);

        // Siapkan opsi yang didukung Ollama.
        $ollamaOptions = [];

        if (isset($options['temperature'])) {
            $ollamaOptions['temperature'] = $options['temperature'];
        }

        if (isset($options['top_p'])) {
            $ollamaOptions['top_p'] = $options['top_p'];
        }

        if (isset($options['num_ctx'])) {
            $ollamaOptions['num_ctx'] = $options['num_ctx'];
        }

        // Ollama menggunakan num_predict untuk batas token output.
        if (isset($options['max_tokens'])) {
            $ollamaOptions['num_predict'] = $options['max_tokens'];
        }

        // Payload utama.
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
        ];

        // Sertakan options hanya jika ada opsi yang dikirim.
        if (!empty($ollamaOptions)) {
            $payload['options'] = $ollamaOptions;
        }

        try {
            $response = Http::timeout($timeout)
                ->post("$baseUrl/api/chat", $payload)
                ->throw()
                ->json();

            if (
                isset($response['message']['content']) &&
                is_string($response['message']['content'])
            ) {
                return rtrim($response['message']['content'], "\n\r");
            }

            throw new RuntimeException(
                'Ollama memberikan response yang tidak valid.'
            );

        } catch (Throwable $e) {
            Log::error('Ollama chat request error', [
                'exception' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Gagal menghubungi Ollama: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
}