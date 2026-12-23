@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>AI Chat</h1>
        <span class="badge {{ $ollamaOnline ? 'bg-success' : 'bg-danger' }}">
            <i class="bi bi-circle-fill me-1"></i>
            Ollama {{ $ollamaOnline ? 'Online' : 'Offline' }}
        </span>
    </div>
@stop

@section('content')
<div class="container-fluid">
    <div class="row" style="min-height: 70vh;">

        {{-- Sidebar Riwayat Chat --}}
        <div class="col-md-4 col-lg-3 mb-3">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="bi bi-chat-left-text me-1"></i>
                        Riwayat Chat
                    </h3>
                </div>

                <div class="card-body">
                    <form action="{{ route('chat.sessions.store') }}"
                          method="POST"
                          class="mb-3">
                        @csrf

                        <label for="newChatModel" class="form-label">
                            Model AI
                        </label>

                        <select name="model"
                                id="newChatModel"
                                class="form-select mb-2">
                            @foreach ($models as $model)
                                <option value="{{ $model }}">
                                    {{ $model }}
                                </option>
                            @endforeach
                        </select>

                        <label for="newChatPersona" class="form-label">
                            Persona AI
                        </label>

                        <select name="ai_persona_id"
                                id="newChatPersona"
                                class="form-select mb-2">
                            <option value="">Default Assistant</option>

                            @foreach ($personas as $persona)
                                <option value="{{ $persona->id }}">
                                    {{ $persona->name }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-plus-lg me-1"></i>
                            Chat Baru
                        </button>
                    </form>

                    <hr>

                    <div class="list-group">
                        @forelse ($sessions as $session)
                            <div class="list-group-item
                                {{ $activeSession && $activeSession->id === $session->id ? 'active' : '' }}
                                d-flex justify-content-between align-items-center">

                                <a href="{{ route('chat.index', ['session' => $session->id]) }}"
                                   class="text-decoration-none flex-grow-1
                                   {{ $activeSession && $activeSession->id === $session->id ? 'text-white' : 'text-body' }}">
                                    <div class="fw-semibold text-truncate">
                                        {{ $session->title }}
                                    </div>

                                    <small>
                                        {{ $session->updated_at->format('d/m/Y H:i') }}
                                    </small>
                                </a>

                                <form action="{{ route('chat.sessions.destroy', $session) }}"
                                      method="POST"
                                      onsubmit="return confirm('Hapus percakapan ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="btn btn-sm {{ $activeSession && $activeSession->id === $session->id ? 'btn-light' : 'btn-outline-danger' }}"
                                            title="Hapus chat">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="text-center text-muted py-3">
                                <i class="bi bi-chat-square-text fs-2"></i>
                                <p class="mt-2 mb-0">
                                    Belum ada riwayat chat.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Area Percakapan --}}
        <div class="col-md-8 col-lg-9">
            <div class="card h-100">

                @if ($activeSession)
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title text-truncate">
                            <i class="bi bi-robot me-1"></i>
                            {{ $activeSession->title }}
                        </h3>

                        <select id="chatModel"
                                class="form-select form-select-sm"
                                style="max-width: 220px;">
                            @foreach ($models as $model)
                                <option value="{{ $model }}"
                                    {{ $activeSession->model === $model ? 'selected' : '' }}>
                                    {{ $model }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="card-body d-flex flex-column">
                        <div id="chatMessages"
                             class="flex-grow-1 overflow-auto mb-3"
                             style="min-height: 350px; max-height: 55vh;">

                            @forelse ($activeSession->messages as $message)
                                <div class="d-flex mb-3
                                    {{ $message->role === 'user' ? 'justify-content-end' : 'justify-content-start' }}">

                                    <div class="p-3 rounded-3
                                        {{ $message->role === 'user' ? 'bg-primary text-white' : 'bg-body-secondary text-body' }}"
                                        style="max-width: 85%; white-space: pre-wrap; overflow-wrap: anywhere;">

                                        <div class="small fw-bold mb-1">
                                            {{ $message->role === 'user' ? 'Anda' : 'AI Assistant' }}
                                        </div>

                                        @if ($message->role === 'assistant')
                                            @php
                                                $decoded = json_decode($message->content, true);
                                                $displayContent = is_array($decoded) && isset($decoded['jawaban'])
                                                    ? $decoded['jawaban']
                                                    : $message->content;
                                            @endphp

                                            {{ $displayContent }}
                                        @else
                                            {{ $message->content }}
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div id="emptyChat"
                                     class="text-center text-muted py-5">
                                    <i class="bi bi-robot display-4"></i>
                                    <h5 class="mt-3">Mulai Percakapan</h5>
                                    <p>Kirim pesan untuk mulai berbicara dengan AI.</p>
                                </div>
                            @endforelse
                        </div>

                        <div id="chatError"
                             class="alert alert-danger d-none"
                             role="alert"></div>

                        <form id="chatForm">
                            @csrf

                            <div class="input-group">
                                <textarea id="messageInput"
                                          class="form-control"
                                          rows="2"
                                          placeholder="Ketik pesan Anda..."
                                          maxlength="10000"
                                          required></textarea>

                                <button type="submit"
                                        id="sendButton"
                                        class="btn btn-primary">
                                    <i class="bi bi-send"></i>
                                    Kirim
                                </button>
                            </div>

                            <small class="text-muted">
                                Tekan Enter untuk mengirim, Shift + Enter untuk baris baru.
                            </small>
                        </form>
                    </div>

                @else
                    <div class="card-body d-flex flex-column justify-content-center align-items-center text-center"
                         style="min-height: 450px;">

                        <i class="bi bi-chat-square-dots display-1 text-primary"></i>

                        <h3 class="mt-3">Selamat Datang di AI Chat</h3>

                        <p class="text-muted">
                            Buat percakapan baru untuk mulai menggunakan AI.
                        </p>

                        <form action="{{ route('chat.sessions.store') }}"
                              method="POST">
                            @csrf

                            <input type="hidden"
                                   name="model"
                                   value="{{ $models[0] ?? config('services.ollama.default_model') }}">

                            <div class="mb-3 text-start">
                                <label for="welcomePersona" class="form-label">
                                    Pilih Persona AI
                                </label>

                                <select name="ai_persona_id"
                                        id="welcomePersona"
                                        class="form-select">
                                    <option value="">Default Assistant</option>

                                    @foreach ($personas as $persona)
                                        <option value="{{ $persona->id }}">
                                            {{ $persona->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-lg me-1"></i>
                                Mulai Chat Baru
                            </button>
                        </form>
                    </div>
                @endif

            </div>
        </div>
    </div>
</div>
@stop

@if ($activeSession)
    @section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chatForm = document.getElementById('chatForm');
            const messageInput = document.getElementById('messageInput');
            const sendButton = document.getElementById('sendButton');
            const chatMessages = document.getElementById('chatMessages');
            const chatError = document.getElementById('chatError');
            const chatModel = document.getElementById('chatModel');

            const csrfToken = chatForm.querySelector(
                'input[name="_token"]'
            ).value;

            const sendUrl = @json(route(
                'chat.messages.store',
                ['chatSession' => $activeSession->id]
            ));

            // Mengambil teks jawaban dari JSON.
            function getDisplayAnswer(content) {
                try {
                    const parsed = JSON.parse(content);

                    if (
                        parsed &&
                        typeof parsed === 'object' &&
                        typeof parsed.jawaban === 'string'
                    ) {
                        return parsed.jawaban;
                    }

                    return content;
                } catch (error) {
                    return content;
                }
            }

            function addMessage(role, content) {
                const wrapper = document.createElement('div');

                wrapper.className = 'd-flex mb-3 ' +
                    (role === 'user'
                        ? 'justify-content-end'
                        : 'justify-content-start');

                const bubble = document.createElement('div');

                bubble.className = 'p-3 rounded-3 ' +
                    (role === 'user'
                        ? 'bg-primary text-white'
                        : 'bg-body-secondary text-body');

                bubble.style.maxWidth = '85%';
                bubble.style.whiteSpace = 'pre-wrap';
                bubble.style.overflowWrap = 'anywhere';

                const label = document.createElement('div');
                label.className = 'small fw-bold mb-1';

                label.textContent = role === 'user'
                    ? 'Anda'
                    : 'AI Assistant';

                const text = document.createElement('div');

                // Tampilkan hanya jawaban, bukan seluruh JSON.
                text.textContent = role === 'assistant'
                    ? getDisplayAnswer(content)
                    : content;

                bubble.appendChild(label);
                bubble.appendChild(text);

                wrapper.appendChild(bubble);
                chatMessages.appendChild(wrapper);

                chatMessages.scrollTop = chatMessages.scrollHeight;

                return wrapper;
            }

            chatMessages.scrollTop = chatMessages.scrollHeight;

            chatForm.addEventListener('submit', async function (event) {
                event.preventDefault();

                const message = messageInput.value.trim();

                if (!message || sendButton.disabled) {
                    return;
                }

                chatError.classList.add('d-none');
                chatError.textContent = '';

                const emptyChat = document.getElementById('emptyChat');

                if (emptyChat) {
                    emptyChat.remove();
                }

                addMessage('user', message);

                messageInput.value = '';
                messageInput.disabled = true;
                sendButton.disabled = true;

                const originalButton = sendButton.innerHTML;
                sendButton.textContent = 'Mengirim...';

                const loadingMessage = addMessage(
                    'assistant',
                    'AI sedang berpikir...'
                );

                try {
                    const response = await fetch(sendUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            message: message,
                            model: chatModel.value
                        })
                    });

                    const data = await response.json();

                    loadingMessage.remove();

                    if (!response.ok) {
                        throw new Error(
                            data.message ||
                            'Terjadi kesalahan saat mengirim pesan.'
                        );
                    }

                    if (
                        !data.assistant_message ||
                        typeof data.assistant_message.content !== 'string'
                    ) {
                        throw new Error(
                            'Format respons dari server tidak sesuai.'
                        );
                    }

                    // JSON lengkap tetap diterima dari server.
                    // addMessage hanya menampilkan nilai jawaban.
                    addMessage(
                        'assistant',
                        data.assistant_message.content
                    );

                    const title = document.querySelector(
                        '.card-header .card-title'
                    );

                    if (title && data.session_title) {
                        title.textContent = data.session_title;
                    }

                } catch (error) {
                    loadingMessage.remove();

                    chatError.textContent = error.message;
                    chatError.classList.remove('d-none');

                } finally {
                    messageInput.disabled = false;
                    sendButton.disabled = false;
                    sendButton.innerHTML = originalButton;
                    messageInput.focus();
                }
            });

            messageInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && !event.shiftKey) {
                    event.preventDefault();
                    chatForm.requestSubmit();
                }
            });
        });
    </script>
    @stop
@endif
