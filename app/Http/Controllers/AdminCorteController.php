<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\HistorialCorte;
use App\Models\Tarjeta;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCorteController extends Controller
{
    private const TZ = 'America/El_Salvador';

    /**
     * Panel principal del barbero / administrador.
     */
    public function index(): View
    {
        $ahora = Carbon::now(self::TZ);

        return view('admin.dashboard', [
            'stats' => $this->obtenerEstadisticas($ahora),
            'historialReciente' => $this->obtenerHistorialReciente(20),
            'fechaHoy' => $ahora->translatedFormat('l d \d\e F, Y'),
            'anioActual' => $ahora->year,
            'barbero' => auth()->user(),
        ]);
    }

    /**
     * Búsqueda manual por nombre, teléfono WhatsApp o código QR UUID.
     */
    public function buscar(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json([
                'ok' => true,
                'clientes' => [],
                'message' => 'Ingresa un nombre, número de WhatsApp o código QR.',
            ]);
        }

        // Si parece un QR o URL de tarjeta, resolver directamente.
        $uuidExtraido = $this->extraerUuid($q);
        if ($uuidExtraido !== null) {
            return $this->buscarPorQr($uuidExtraido);
        }

        $digits = preg_replace('/\D+/', '', $q) ?? '';
        $anioActual = Carbon::now(self::TZ)->year;

        $clientes = Cliente::query()
            ->where('activo', true)
            ->where(function ($query) use ($q, $digits) {
                $query->where('nombre', 'like', '%' . $q . '%');

                if ($digits !== '') {
                    $query->orWhere('telefono', 'like', '%' . $digits . '%');
                }
            })
            ->orderBy('nombre')
            ->limit(10)
            ->get();

        $resultados = $clientes->map(function (Cliente $cliente) use ($anioActual) {
            $tarjeta = $cliente->obtenerOCrearTarjetaActiva($anioActual);
            $tarjeta->load('historialCortes');
            return $this->formatearClienteTarjeta($cliente, $tarjeta);
        })->values();

        return response()->json([
            'ok' => true,
            'clientes' => $resultados,
        ]);
    }

    /**
     * Consulta directa de tarjeta desde escáner QR (soporta UUID puro o URL /tarjeta/{uuid}).
     */
    public function buscarPorQr(string $codigo_qr): JsonResponse
    {
        $uuid = $this->extraerUuid($codigo_qr);

        if ($uuid === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El código escaneado no corresponde a una tarjeta válida de GZ Barber Studio.',
            ], 422);
        }

        $tarjeta = Tarjeta::with(['cliente', 'historialCortes'])
            ->where('codigo_qr', $uuid)
            ->first();

        if (! $tarjeta || ! $tarjeta->cliente) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontró ninguna tarjeta registrada con este código QR.',
            ], 404);
        }

        $cliente = $tarjeta->cliente;
        $aviso = null;

        // Si escanearon una captura antigua de una tarjeta ya canjeada,
        // cargamos automáticamente el ciclo activo del cliente para evitar fricción.
        if ($tarjeta->estaCanjeada()) {
            $anioActual = Carbon::now(self::TZ)->year;
            $tarjetaActiva = $cliente->obtenerOCrearTarjetaActiva($anioActual);
            $tarjetaActiva->load('historialCortes');

            $aviso = 'Este QR pertenece a un ciclo ya canjeado (' . $tarjeta->anio . ' #' . $tarjeta->ciclo . '). Se cargó automáticamente su tarjeta activa (' . $tarjetaActiva->anio . ' #' . $tarjetaActiva->ciclo . ').';
            $tarjeta = $tarjetaActiva;
        }

        return response()->json([
            'ok' => true,
            'aviso' => $aviso,
            'clientes' => [$this->formatearClienteTarjeta($cliente, $tarjeta)],
        ]);
    }

    /**
     * Registra un corte pagado (+1) con validación antifraude (máximo 1 corte/día)
     * dentro de DB::transaction y bloqueo de fila.
     */
    public function registrarCorte(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tarjeta_id' => ['required', 'integer', 'exists:tarjetas,id'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $ahora = Carbon::now(self::TZ);
        $hoy = $ahora->toDateString();
        $barberoId = (int) auth()->id();
        $notas = isset($validated['notas']) ? trim((string) $validated['notas']) : null;
        if ($notas === '') {
            $notas = null;
        }

        try {
            $resultado = DB::transaction(function () use ($validated, $hoy, $barberoId, $notas) {
                /** @var Tarjeta|null $tarjeta */
                $tarjeta = Tarjeta::where('id', $validated['tarjeta_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $tarjeta) {
                    return [
                        'ok' => false,
                        'status' => 404,
                        'message' => 'Tarjeta no encontrada.',
                    ];
                }

                if ($tarjeta->estaCanjeada()) {
                    return [
                        'ok' => false,
                        'status' => 422,
                        'message' => 'Esta tarjeta ya fue canjeada. Carga el ciclo activo del cliente.',
                    ];
                }

                if ($tarjeta->estaListaParaCanje() || $tarjeta->cortes_pagados >= $tarjeta->meta_cortes) {
                    return [
                        'ok' => false,
                        'status' => 422,
                        'message' => 'Esta tarjeta ya completó los 15 cortes pagados. Procede a canjear el corte #16 gratis.',
                    ];
                }

                // Control antifraude #1: máximo 1 corte pagado por tarjeta hoy.
                $yaEnTarjeta = HistorialCorte::where('tarjeta_id', $tarjeta->id)
                    ->where('tipo', HistorialCorte::TIPO_PAGADO)
                    ->whereDate('fecha_corte', $hoy)
                    ->exists();

                // Control antifraude #2: máximo 1 corte pagado por cliente hoy (incluso entre ciclos).
                $yaEnCliente = HistorialCorte::where('cliente_id', $tarjeta->cliente_id)
                    ->where('tipo', HistorialCorte::TIPO_PAGADO)
                    ->whereDate('fecha_corte', $hoy)
                    ->exists();

                if ($yaEnTarjeta || $yaEnCliente) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => 'Bloqueo antifraude: este cliente ya tiene un corte pagado registrado hoy (' . Carbon::parse($hoy)->format('d/m/Y') . '). Solo se permite 1 corte por día.',
                    ];
                }

                $siguienteCasilla = $tarjeta->cortes_pagados + 1;

                if ($siguienteCasilla < 1 || $siguienteCasilla > $tarjeta->meta_cortes) {
                    return [
                        'ok' => false,
                        'status' => 422,
                        'message' => 'No se pudo calcular la siguiente casilla válida.',
                    ];
                }

                $registro = HistorialCorte::create([
                    'tarjeta_id' => $tarjeta->id,
                    'cliente_id' => $tarjeta->cliente_id,
                    'registrado_por' => $barberoId,
                    'numero_casilla' => $siguienteCasilla,
                    'tipo' => HistorialCorte::TIPO_PAGADO,
                    'fecha_corte' => $hoy,
                    'notas' => $notas,
                ]);

                $nuevoEstado = $siguienteCasilla >= $tarjeta->meta_cortes
                    ? Tarjeta::ESTADO_LISTA_CANJE
                    : Tarjeta::ESTADO_ACTIVA;

                $tarjeta->update([
                    'cortes_pagados' => $siguienteCasilla,
                    'estado' => $nuevoEstado,
                ]);

                $tarjeta->load(['cliente', 'historialCortes']);

                return [
                    'ok' => true,
                    'status' => 200,
                    'registro' => $registro,
                    'tarjeta' => $tarjeta,
                    'message' => $nuevoEstado === Tarjeta::ESTADO_LISTA_CANJE
                        ? '¡Corte #' . $siguienteCasilla . ' registrado! El cliente completó los 15 cortes y su corte #16 GRATIS está listo para canjear.'
                        : 'Corte #' . $siguienteCasilla . ' registrado correctamente para ' . $tarjeta->cliente->nombre . '.',
                ];
            });
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Bloqueo antifraude (BD): ya existe un corte pagado registrado hoy para esta tarjeta.',
            ], 409);
        } catch (QueryException $e) {
            if ($this->esErrorDuplicado($e)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Bloqueo antifraude (BD): ya existe un corte pagado registrado hoy para esta tarjeta.',
                ], 409);
            }
            throw $e;
        }

        if (! $resultado['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $resultado['message'],
            ], $resultado['status']);
        }

        $ahoraPost = Carbon::now(self::TZ);

        return response()->json([
            'ok' => true,
            'message' => $resultado['message'],
            'data' => $this->formatearClienteTarjeta($resultado['tarjeta']->cliente, $resultado['tarjeta']),
            'stats' => $this->obtenerEstadisticas($ahoraPost),
            'historial' => $this->obtenerHistorialReciente(20),
        ]);
    }

    /**
     * Canjea el corte #16 GRATIS, marca la tarjeta como 'canjeada' y abre el ciclo siguiente.
     */
    public function canjearGratis(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tarjeta_id' => ['required', 'integer', 'exists:tarjetas,id'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $ahora = Carbon::now(self::TZ);
        $hoy = $ahora->toDateString();
        $anioActual = $ahora->year;
        $barberoId = (int) auth()->id();
        $notas = isset($validated['notas']) ? trim((string) $validated['notas']) : null;
        if ($notas === '') {
            $notas = 'Canje de corte #16 GRATIS';
        }

        try {
            $resultado = DB::transaction(function () use ($validated, $hoy, $anioActual, $ahora, $barberoId, $notas) {
                /** @var Tarjeta|null $tarjeta */
                $tarjeta = Tarjeta::where('id', $validated['tarjeta_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $tarjeta) {
                    return [
                        'ok' => false,
                        'status' => 404,
                        'message' => 'Tarjeta no encontrada.',
                    ];
                }

                if ($tarjeta->estaCanjeada()) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => 'Esta tarjeta ya fue canjeada anteriormente.',
                    ];
                }

                if (! $tarjeta->estaListaParaCanje() || $tarjeta->cortes_pagados < $tarjeta->meta_cortes) {
                    return [
                        'ok' => false,
                        'status' => 422,
                        'message' => 'El cliente aún no completa los 15 cortes pagados para canjear el corte #16 gratis.',
                    ];
                }

                $yaCanjeadoEnHistorial = HistorialCorte::where('tarjeta_id', $tarjeta->id)
                    ->where('tipo', HistorialCorte::TIPO_GRATIS)
                    ->exists();

                if ($yaCanjeadoEnHistorial) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => 'El corte #16 gratis de esta tarjeta ya fue registrado.',
                    ];
                }

                HistorialCorte::create([
                    'tarjeta_id' => $tarjeta->id,
                    'cliente_id' => $tarjeta->cliente_id,
                    'registrado_por' => $barberoId,
                    'numero_casilla' => Tarjeta::TOTAL_CASILLAS,
                    'tipo' => HistorialCorte::TIPO_GRATIS,
                    'fecha_corte' => $hoy,
                    'notas' => $notas,
                ]);

                $tarjeta->update([
                    'estado' => Tarjeta::ESTADO_CANJEADA,
                    'fecha_canje' => $ahora,
                    'canjeada_por' => $barberoId,
                ]);

                $cliente = Cliente::findOrFail($tarjeta->cliente_id);

                // Crear automáticamente el siguiente ciclo para el año actual.
                $ultimoCiclo = (int) (Tarjeta::where('cliente_id', $cliente->id)
                    ->where('anio', $anioActual)
                    ->max('ciclo') ?? 0);

                $nuevaTarjeta = Tarjeta::create([
                    'cliente_id' => $cliente->id,
                    'anio' => $anioActual,
                    'ciclo' => $ultimoCiclo + 1,
                    'codigo_qr' => (string) Str::uuid(),
                    'cortes_pagados' => 0,
                    'meta_cortes' => Tarjeta::META_CORTES_PAGADOS,
                    'estado' => Tarjeta::ESTADO_ACTIVA,
                ]);

                $nuevaTarjeta->load('historialCortes');

                return [
                    'ok' => true,
                    'status' => 200,
                    'cliente' => $cliente,
                    'tarjeta_canjeada_id' => $tarjeta->id,
                    'nueva_tarjeta' => $nuevaTarjeta,
                    'message' => '¡Corte #16 GRATIS canjeado con éxito! Se creó automáticamente el nuevo ciclo #' . $nuevaTarjeta->ciclo . ' (' . $nuevaTarjeta->anio . ') para ' . $cliente->nombre . '.',
                ];
            });
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Este corte gratis ya fue registrado para esta tarjeta.',
            ], 409);
        } catch (QueryException $e) {
            if ($this->esErrorDuplicado($e)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Este corte gratis ya fue registrado para esta tarjeta.',
                ], 409);
            }
            throw $e;
        }

        if (! $resultado['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $resultado['message'],
            ], $resultado['status']);
        }

        $ahoraPost = Carbon::now(self::TZ);

        return response()->json([
            'ok' => true,
            'message' => $resultado['message'],
            'data' => $this->formatearClienteTarjeta($resultado['cliente'], $resultado['nueva_tarjeta']),
            'stats' => $this->obtenerEstadisticas($ahoraPost),
            'historial' => $this->obtenerHistorialReciente(20),
        ]);
    }

    /**
     * Registro rápido de cliente nuevo directamente desde el panel del barbero.
     */
    public function crearCliente(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'telefono' => ['required', 'string', 'min:8', 'max:25'],
        ], [
            'nombre.required' => 'Ingresa el nombre del cliente.',
            'telefono.required' => 'Ingresa el número de WhatsApp.',
        ]);

        $telefono = Cliente::normalizarTelefono($validated['telefono']);

        if (strlen($telefono) < 8 || strlen($telefono) > 15) {
            return response()->json([
                'ok' => false,
                'message' => 'El número de WhatsApp no es válido.',
            ], 422);
        }

        $resultado = DB::transaction(function () use ($telefono, $validated) {
            $cliente = Cliente::where('telefono', $telefono)->first();
            $nuevo = false;

            if (! $cliente) {
                $cliente = Cliente::create([
                    'nombre' => trim($validated['nombre']),
                    'telefono' => $telefono,
                    'telefono_display' => Cliente::formatearTelefono($telefono),
                    'activo' => true,
                ]);
                $nuevo = true;
            }

            $tarjeta = $cliente->obtenerOCrearTarjetaActiva(Carbon::now(self::TZ)->year);
            $tarjeta->load('historialCortes');

            return compact('cliente', 'tarjeta', 'nuevo');
        });

        $ahora = Carbon::now(self::TZ);

        return response()->json([
            'ok' => true,
            'message' => $resultado['nuevo']
                ? 'Cliente registrado y tarjeta anual creada.'
                : 'El cliente ya estaba registrado. Se cargó su tarjeta activa.',
            'data' => $this->formatearClienteTarjeta($resultado['cliente'], $resultado['tarjeta']),
            'stats' => $this->obtenerEstadisticas($ahora),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatearClienteTarjeta(Cliente $cliente, Tarjeta $tarjeta): array
    {
        $cortes = $tarjeta->relationLoaded('historialCortes')
            ? $tarjeta->historialCortes
            : $tarjeta->historialCortes()->get();

        $casillas = [];
        for ($i = 1; $i <= Tarjeta::TOTAL_CASILLAS; $i++) {
            $registro = $cortes->firstWhere('numero_casilla', $i);
            $casillas[] = [
                'numero' => $i,
                'es_gratis' => $i === Tarjeta::TOTAL_CASILLAS,
                'sellado' => $registro !== null,
                'tipo' => $registro?->tipo,
                'fecha' => $registro?->fecha_corte?->format('d/m/Y'),
                'notas' => $registro?->notas,
            ];
        }

        $yaCortadoHoy = $cliente->tieneCortePagadoHoy();
        $ciclosCanjeados = $cliente->tarjetas()
            ->where('estado', Tarjeta::ESTADO_CANJEADA)
            ->count();

        return [
            'cliente' => [
                'id' => $cliente->id,
                'nombre' => $cliente->nombre,
                'telefono' => $cliente->telefono,
                'telefono_display' => $cliente->telefono_legible,
                'ciclos_canjeados' => $ciclosCanjeados,
            ],
            'tarjeta' => [
                'id' => $tarjeta->id,
                'anio' => $tarjeta->anio,
                'ciclo' => $tarjeta->ciclo,
                'codigo_qr' => $tarjeta->codigo_qr,
                'url_publica' => route('cliente.tarjeta.publica', $tarjeta->codigo_qr),
                'cortes_pagados' => $tarjeta->cortes_pagados,
                'meta_cortes' => $tarjeta->meta_cortes,
                'porcentaje' => $tarjeta->porcentajeProgreso(),
                'restantes' => $tarjeta->cortesRestantes(),
                'estado' => $tarjeta->estado,
                'estado_etiqueta' => $tarjeta->etiquetaEstado(),
                'ya_cortado_hoy' => $yaCortadoHoy,
                'puede_registrar_corte' => $tarjeta->estaActiva() && ! $yaCortadoHoy,
                'puede_canjear_gratis' => $tarjeta->estaListaParaCanje() && $tarjeta->cortes_pagados >= $tarjeta->meta_cortes,
                'casillas' => $casillas,
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function obtenerEstadisticas(Carbon $ahora): array
    {
        $hoy = $ahora->toDateString();

        return [
            'cortes_hoy' => HistorialCorte::whereDate('fecha_corte', $hoy)
                ->where('tipo', HistorialCorte::TIPO_PAGADO)
                ->count(),
            'canjes_hoy' => HistorialCorte::whereDate('fecha_corte', $hoy)
                ->where('tipo', HistorialCorte::TIPO_GRATIS)
                ->count(),
            'clientes_total' => Cliente::where('activo', true)->count(),
            'listas_canje' => Tarjeta::where('estado', Tarjeta::ESTADO_LISTA_CANJE)->count(),
            'canjes_mes' => HistorialCorte::where('tipo', HistorialCorte::TIPO_GRATIS)
                ->whereYear('fecha_corte', $ahora->year)
                ->whereMonth('fecha_corte', $ahora->month)
                ->count(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function obtenerHistorialReciente(int $limite = 20): array
    {
        return HistorialCorte::with(['cliente:id,nombre,telefono,telefono_display', 'barbero:id,name', 'tarjeta:id,anio,ciclo'])
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn (HistorialCorte $h) => [
                'id' => $h->id,
                'cliente_nombre' => $h->cliente?->nombre ?? 'Cliente',
                'cliente_telefono' => $h->cliente?->telefono_legible ?? '',
                'numero_casilla' => $h->numero_casilla,
                'tipo' => $h->tipo,
                'es_gratis' => $h->esGratis(),
                'ciclo' => $h->tarjeta ? ($h->tarjeta->anio . ' #' . $h->tarjeta->ciclo) : '',
                'fecha_corte' => $h->fecha_corte?->format('d/m/Y') ?? '',
                'hora' => $h->created_at?->timezone(self::TZ)->format('h:i A') ?? '',
                'barbero' => $h->barbero?->name ?? 'Admin',
                'notas' => $h->notas,
            ])
            ->values()
            ->all();
    }

    private function extraerUuid(string $input): ?string
    {
        $trimmed = trim($input);

        if (Str::isUuid($trimmed)) {
            return strtolower($trimmed);
        }

        if (preg_match('/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}/', $trimmed, $matches)) {
            $candidate = strtolower($matches[0]);
            if (Str::isUuid($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function esErrorDuplicado(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        // SQL Server: 2601 / 2627; MySQL: 1062; SQLite: 19 / 2067; Postgres: 23505
        return in_array($sqlState, ['23000', '23505'], true)
            || in_array($driverCode, [2601, 2627, 1062, 2067], true);
    }
}
