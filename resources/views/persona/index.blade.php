@extends('adminlte::page')

@section('title', 'Manajemen Persona AI')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Manajemen Persona AI</h1>

        <a href="{{ route('personas.create') }}"
           class="btn btn-primary">
            <i class="bi bi-plus-lg"></i>
            Tambah Persona
        </a>
    </div>
@stop

@section('content')

<div class="container-fluid">

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Persona AI</h3>
        </div>

        <div class="card-body">

            @forelse ($personas as $persona)

                <div class="card mb-3 border">
                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>
                                <h5 class="fw-bold">
                                    {{ $persona->name }}

                                    @if ($persona->is_default)
                                        <span class="badge bg-success">
                                            Default
                                        </span>
                                    @endif
                                </h5>

                                <p class="text-muted mb-2">
                                    {{ $persona->description ?? 'Tidak ada deskripsi.' }}
                                </p>

                                <small class="text-muted">
                                    Model:
                                    {{ $persona->default_model ?? 'Mengikuti model chat' }}
                                </small>
                            </div>

                            <div class="d-flex gap-2">

                                <a href="{{ route('personas.edit', $persona) }}"
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                    Edit
                                </a>

                                <form action="{{ route('personas.destroy', $persona) }}"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus Persona ini?')">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                        Hapus
                                    </button>
                                </form>

                            </div>
                        </div>

                        <hr>

                        <div class="row">
                            <div class="col-md-3">
                                <small class="text-muted">Temperature</small>
                                <div>{{ $persona->temperature }}</div>
                            </div>

                            <div class="col-md-3">
                                <small class="text-muted">Top P</small>
                                <div>{{ $persona->top_p }}</div>
                            </div>

                            <div class="col-md-3">
                                <small class="text-muted">Num Context</small>
                                <div>{{ $persona->num_ctx }}</div>
                            </div>

                            <div class="col-md-3">
                                <small class="text-muted">Max Tokens</small>
                                <div>{{ $persona->max_tokens ?? 'Default' }}</div>
                            </div>
                        </div>

                    </div>
                </div>

            @empty

                <div class="text-center text-muted py-5">
                    <i class="bi bi-robot display-3"></i>
                    <h5 class="mt-3">Belum Ada Persona AI</h5>
                    <p>Buat Persona pertama untuk mulai mengatur karakter AI.</p>

                    <a href="{{ route('personas.create') }}"
                       class="btn btn-primary">
                        Buat Persona
                    </a>
                </div>

            @endforelse

        </div>
    </div>

</div>

@stop