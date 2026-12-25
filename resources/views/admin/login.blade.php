@extends('layouts.admin')

@section('title', 'Acceso Barbero — GZ Barber Studio')

@section('content')
    <main style="min-height: calc(100vh - 5rem); display: flex; align-items: center; justify-content: center;">
        <div style="width: 100%; max-width: 410px;">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <x-gz-logo size="md" subtitle="PANEL INTERNO" />
            </div>

            <section class="gz-panel gz-panel--gold-glow gz-corners">
                <div style="position: relative; z-index: 1;">
                    <div style="text-align: center; margin-bottom: 1.2rem;">
                        <span class="gz-badge">Acceso autorizado</span>
                        <h1 style="margin: 0.65rem 0 0.25rem; font-family: var(--gz-font-serif); font-size: 1.3rem; color: var(--gz-gold-100);">
                            Consola de Barbería
                        </h1>
                        <p style="margin: 0; font-size: 0.83rem; color: var(--gz-text-muted);">
                            Exclusivo para administradores y barberos de GZ Barber Studio.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="gz-alert gz-alert--ok" role="status" style="margin-bottom: 1rem;">
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="gz-alert gz-alert--danger" role="alert" style="margin-bottom: 1rem;">
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.post') }}">
                        @csrf

                        <div class="gz-field">
                            <label class="gz-label" for="email">Correo electrónico</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                class="gz-input"
                                value="{{ old('email') }}"
                                placeholder="admin@gzbarber.sv"
                                autocomplete="username"
                                required
                                autofocus
                            >
                        </div>

                        <div class="gz-field">
                            <label class="gz-label" for="password">Contraseña</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                class="gz-input"
                                placeholder="••••••••"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.83rem; color: var(--gz-text-muted); margin-bottom: 1.15rem; cursor: pointer;">
                            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} style="accent-color: #d4ae61;">
                            Mantener sesión iniciada
                        </label>

                        <button type="submit" class="gz-btn gz-btn--gold gz-btn--full">
                            Entrar al panel
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </main>
@endsection
