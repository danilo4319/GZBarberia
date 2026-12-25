@extends('layouts.admin')

@section('title', 'Panel de Control — GZ Barber Studio')

@section('content')
    {{-- Barra superior --}}
    <header class="gz-admin-topbar">
        <div class="gz-admin-meta">
            <x-gz-logo size="compact" :inline="true" subtitle="PANEL BARBERO" />
        </div>

        <div class="gz-admin-meta">
            <div style="text-align: right;">
                <div style="font-size: 0.84rem; font-weight: 700; color: var(--gz-gold-100);">{{ $barbero->name }}</div>
                <div style="font-size: 0.72rem; color: var(--gz-text-muted); text-transform: capitalize;">
                    {{ $fechaHoy }} · {{ $barbero->rol }}
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="gz-btn gz-btn--ghost gz-btn--sm">Cerrar sesión</button>
            </form>
        </div>
    </header>

    {{-- KPIs --}}
    <section class="gz-kpi-grid" aria-label="Resumen del día">
        <div class="gz-kpi">
            <div class="gz-kpi__label">Cortes pagados hoy</div>
            <div class="gz-kpi__value tabular-nums" id="kpi-cortes-hoy">{{ $stats['cortes_hoy'] }}</div>
        </div>
        <div class="gz-kpi">
            <div class="gz-kpi__label">Listas para canje</div>
            <div class="gz-kpi__value tabular-nums" id="kpi-listas-canje" style="color: var(--gz-ok);">{{ $stats['listas_canje'] }}</div>
        </div>
        <div class="gz-kpi">
            <div class="gz-kpi__label">Clientes activos</div>
            <div class="gz-kpi__value tabular-nums" id="kpi-clientes-total">{{ $stats['clientes_total'] }}</div>
        </div>
        <div class="gz-kpi">
            <div class="gz-kpi__label">Canjes del mes</div>
            <div class="gz-kpi__value tabular-nums" id="kpi-canjes-mes">{{ $stats['canjes_mes'] }}</div>
        </div>
    </section>

    {{-- Espacio principal de trabajo --}}
    <div class="gz-admin-grid">
        {{-- Columna izquierda: Escáner QR + Búsqueda manual --}}
        <section class="gz-panel">
            <h2 class="gz-section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="color: var(--gz-gold-200);">
                    <path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>
                    <rect x="7" y="7" width="10" height="10" rx="1"/>
                </svg>
                Escáner QR de Tarjeta
            </h2>

            <div id="qr-reader" class="gz-qr-reader">
                <div style="text-align: center; padding: 1.5rem; color: var(--gz-text-muted); font-size: 0.84rem;" id="qr-placeholder">
                    Presiona <strong style="color: var(--gz-gold-100);">Activar cámara</strong> para escanear el código QR del cliente.
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; margin-bottom: 1.2rem;">
                <button type="button" class="gz-btn gz-btn--gold gz-btn--sm" id="btn-start-scan" style="flex: 1;">
                    Activar cámara
                </button>
                <button type="button" class="gz-btn gz-btn--ghost gz-btn--sm" id="btn-stop-scan" disabled style="flex: 1;">
                    Detener cámara
                </button>
            </div>

            <div style="border-top: 1px solid rgba(255,255,255,0.08); padding-top: 1.05rem;">
                <label class="gz-label" for="search-input" style="display: block; margin-bottom: 0.45rem;">
                    Búsqueda manual (teléfono, nombre o UUID)
                </label>
                <form id="search-form" class="gz-search-row">
                    <input
                        id="search-input"
                        type="search"
                        class="gz-input"
                        placeholder="Ej. 63125586 o Carlos..."
                        autocomplete="off"
                    >
                    <button type="submit" class="gz-btn gz-btn--gold gz-btn--sm">Buscar</button>
                </form>

                <div id="search-results" class="gz-search-results" role="list" aria-label="Resultados de búsqueda"></div>
            </div>

            <details class="gz-details" id="details-new-client">
                <summary>
                    <span>+ Registrar cliente nuevo rápidamente</span>
                    <span class="gz-eyebrow" style="font-size: 0.62rem;">Desplegar</span>
                </summary>
                <form id="new-client-form" style="margin-top: 0.85rem;">
                    <div class="gz-field">
                        <label class="gz-label" for="new-nombre">Nombre</label>
                        <input id="new-nombre" type="text" class="gz-input" placeholder="Nombre del cliente" required>
                    </div>
                    <div class="gz-field">
                        <label class="gz-label" for="new-telefono">WhatsApp</label>
                        <div class="gz-phone-group">
                            <span class="gz-phone-prefix">+503</span>
                            <input id="new-telefono" type="tel" class="gz-input tabular-nums" placeholder="7000-0000" required>
                        </div>
                    </div>
                    <button type="submit" class="gz-btn gz-btn--ghost gz-btn--full gz-btn--sm">Crear cliente y tarjeta</button>
                </form>
            </details>
        </section>

        {{-- Columna derecha: Tarjeta seleccionada y controles de sellado --}}
        <section class="gz-loyalty-card" id="selected-card-panel">
            <div class="gz-empty-state" id="empty-selection">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="M3 10h18"/>
                </svg>
                <div style="font-family: var(--gz-font-serif); font-size: 1.05rem; color: var(--gz-gold-100); margin-bottom: 0.3rem;">
                    Ninguna tarjeta seleccionada
                </div>
                <p style="margin: 0; font-size: 0.84rem;">
                    Escanea el código QR del cliente o búscalo por nombre o WhatsApp para registrar su corte.
                </p>
            </div>

            <div id="client-card-content" hidden style="position: relative; z-index: 1;">
                <div class="gz-card-header">
                    <div>
                        <div class="gz-eyebrow tabular-nums" id="sel-cycle">—</div>
                        <h2 class="gz-client-name" id="sel-name">—</h2>
                        <div class="gz-client-phone tabular-nums" id="sel-phone">—</div>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.35rem;">
                        <span class="gz-badge" id="sel-status-badge">Activa</span>
                        <span class="gz-eyebrow tabular-nums" id="sel-redeemed-count" style="font-size: 0.62rem;"></span>
                    </div>
                </div>

                <div id="sel-aviso" class="gz-alert gz-alert--warn" style="margin-bottom: 0.85rem;" hidden></div>
                <div id="sel-antifraud" class="gz-alert gz-alert--danger" style="margin-bottom: 0.85rem;" hidden></div>
                <div id="sel-ready-alert" class="gz-alert gz-alert--ok" style="margin-bottom: 0.85rem;" hidden></div>

                <div class="gz-progress-meta">
                    <div class="gz-progress-count tabular-nums" id="sel-progress-text">0 / 15 cortes pagados</div>
                    <div class="gz-eyebrow tabular-nums" id="sel-progress-pct">0%</div>
                </div>
                <div class="gz-progress-track" style="margin-bottom: 1rem;">
                    <div class="gz-progress-fill" id="sel-progress-fill" style="width: 0%;"></div>
                </div>

                <div class="gz-stamp-grid" id="sel-stamp-grid" aria-label="Vista previa de 16 casillas"></div>

                <div class="gz-field" style="margin-top: 1rem; margin-bottom: 0.25rem;">
                    <label class="gz-label" for="corte-notas">Nota opcional del corte</label>
                    <input id="corte-notas" type="text" class="gz-input" maxlength="255" placeholder="Ej. Fade + barba, corte clásico...">
                </div>

                <div class="gz-actions-stack">
                    <button type="button" class="gz-btn gz-btn--gold gz-btn--full" id="btn-registrar-corte" disabled>
                        Registrar Corte (+1)
                    </button>
                    <button type="button" class="gz-btn gz-btn--emerald gz-btn--full" id="btn-canjear-gratis" disabled>
                        Canjear Corte #16 Gratis
                    </button>
                </div>

                <div style="margin-top: 0.7rem; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <span class="gz-hint tabular-nums" id="sel-qr-short"></span>
                    <a href="#" target="_blank" rel="noopener noreferrer" id="sel-public-link" class="gz-hint" style="color: var(--gz-gold-200); text-decoration: underline;">
                        Ver tarjeta cliente
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Historial reciente --}}
    <section class="gz-panel">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.85rem;">
            <h2 class="gz-section-title" style="margin: 0;">Historial reciente</h2>
            <span class="gz-hint">Zona horaria: America/El_Salvador</span>
        </div>

        <div class="gz-table-wrap">
            <table class="gz-table">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>WhatsApp</th>
                        <th>Casilla</th>
                        <th>Tipo</th>
                        <th>Ciclo</th>
                        <th>Fecha / Hora</th>
                        <th>Atendido por</th>
                    </tr>
                </thead>
                <tbody id="historial-tbody">
                    @forelse ($historialReciente as $h)
                        <tr>
                            <td style="font-weight: 600; color: var(--gz-text);">{{ $h['cliente_nombre'] }}</td>
                            <td class="tabular-nums" style="color: var(--gz-text-muted);">{{ $h['cliente_telefono'] }}</td>
                            <td class="tabular-nums" style="font-weight: 700; color: var(--gz-gold-200);">#{{ $h['numero_casilla'] }}</td>
                            <td>
                                @if ($h['es_gratis'])
                                    <span class="gz-badge gz-badge--gold-solid">GRATIS</span>
                                @else
                                    <span class="gz-badge">Pagado</span>
                                @endif
                            </td>
                            <td class="tabular-nums" style="color: var(--gz-text-muted);">{{ $h['ciclo'] }}</td>
                            <td class="tabular-nums">{{ $h['fecha_corte'] }} · {{ $h['hora'] }}</td>
                            <td style="color: var(--gz-text-muted);">{{ $h['barbero'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--gz-text-muted); padding: 1.5rem;">
                                Aún no hay cortes registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal de confirmación para canjear corte #16 GRATIS --}}
    <dialog id="gz-confirm-redeem" class="gz-dialog" aria-labelledby="gz-confirm-redeem-title">
        <div class="gz-dialog__head">
            <div>
                <div class="gz-eyebrow">Confirmar premio</div>
                <h2 id="gz-confirm-redeem-title" class="gz-dialog__title">Canjear Corte #16 Gratis</h2>
            </div>
            <button type="button" class="gz-dialog__close" id="btn-close-redeem" aria-label="Cancelar">&times;</button>
        </div>
        <p style="margin: 0 0 1.1rem; font-size: 0.88rem; color: var(--gz-text-muted);" id="redeem-confirm-text">
            Esta acción marcará la tarjeta actual como canjeada y abrirá automáticamente el siguiente ciclo anual.
        </p>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem;">
            <button type="button" class="gz-btn gz-btn--ghost gz-btn--sm" id="btn-cancel-redeem">Cancelar</button>
            <button type="button" class="gz-btn gz-btn--emerald gz-btn--sm" id="btn-confirm-redeem">Sí, canjear</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" crossorigin="anonymous"></script>
    <script>
        (() => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const routes = {
                buscar: @json(route('admin.buscar')),
                qrBase: @json(url('/gz-panel/tarjeta')),
                registrar: @json(route('admin.cortes.registrar')),
                canjear: @json(route('admin.cortes.canjear')),
                crearCliente: @json(route('admin.clientes.store')),
            };

            let currentData = null;
            let html5Qr = null;
            let isScanning = false;
            let scanBusy = false;

            const toastRegion = document.getElementById('gz-toast-region');
            const showToast = (msg, type = 'ok') => {
                if (!toastRegion) return;
                const el = document.createElement('div');
                el.className = `gz-toast gz-toast--${type}`;
                el.textContent = msg;
                toastRegion.appendChild(el);
                setTimeout(() => el.remove(), 4600);
            };

            const jsonHeaders = () => ({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            });

            const updateKpis = (stats) => {
                if (!stats) return;
                const map = {
                    'kpi-cortes-hoy': stats.cortes_hoy,
                    'kpi-listas-canje': stats.listas_canje,
                    'kpi-clientes-total': stats.clientes_total,
                    'kpi-canjes-mes': stats.canjes_mes,
                };
                Object.entries(map).forEach(([id, val]) => {
                    const node = document.getElementById(id);
                    if (node && val !== undefined) node.textContent = String(val);
                });
            };

            const renderHistorial = (rows) => {
                const tbody = document.getElementById('historial-tbody');
                if (!tbody || !Array.isArray(rows)) return;
                tbody.innerHTML = '';

                if (rows.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 7;
                    td.style.textAlign = 'center';
                    td.style.color = 'var(--gz-text-muted)';
                    td.style.padding = '1.5rem';
                    td.textContent = 'Aún no hay cortes registrados.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }

                rows.forEach((h) => {
                    const tr = document.createElement('tr');

                    const cNombre = document.createElement('td');
                    cNombre.style.fontWeight = '600';
                    cNombre.textContent = h.cliente_nombre;

                    const cTel = document.createElement('td');
                    cTel.className = 'tabular-nums';
                    cTel.style.color = 'var(--gz-text-muted)';
                    cTel.textContent = h.cliente_telefono;

                    const cBox = document.createElement('td');
                    cBox.className = 'tabular-nums';
                    cBox.style.fontWeight = '700';
                    cBox.style.color = 'var(--gz-gold-200)';
                    cBox.textContent = `#${h.numero_casilla}`;

                    const cTipo = document.createElement('td');
                    const badge = document.createElement('span');
                    badge.className = h.es_gratis ? 'gz-badge gz-badge--gold-solid' : 'gz-badge';
                    badge.textContent = h.es_gratis ? 'GRATIS' : 'Pagado';
                    cTipo.appendChild(badge);

                    const cCiclo = document.createElement('td');
                    cCiclo.className = 'tabular-nums';
                    cCiclo.style.color = 'var(--gz-text-muted)';
                    cCiclo.textContent = h.ciclo;

                    const cFecha = document.createElement('td');
                    cFecha.className = 'tabular-nums';
                    cFecha.textContent = `${h.fecha_corte} · ${h.hora}`;

                    const cBarbero = document.createElement('td');
                    cBarbero.style.color = 'var(--gz-text-muted)';
                    cBarbero.textContent = h.barbero;

                    tr.append(cNombre, cTel, cBox, cTipo, cCiclo, cFecha, cBarbero);
                    tbody.appendChild(tr);
                });
            };

            const createStampSvg = (isFree) => {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2');
                svg.setAttribute('class', 'gz-stamp__icon');
                svg.setAttribute('aria-hidden', 'true');
                if (isFree) {
                    const p = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
                    p.setAttribute('points', '12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2');
                    svg.appendChild(p);
                } else {
                    const pl = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                    pl.setAttribute('points', '20 6 9 17 4 12');
                    svg.appendChild(pl);
                }
                return svg;
            };

            const renderSelectedCard = (data, aviso = null) => {
                currentData = data;
                const empty = document.getElementById('empty-selection');
                const content = document.getElementById('client-card-content');
                if (!empty || !content) return;

                if (!data) {
                    empty.hidden = false;
                    content.hidden = true;
                    return;
                }

                const { cliente, tarjeta } = data;
                empty.hidden = true;
                content.hidden = false;

                document.getElementById('sel-cycle').textContent = `Tarjeta ${tarjeta.anio} · Ciclo #${tarjeta.ciclo}`;
                document.getElementById('sel-name').textContent = cliente.nombre;
                document.getElementById('sel-phone').textContent = cliente.telefono_display;

                const statusBadge = document.getElementById('sel-status-badge');
                statusBadge.textContent = tarjeta.estado_etiqueta;
                statusBadge.className = 'gz-badge';
                if (tarjeta.estado === 'lista_canje') statusBadge.classList.add('gz-badge--ok');
                else if (tarjeta.estado === 'canjeada') statusBadge.classList.add('gz-badge--gold-solid');

                const redCount = document.getElementById('sel-redeemed-count');
                redCount.textContent = cliente.ciclos_canjeados > 0
                    ? `${cliente.ciclos_canjeados} ${cliente.ciclos_canjeados === 1 ? 'canje previo' : 'canjes previos'}`
                    : '';

                const avisoEl = document.getElementById('sel-aviso');
                if (aviso) {
                    avisoEl.textContent = aviso;
                    avisoEl.hidden = false;
                } else {
                    avisoEl.hidden = true;
                }

                const antifraudEl = document.getElementById('sel-antifraud');
                if (tarjeta.ya_cortado_hoy && tarjeta.estado === 'activa') {
                    antifraudEl.textContent = 'Control antifraude activo: este cliente ya tiene un corte pagado registrado hoy. El botón +1 permanece bloqueado hasta mañana.';
                    antifraudEl.hidden = false;
                } else {
                    antifraudEl.hidden = true;
                }

                const readyEl = document.getElementById('sel-ready-alert');
                if (tarjeta.puede_canjear_gratis) {
                    readyEl.textContent = '¡15 cortes completados! El cliente puede canjear su corte #16 GRATIS ahora mismo.';
                    readyEl.hidden = false;
                } else {
                    readyEl.hidden = true;
                }

                document.getElementById('sel-progress-text').textContent = `${tarjeta.cortes_pagados} / ${tarjeta.meta_cortes} cortes pagados`;
                document.getElementById('sel-progress-pct').textContent = `${tarjeta.porcentaje}%`;
                document.getElementById('sel-progress-fill').style.width = `${tarjeta.porcentaje}%`;

                const grid = document.getElementById('sel-stamp-grid');
                grid.innerHTML = '';
                tarjeta.casillas.forEach((c) => {
                    const cell = document.createElement('div');
                    if (c.es_gratis) {
                        cell.className = 'gz-stamp gz-stamp--free';
                        if (c.sellado || tarjeta.estado === 'canjeada') cell.classList.add('gz-stamp--free-redeemed');
                        else if (tarjeta.estado === 'lista_canje') cell.classList.add('gz-stamp--free-ready');
                        cell.appendChild(createStampSvg(true));
                        const lbl = document.createElement('span');
                        lbl.className = 'gz-stamp__label';
                        lbl.textContent = c.sellado ? 'CANJEADO' : 'GRATIS';
                        cell.appendChild(lbl);
                        const sub = document.createElement('span');
                        sub.className = c.sellado ? 'gz-stamp__date tabular-nums' : 'gz-stamp__num tabular-nums';
                        sub.textContent = c.sellado ? (c.fecha || '').slice(0, 5) : '#16';
                        cell.appendChild(sub);
                    } else {
                        cell.className = c.sellado ? 'gz-stamp gz-stamp--filled' : 'gz-stamp';
                        const num = document.createElement('span');
                        num.className = 'gz-stamp__num tabular-nums';
                        num.textContent = String(c.numero);
                        cell.appendChild(num);
                        if (c.sellado) {
                            cell.appendChild(createStampSvg(false));
                            const date = document.createElement('span');
                            date.className = 'gz-stamp__date tabular-nums';
                            date.textContent = (c.fecha || '').slice(0, 5);
                            cell.appendChild(date);
                        }
                    }
                    grid.appendChild(cell);
                });

                const btnAdd = document.getElementById('btn-registrar-corte');
                btnAdd.disabled = !tarjeta.puede_registrar_corte;
                btnAdd.textContent = tarjeta.ya_cortado_hoy && tarjeta.estado === 'activa'
                    ? 'Ya asistió hoy (bloqueado)'
                    : 'Registrar Corte (+1)';

                const btnRedeem = document.getElementById('btn-canjear-gratis');
                btnRedeem.disabled = !tarjeta.puede_canjear_gratis;

                document.getElementById('sel-qr-short').textContent = `QR: ${tarjeta.codigo_qr.slice(0, 8)}...`;
                document.getElementById('sel-public-link').setAttribute('href', tarjeta.url_publica);
            };

            const renderSearchResults = (clientes, aviso = null) => {
                const container = document.getElementById('search-results');
                if (!container) return;
                container.innerHTML = '';

                if (!clientes || clientes.length === 0) {
                    const msg = document.createElement('div');
                    msg.className = 'gz-hint';
                    msg.style.padding = '0.4rem 0.1rem';
                    msg.textContent = 'No se encontraron clientes con ese criterio.';
                    container.appendChild(msg);
                    return;
                }

                clientes.forEach((item) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'gz-result-item';
                    btn.setAttribute('role', 'listitem');

                    const left = document.createElement('div');
                    const name = document.createElement('div');
                    name.className = 'gz-result-item__name';
                    name.textContent = item.cliente.nombre;
                    const sub = document.createElement('div');
                    sub.className = 'gz-result-item__sub tabular-nums';
                    sub.textContent = `${item.cliente.telefono_display} · ${item.tarjeta.cortes_pagados}/15 cortes`;
                    left.append(name, sub);

                    const badge = document.createElement('span');
                    badge.className = 'gz-badge';
                    if (item.tarjeta.puede_canjear_gratis) {
                        badge.classList.add('gz-badge--ok');
                        badge.textContent = 'Canje #16';
                    } else if (item.tarjeta.ya_cortado_hoy) {
                        badge.classList.add('gz-badge--warn');
                        badge.textContent = 'Hoy ✓';
                    } else {
                        badge.textContent = 'Seleccionar';
                    }

                    btn.append(left, badge);
                    btn.addEventListener('click', () => renderSelectedCard(item, aviso));
                    container.appendChild(btn);
                });
            };

            // Búsqueda manual
            document.getElementById('search-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const q = document.getElementById('search-input')?.value.trim() || '';
                if (!q) return;

                try {
                    const res = await fetch(`${routes.buscar}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const payload = await res.json();
                    if (!res.ok || !payload.ok) {
                        showToast(payload.message || 'Error al buscar.', 'danger');
                        return;
                    }
                    renderSearchResults(payload.clientes, payload.aviso || null);
                    if (payload.clientes.length === 1) {
                        renderSelectedCard(payload.clientes[0], payload.aviso || null);
                    }
                } catch {
                    showToast('No se pudo conectar con el servidor.', 'danger');
                }
            });

            // Consulta desde QR escaneado
            const handleQrDecoded = async (decodedText) => {
                if (scanBusy) return;
                scanBusy = true;

                try {
                    const match = decodedText.match(/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}/);
                    const token = match ? match[0] : decodedText.trim();
                    const res = await fetch(`${routes.qrBase}/${encodeURIComponent(token)}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const payload = await res.json();
                    if (!res.ok || !payload.ok) {
                        showToast(payload.message || 'Código QR no válido.', 'danger');
                    } else if (payload.clientes?.length) {
                        renderSelectedCard(payload.clientes[0], payload.aviso || null);
                        renderSearchResults(payload.clientes, payload.aviso || null);
                        showToast(`Tarjeta cargada: ${payload.clientes[0].cliente.nombre}`, 'ok');
                        await stopScanner();
                    }
                } catch {
                    showToast('Error al leer la tarjeta del QR.', 'danger');
                } finally {
                    setTimeout(() => { scanBusy = false; }, 1200);
                }
            };

            const startBtn = document.getElementById('btn-start-scan');
            const stopBtn = document.getElementById('btn-stop-scan');
            const placeholder = document.getElementById('qr-placeholder');

            const stopScanner = async () => {
                if (html5Qr && isScanning) {
                    try {
                        await html5Qr.stop();
                        await html5Qr.clear();
                    } catch {}
                }
                isScanning = false;
                if (startBtn) startBtn.disabled = false;
                if (stopBtn) stopBtn.disabled = true;
                if (placeholder) placeholder.hidden = false;
            };

            startBtn?.addEventListener('click', async () => {
                if (typeof window.Html5Qrcode !== 'function') {
                    showToast('No se cargó el módulo de cámara. Usa la búsqueda manual.', 'warn');
                    return;
                }
                if (isScanning) return;

                try {
                    if (placeholder) placeholder.hidden = true;
                    html5Qr = new window.Html5Qrcode('qr-reader');
                    await html5Qr.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        handleQrDecoded,
                        () => {}
                    );
                    isScanning = true;
                    startBtn.disabled = true;
                    stopBtn.disabled = false;
                } catch {
                    if (placeholder) placeholder.hidden = false;
                    showToast('No se pudo acceder a la cámara. Revisa permisos HTTPS/navegador o usa la búsqueda manual.', 'warn');
                }
            });

            stopBtn?.addEventListener('click', stopScanner);

            // Registrar corte (+1)
            document.getElementById('btn-registrar-corte')?.addEventListener('click', async () => {
                if (!currentData?.tarjeta?.puede_registrar_corte) return;
                const btn = document.getElementById('btn-registrar-corte');
                const notas = document.getElementById('corte-notas')?.value.trim() || '';
                btn.disabled = true;

                try {
                    const res = await fetch(routes.registrar, {
                        method: 'POST',
                        headers: jsonHeaders(),
                        body: JSON.stringify({
                            tarjeta_id: currentData.tarjeta.id,
                            notas: notas || null,
                        }),
                    });
                    const payload = await res.json();

                    if (!res.ok || !payload.ok) {
                        showToast(payload.message || 'No se pudo registrar el corte.', res.status === 409 ? 'warn' : 'danger');
                        if (res.status === 409) {
                            currentData.tarjeta.ya_cortado_hoy = true;
                            currentData.tarjeta.puede_registrar_corte = false;
                            renderSelectedCard(currentData);
                        } else {
                            btn.disabled = !currentData.tarjeta.puede_registrar_corte;
                        }
                        return;
                    }

                    document.getElementById('corte-notas').value = '';
                    renderSelectedCard(payload.data);
                    updateKpis(payload.stats);
                    renderHistorial(payload.historial);
                    showToast(payload.message, 'ok');
                } catch {
                    btn.disabled = !currentData.tarjeta.puede_registrar_corte;
                    showToast('Error de red al registrar el corte.', 'danger');
                }
            });

            // Modal de confirmación canje #16 GRATIS
            const redeemModal = document.getElementById('gz-confirm-redeem');
            const closeRedeemModal = () => {
                if (typeof redeemModal?.close === 'function') redeemModal.close();
                else redeemModal?.removeAttribute('open');
            };

            document.getElementById('btn-canjear-gratis')?.addEventListener('click', () => {
                if (!currentData?.tarjeta?.puede_canjear_gratis) return;
                document.getElementById('redeem-confirm-text').textContent =
                    `¿Confirmas el canje del corte #16 GRATIS para ${currentData.cliente.nombre}? La tarjeta actual (${currentData.tarjeta.anio} · Ciclo #${currentData.tarjeta.ciclo}) se marcará como canjeada y se creará automáticamente el siguiente ciclo.`;
                if (typeof redeemModal?.showModal === 'function') redeemModal.showModal();
                else redeemModal?.setAttribute('open', 'open');
            });

            document.getElementById('btn-close-redeem')?.addEventListener('click', closeRedeemModal);
            document.getElementById('btn-cancel-redeem')?.addEventListener('click', closeRedeemModal);
            redeemModal?.addEventListener('click', (e) => {
                if (e.target === redeemModal) closeRedeemModal();
            });

            document.getElementById('btn-confirm-redeem')?.addEventListener('click', async () => {
                if (!currentData?.tarjeta?.id) return;
                const confirmBtn = document.getElementById('btn-confirm-redeem');
                const notas = document.getElementById('corte-notas')?.value.trim() || '';
                confirmBtn.disabled = true;

                try {
                    const res = await fetch(routes.canjear, {
                        method: 'POST',
                        headers: jsonHeaders(),
                        body: JSON.stringify({
                            tarjeta_id: currentData.tarjeta.id,
                            notas: notas || null,
                        }),
                    });
                    const payload = await res.json();
                    closeRedeemModal();

                    if (!res.ok || !payload.ok) {
                        showToast(payload.message || 'No se pudo canjear la tarjeta.', 'danger');
                        return;
                    }

                    document.getElementById('corte-notas').value = '';
                    renderSelectedCard(payload.data, 'Se abrió automáticamente su nuevo ciclo de fidelidad.');
                    updateKpis(payload.stats);
                    renderHistorial(payload.historial);
                    showToast(payload.message, 'ok');
                } catch {
                    showToast('Error de red al canjear el corte gratis.', 'danger');
                } finally {
                    confirmBtn.disabled = false;
                }
            });

            // Registro rápido de cliente nuevo desde panel
            document.getElementById('new-client-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const nombre = document.getElementById('new-nombre').value.trim();
                const telefono = document.getElementById('new-telefono').value.trim();

                try {
                    const res = await fetch(routes.crearCliente, {
                        method: 'POST',
                        headers: jsonHeaders(),
                        body: JSON.stringify({ nombre, telefono }),
                    });
                    const payload = await res.json();
                    if (!res.ok || !payload.ok) {
                        showToast(payload.message || 'No se pudo registrar el cliente.', 'danger');
                        return;
                    }
                    document.getElementById('new-nombre').value = '';
                    document.getElementById('new-telefono').value = '';
                    document.getElementById('details-new-client').open = false;
                    renderSelectedCard(payload.data);
                    updateKpis(payload.stats);
                    showToast(payload.message, 'ok');
                } catch {
                    showToast('Error de red al registrar cliente.', 'danger');
                }
            });
        })();
    </script>
@endpush
