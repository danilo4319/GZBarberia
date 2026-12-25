@extends('layouts.cliente')

@section('title', $cliente ? 'Tarjeta de ' . $cliente->nombre . ' — GZ Barber Studio' : 'Tarjeta de Fidelidad — GZ Barber Studio')

@section('content')
    <header style="text-align: center; padding-top: 0.25rem;">
        <x-gz-logo size="md" />
    </header>

    @if (session('success'))
        <div class="gz-alert gz-alert--ok" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" style="flex-shrink:0; margin-top:1px;">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="gz-alert gz-alert--danger" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" style="flex-shrink:0; margin-top:1px;">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if (! $cliente || ! $tarjeta)
        {{-- Acceso / Registro rápido de Cliente --}}
        <section class="gz-panel gz-panel--gold-glow gz-corners">
            <div style="text-align: center; margin-bottom: 1.25rem; position: relative; z-index: 1;">
                <span class="gz-badge">Tarjeta de Fidelidad {{ $anioActual }}</span>
                <h1 style="margin: 0.7rem 0 0.35rem; font-family: var(--gz-font-serif); font-size: 1.45rem; color: var(--gz-gold-100);">
                    15 cortes + #16 gratis
                </h1>
                <p style="margin: 0; font-size: 0.86rem; color: var(--gz-text-muted);">
                    Ingresa tu nombre y número de WhatsApp para consultar o activar tu tarjeta personal con código QR.
                </p>
            </div>

            <form method="POST" action="{{ route('cliente.acceder') }}" style="position: relative; z-index: 1;">
                @csrf

                <div class="gz-field">
                    <label class="gz-label" for="nombre">Nombre completo</label>
                    <input
                        id="nombre"
                        name="nombre"
                        type="text"
                        class="gz-input"
                        value="{{ old('nombre') }}"
                        placeholder="Ej. Carlos Hernández"
                        autocomplete="name"
                    >
                    <span class="gz-hint">Requerido si es tu primera vez registrándote.</span>
                </div>

                <div class="gz-field">
                    <label class="gz-label" for="telefono">WhatsApp / Teléfono</label>
                    <div class="gz-phone-group">
                        <span class="gz-phone-prefix">+503</span>
                        <input
                            id="telefono"
                            name="telefono"
                            type="tel"
                            inputmode="tel"
                            class="gz-input tabular-nums"
                            value="{{ old('telefono') }}"
                            placeholder="6312-5586"
                            autocomplete="tel-national"
                            required
                        >
                    </div>
                    <span class="gz-hint">Tu número identifica tu tarjeta de forma única.</span>
                </div>

                <button type="submit" class="gz-btn gz-btn--gold gz-btn--full">
                    Ver mi tarjeta de fidelidad
                </button>
            </form>
        </section>

        {{-- Beneficios rápidos --}}
        <section class="gz-panel" style="padding: 1.05rem 1.2rem;">
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; text-align: center;">
                <div>
                    <div style="font-family: var(--gz-font-serif); font-size: 1.25rem; color: var(--gz-gold-200);" class="tabular-nums">15</div>
                    <div style="font-size: 0.7rem; color: var(--gz-text-muted); margin-top: 0.15rem;">Cortes pagados</div>
                </div>
                <div style="border-left: 1px solid rgba(255,255,255,0.08); border-right: 1px solid rgba(255,255,255,0.08);">
                    <div style="font-family: var(--gz-font-serif); font-size: 1.25rem; color: var(--gz-gold-100);" class="tabular-nums">#16</div>
                    <div style="font-size: 0.7rem; color: var(--gz-text-muted); margin-top: 0.15rem;">Corte GRATIS</div>
                </div>
                <div>
                    <div style="font-family: var(--gz-font-serif); font-size: 1.25rem; color: var(--gz-gold-200);">QR</div>
                    <div style="font-size: 0.7rem; color: var(--gz-text-muted); margin-top: 0.15rem;">Personal único</div>
                </div>
            </div>
        </section>
    @else
        {{-- Vista de Tarjeta de Fidelidad (16 casillas 4x4) --}}
        <section class="gz-loyalty-card" aria-label="Tarjeta de fidelidad de {{ $cliente->nombre }}">
            <div class="gz-card-header">
                <div>
                    <div class="gz-eyebrow tabular-nums">Tarjeta {{ $tarjeta->anio }} · Ciclo #{{ $tarjeta->ciclo }}</div>
                    <h1 class="gz-client-name">{{ $cliente->nombre }}</h1>
                    <div class="gz-client-phone tabular-nums">{{ $cliente->telefono_legible }}</div>
                </div>
                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.35rem;">
                    @if ($tarjeta->estaCanjeada())
                        <span class="gz-badge gz-badge--gold-solid">Canjeada</span>
                    @elseif ($tarjeta->estaListaParaCanje())
                        <span class="gz-badge gz-badge--ok">¡Lista para canje!</span>
                    @else
                        <span class="gz-badge">Activa</span>
                    @endif

                    @if ($soloLectura)
                        <span class="gz-badge" style="font-size: 0.62rem; padding: 0.2rem 0.5rem;">Solo lectura</span>
                    @endif
                </div>
            </div>

            <div class="gz-progress-meta">
                <div class="gz-progress-count tabular-nums">
                    {{ $tarjeta->cortes_pagados }} <span>/ {{ $tarjeta->meta_cortes }} cortes pagados</span>
                </div>
                <div class="gz-eyebrow tabular-nums">{{ $tarjeta->porcentajeProgreso() }}%</div>
            </div>

            <div class="gz-progress-track" role="progressbar" aria-valuenow="{{ $tarjeta->cortes_pagados }}" aria-valuemin="0" aria-valuemax="{{ $tarjeta->meta_cortes }}" aria-label="Progreso de cortes pagados">
                <div class="gz-progress-fill" style="width: {{ $tarjeta->porcentajeProgreso() }}%;"></div>
            </div>

            <p class="gz-progress-note">
                @if ($tarjeta->estaCanjeada())
                    ¡Premio disfrutado! Esta tarjeta fue canjeada el
                    <strong class="tabular-nums">{{ $tarjeta->fecha_canje?->timezone('America/El_Salvador')->format('d/m/Y') ?? '—' }}</strong>.
                @elseif ($tarjeta->estaListaParaCanje())
                    <strong style="color: var(--gz-gold-100);">¡Felicidades!</strong> Completaste tus 15 cortes. Presenta tu código QR en GZ Barber Studio para canjear tu <strong>corte #16 GRATIS</strong>.
                @else
                    Te {{ $tarjeta->cortesRestantes() === 1 ? 'falta' : 'faltan' }}
                    <strong class="tabular-nums" style="color: var(--gz-gold-100);">{{ $tarjeta->cortesRestantes() }}</strong>
                    {{ $tarjeta->cortesRestantes() === 1 ? 'corte' : 'cortes' }} para desbloquear tu corte #16 <strong>GRATIS</strong>.
                @endif
            </p>

            @if ($corteHoy && ! $tarjeta->estaCanjeada())
                <div class="gz-alert gz-alert--ok" style="margin-bottom: 1rem; padding: 0.6rem 0.85rem; font-size: 0.8rem; position: relative; z-index: 1;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true" style="flex-shrink:0;">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>¡Corte de hoy registrado! Recuerda que se acredita 1 corte por día.</span>
                </div>
            @endif

            {{-- Cuadrícula 4x4 (1..15 cortes pagados + #16 GRATIS) --}}
            <div class="gz-stamp-grid" role="list" aria-label="16 casillas de la tarjeta de fidelidad">
                @for ($i = 1; $i <= 16; $i++)
                    @php
                        $registro = $casillas[$i] ?? null;
                        $esGratis = $i === 16;
                    @endphp

                    @if (! $esGratis)
                        <div class="gz-stamp {{ $registro ? 'gz-stamp--filled' : '' }}" role="listitem" aria-label="Casilla {{ $i }} {{ $registro ? 'sellada el ' . $registro->fecha_corte->format('d/m/Y') : 'pendiente' }}">
                            <span class="gz-stamp__num tabular-nums">{{ $i }}</span>
                            @if ($registro)
                                <svg class="gz-stamp__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="6" cy="6" r="3"/>
                                    <circle cx="6" cy="18" r="3"/>
                                    <line x1="20" y1="4" x2="8.12" y2="15.88"/>
                                    <line x1="14.47" y1="14.48" x2="20" y2="20"/>
                                    <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                                </svg>
                                <span class="gz-stamp__date tabular-nums">{{ $registro->fecha_corte->format('d/m') }}</span>
                            @endif
                        </div>
                    @else
                        @php
                            $freeClass = 'gz-stamp--free';
                            if ($registro || $tarjeta->estaCanjeada()) {
                                $freeClass .= ' gz-stamp--free-redeemed';
                            } elseif ($tarjeta->estaListaParaCanje()) {
                                $freeClass .= ' gz-stamp--free-ready';
                            }
                        @endphp
                        <div class="gz-stamp {{ $freeClass }}" role="listitem" aria-label="Casilla 16 gratis {{ $registro ? 'canjeada' : ($tarjeta->estaListaParaCanje() ? 'disponible para canje' : 'premio') }}">
                            <svg class="gz-stamp__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                            </svg>
                            <span class="gz-stamp__label">{{ $registro ? 'CANJEADO' : 'GRATIS' }}</span>
                            @if ($registro)
                                <span class="gz-stamp__date tabular-nums">{{ $registro->fecha_corte->format('d/m') }}</span>
                            @else
                                <span class="gz-stamp__num tabular-nums">#16</span>
                            @endif
                        </div>
                    @endif
                @endfor
            </div>

            <div style="margin-top: 1.15rem; display: flex; flex-direction: column; gap: 0.6rem; position: relative; z-index: 1;">
                <button type="button" class="gz-btn gz-btn--gold gz-btn--full" id="btn-open-qr">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                        <path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2"/>
                    </svg>
                    Mostrar mi código QR
                </button>

                @if ($soloLectura && isset($tarjetaActiva) && $tarjetaActiva)
                    <a href="{{ route('cliente.tarjeta.publica', $tarjetaActiva->codigo_qr) }}" class="gz-btn gz-btn--ghost gz-btn--full gz-btn--sm">
                        Ver tarjeta activa ({{ $tarjetaActiva->anio }} · Ciclo #{{ $tarjetaActiva->ciclo }})
                    </a>
                @elseif (! $soloLectura)
                    <form method="POST" action="{{ route('cliente.salir') }}">
                        @csrf
                        <button type="submit" class="gz-btn gz-btn--ghost gz-btn--full gz-btn--sm">
                            Consultar otro número de WhatsApp
                        </button>
                    </form>
                @endif
            </div>
        </section>

        {{-- Nota de seguridad / validez --}}
        <p style="margin: 0; text-align: center; font-size: 0.76rem; color: var(--gz-text-muted); padding: 0 0.5rem;">
            Los sellos se registran exclusivamente en GZ Barber Studio al finalizar tu corte (máximo 1 corte por día).
        </p>

        @if (! $soloLectura && $historialTarjetas->isNotEmpty())
            <section class="gz-panel" style="padding: 1rem 1.15rem;">
                <div class="gz-eyebrow" style="margin-bottom: 0.65rem;">Tarjetas completadas</div>
                <div class="gz-history-list">
                    @foreach ($historialTarjetas as $past)
                        <a href="{{ route('cliente.tarjeta.publica', $past->codigo_qr) }}" class="gz-history-item">
                            <span>
                                <strong style="color: var(--gz-gold-100);" class="tabular-nums">{{ $past->anio }} · Ciclo #{{ $past->ciclo }}</strong>
                                <span style="display: block; font-size: 0.74rem; color: var(--gz-text-muted);" class="tabular-nums">
                                    Canjeada el {{ $past->fecha_canje?->timezone('America/El_Salvador')->format('d/m/Y') ?? '—' }}
                                </span>
                            </span>
                            <span class="gz-badge gz-badge--gold-solid">Canjeada</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Modal nativo con el QR personal único (qrcode.js) --}}
        <dialog id="gz-qr-modal" class="gz-dialog" aria-labelledby="gz-qr-modal-title">
            <div class="gz-dialog__head">
                <div>
                    <div class="gz-eyebrow">Presenta este código al barbero</div>
                    <h2 id="gz-qr-modal-title" class="gz-dialog__title">{{ $cliente->nombre }}</h2>
                </div>
                <button type="button" class="gz-dialog__close" id="btn-close-qr" aria-label="Cerrar código QR">&times;</button>
            </div>

            <div class="gz-qr-frame">
                <div id="gz-qrcode" aria-label="Código QR personal de la tarjeta"></div>
            </div>

            <div class="gz-qr-code-text tabular-nums" id="gz-qr-uuid">{{ $tarjeta->codigo_qr }}</div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.55rem;">
                <button type="button" class="gz-btn gz-btn--ghost gz-btn--sm" id="btn-copy-link" data-url="{{ route('cliente.tarjeta.publica', $tarjeta->codigo_qr) }}">
                    Copiar enlace
                </button>
                <button type="button" class="gz-btn gz-btn--gold gz-btn--sm" id="btn-done-qr">
                    Listo
                </button>
            </div>
        </dialog>
    @endif
@endsection

@if ($cliente && $tarjeta)
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script>
            (() => {
                const modal = document.getElementById('gz-qr-modal');
                const openBtn = document.getElementById('btn-open-qr');
                const closeBtn = document.getElementById('btn-close-qr');
                const doneBtn = document.getElementById('btn-done-qr');
                const copyBtn = document.getElementById('btn-copy-link');
                const qrContainer = document.getElementById('gz-qrcode');
                const qrUrl = @json(route('cliente.tarjeta.publica', $tarjeta->codigo_qr));
                let qrRendered = false;

                const renderQr = () => {
                    if (qrRendered || !qrContainer) return;
                    qrContainer.innerHTML = '';
                    if (typeof window.QRCode === 'function') {
                        new window.QRCode(qrContainer, {
                            text: qrUrl,
                            width: 220,
                            height: 220,
                            colorDark: '#0b0b0e',
                            colorLight: '#ffffff',
                            correctLevel: window.QRCode.CorrectLevel.H,
                        });
                        qrRendered = true;
                    } else {
                        const fallback = document.createElement('p');
                        fallback.style.color = '#111';
                        fallback.style.fontSize = '12px';
                        fallback.style.textAlign = 'center';
                        fallback.style.margin = '0';
                        fallback.textContent = 'Muestra el código UUID debajo al barbero.';
                        qrContainer.appendChild(fallback);
                    }
                };

                const openModal = () => {
                    if (!modal) return;
                    renderQr();
                    if (typeof modal.showModal === 'function') {
                        modal.showModal();
                    } else {
                        modal.setAttribute('open', 'open');
                    }
                };

                const closeModal = () => {
                    if (!modal) return;
                    if (typeof modal.close === 'function') {
                        modal.close();
                    } else {
                        modal.removeAttribute('open');
                    }
                };

                openBtn?.addEventListener('click', openModal);
                closeBtn?.addEventListener('click', closeModal);
                doneBtn?.addEventListener('click', closeModal);

                // Light dismiss al tocar fuera del contenido del dialog
                modal?.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        closeModal();
                    }
                });

                copyBtn?.addEventListener('click', async () => {
                    const url = copyBtn.getAttribute('data-url') || qrUrl;
                    try {
                        await navigator.clipboard.writeText(url);
                        const original = copyBtn.textContent;
                        copyBtn.textContent = '¡Copiado!';
                        setTimeout(() => { copyBtn.textContent = original; }, 1800);
                    } catch {
                        window.prompt('Copia el enlace de tu tarjeta:', url);
                    }
                });
            })();
        </script>
    @endpush
@endif
