@extends('adminlte::auth.auth-page', ['auth_type' => 'register'])

@section('auth_header', 'Register Akun LLMApps')

@section('auth_body')

    <form method="POST" action="{{ route('register') }}">
        @csrf

        {{-- Name --}}
        <div class="input-group mb-3">
            <input
                type="text"
                name="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name') }}"
                placeholder="Nama Lengkap"
                required
                autofocus
                autocomplete="name"
            >

            <div class="input-group-text">
                <span class="bi bi-person"></span>
            </div>

            @error('name')
                <div class="invalid-feedback">
                    {{ $message }}
                </div>
            @enderror
        </div>

        {{-- Email --}}
        <div class="input-group mb-3">
            <input
                type="email"
                name="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email') }}"
                placeholder="Email"
                required
                autocomplete="username"
            >

            <div class="input-group-text">
                <span class="bi bi-envelope"></span>
            </div>

            @error('email')
                <div class="invalid-feedback">
                    {{ $message }}
                </div>
            @enderror
        </div>

        {{-- Password --}}
        <div class="input-group mb-3">
            <input
                type="password"
                name="password"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="Password"
                required
                autocomplete="new-password"
            >

            <div class="input-group-text">
                <span class="bi bi-lock"></span>
            </div>

            @error('password')
                <div class="invalid-feedback">
                    {{ $message }}
                </div>
            @enderror
        </div>

        {{-- Confirm Password --}}
        <div class="input-group mb-3">
            <input
                type="password"
                name="password_confirmation"
                class="form-control @error('password_confirmation') is-invalid @enderror"
                placeholder="Konfirmasi Password"
                required
                autocomplete="new-password"
            >

            <div class="input-group-text">
                <span class="bi bi-lock-fill"></span>
            </div>

            @error('password_confirmation')
                <div class="invalid-feedback">
                    {{ $message }}
                </div>
            @enderror
        </div>

        {{-- Register Button --}}
        <div class="row">
            <div class="col-12">
                <button type="submit" class="btn btn-primary w-100">
                    Register
                </button>
            </div>
        </div>

    </form>

@stop

@section('auth_footer')

    <p class="mb-0">
        <a href="{{ route('login') }}" class="text-center">
            Already registered? Login
        </a>
    </p>

@stop