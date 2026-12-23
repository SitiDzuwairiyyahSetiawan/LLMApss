<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PersonaController extends Controller
{
    /**
     * Menampilkan daftar persona milik user.
     */
    public function index(): View|JsonResponse
    {
        $personas = Auth::user()
            ->aiPersonas()
            ->latest()
            ->get();

        if (request()->expectsJson()) {
            return response()->json($personas);
        }

        return view('persona.index', compact('personas'));
    }

    /**
     * Menampilkan form pembuatan persona.
     */
    public function create(): View
    {
        return view('persona.create');
    }

    /**
     * Menyimpan persona baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'system_prompt' => ['required', 'string', 'max:5000'],
            'default_model' => ['nullable', 'string', 'max:100'],
            'temperature' => ['required', 'numeric', 'between:0,2'],
            'top_p' => ['required', 'numeric', 'between:0,1'],
            'num_ctx' => ['required', 'integer', 'min:512', 'max:32768'],
            'max_tokens' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');

        $persona = Auth::user()
            ->aiPersonas()
            ->create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Persona berhasil dibuat.',
                'data' => $persona,
            ], 201);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona berhasil dibuat.');
    }

    /**
     * Menampilkan form edit persona.
     */
    public function edit(AiPersona $persona): View
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        return view('persona.edit', compact('persona'));
    }

    /**
     * Memperbarui persona.
     */
    public function update(
        Request $request,
        AiPersona $persona
    ): JsonResponse|RedirectResponse {
        abort_unless($persona->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'system_prompt' => ['required', 'string', 'max:5000'],
            'default_model' => ['nullable', 'string', 'max:100'],
            'temperature' => ['required', 'numeric', 'between:0,2'],
            'top_p' => ['required', 'numeric', 'between:0,1'],
            'num_ctx' => ['required', 'integer', 'min:512', 'max:32768'],
            'max_tokens' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');

        $persona->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Persona berhasil diperbarui.',
                'data' => $persona,
            ]);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona berhasil diperbarui.');
    }

    /**
     * Menghapus persona.
     */
    public function destroy(
        Request $request,
        AiPersona $persona
    ): JsonResponse|RedirectResponse {
        abort_unless($persona->user_id === Auth::id(), 403);

        $persona->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Persona berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona berhasil dihapus.');
    }
}