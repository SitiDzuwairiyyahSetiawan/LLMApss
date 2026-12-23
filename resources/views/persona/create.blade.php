@extends('adminlte::page')

@section('title', 'Tambah Persona')

@section('content_header')
    <h1>Tambah Persona AI</h1>
@stop

@section('content')

<div class="card">
    <div class="card-body">

        <form action="{{ route('personas.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label">Nama Persona</label>
                <input type="text"
                       name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}"
                       maxlength="100"
                       required>

                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <input type="text"
                       name="description"
                       class="form-control"
                       value="{{ old('description') }}"
                       maxlength="255">
            </div>

            <div class="mb-3">
                <label class="form-label">System Prompt</label>
                <textarea name="system_prompt"
                          class="form-control @error('system_prompt') is-invalid @enderror"
                          rows="5"
                          maxlength="5000"
                          required>{{ old('system_prompt') }}</textarea>

                @error('system_prompt')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Default Model</label>
                <input type="text"
                       name="default_model"
                       class="form-control"
                       value="{{ old('default_model') }}"
                       placeholder="Contoh: llama3.2:3b">
            </div>

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">Temperature (0–2)</label>
                    <input type="number"
                           name="temperature"
                           class="form-control"
                           min="0"
                           max="2"
                           step="0.1"
                           value="{{ old('temperature', 0.7) }}"
                           required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Top P (0–1)</label>
                    <input type="number"
                           name="top_p"
                           class="form-control"
                           min="0"
                           max="1"
                           step="0.1"
                           value="{{ old('top_p', 0.9) }}"
                           required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Num Context</label>
                    <input type="number"
                           name="num_ctx"
                           class="form-control"
                           min="512"
                           max="32768"
                           value="{{ old('num_ctx', 4096) }}"
                           required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Max Tokens</label>
                    <input type="number"
                           name="max_tokens"
                           class="form-control"
                           min="1"
                           value="{{ old('max_tokens') }}"
                           placeholder="Kosongkan jika default">
                </div>

            </div>

            <div class="form-check mb-3">
                <input type="checkbox"
                       name="is_default"
                       value="1"
                       class="form-check-input"
                       id="is_default">

                <label class="form-check-label" for="is_default">
                    Jadikan Persona Default
                </label>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i>
                Simpan Persona
            </button>

            <a href="{{ route('personas.index') }}"
               class="btn btn-secondary">
                Kembali
            </a>

        </form>

    </div>
</div>

@stop