<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Tarjeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClienteTarjetaController extends Controller
{
    public const SESSION_KEY = 'gz_cliente_id';

    /**
     * Información pública oficial del estudio (tarjeta física).
     *
     * @return array<string, string>
     */
    public static function studioInfo(): array
    {
        return [
            'nombre' => 'GZ Barber Studio',
            'tagline' => 'Art & Style',
            'telefono_display' => '(503) 6312-5586',
            'whatsapp_url' => 'https://wa.me/50363125586?text=' . rawurlencode('Hola GZ Barber Studio, quiero consultar sobre mi cita o mi Tarjeta de Fidelidad.'),
            'instagram_url' => 'https://www.instagram.com/gzbarberstudio/',
            'tiktok_url' => 'https://www.tiktok.com/@gzbarberstudio',
            'direccion' => 'San José Guayabal, departamento de Cuscatlán Norte, caserío Altos de la Bolsa, casa #2.',
            'ciudad' => 'San José Guayabal, Cuscatlán Norte',
        ];
    }

    /**
     * Vista principal pública del cliente: acceso/registro rápido o tarjeta anual activa.
     */
    public function index(Request $request): View
    {
        $studio = self::studioInfo();
        $cliente = null;
        $tarjeta = null;
        $casillas = [];
        $historialTarjetas = collect();
        $corteHoy = false;
        $anioActual = Carbon::now('America/El_Salvador')->year;

        $clienteId = $request->session()->get(self::SESSION_KEY);

        if ($clienteId) {
            $cliente = Cliente::find($clienteId);

            if ($cliente && $cliente->activo) {
                $tarjeta = $cliente->obtenerOCrearTarjetaActiva($anioActual);
                $tarjeta->load('historialCortes');
                $casillas = $tarjeta->casillasPorNumero();
                $corteHoy = $cliente->tieneCortePagadoHoy();
                $historialTarjetas = $cliente->tarjetas()
                    ->where('id', '!=', $tarjeta->id)
                    ->where('estado', Tarjeta::ESTADO_CANJEADA)
                    ->take(5)
                    ->get();
            } else {
                $request->session()->forget(self::SESSION_KEY);
                $cliente = null;
            }
        }

        return view('cliente.tarjeta', [
            'studio' => $studio,
            'cliente' => $cliente,
            'tarjeta' => $tarjeta,
            'casillas' => $casillas,
            'historialTarjetas' => $historialTarjetas,
            'corteHoy' => $corteHoy,
            'soloLectura' => false,
            'anioActual' => $anioActual,
        ]);
    }

    /**
     * Registra un cliente nuevo o recupera la tarjeta existente por teléfono WhatsApp.
     */
    public function acceder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['nullable', 'string', 'min:2', 'max:120'],
            'telefono' => ['required', 'string', 'min:8', 'max:25'],
        ], [
            'nombre.min' => 'Ingresa al menos 2 caracteres para tu nombre.',
            'nombre.max' => 'El nombre no puede superar 120 caracteres.',
            'telefono.required' => 'Ingresa tu número de WhatsApp.',
            'telefono.min' => 'Ingresa un número de WhatsApp válido (mínimo 8 dígitos).',
        ]);

        $telefonoNormalizado = Cliente::normalizarTelefono($validated['telefono']);

        if (strlen($telefonoNormalizado) < 8 || strlen($telefonoNormalizado) > 15) {
            return back()
                ->withInput()
                ->withErrors(['telefono' => 'Ingresa un número de WhatsApp válido de El Salvador (8 dígitos).']);
        }

        $nombreIngresado = trim((string) ($validated['nombre'] ?? ''));

        $clienteExistente = Cliente::where('telefono', $telefonoNormalizado)->first();

        if (! $clienteExistente && $nombreIngresado === '') {
            return back()
                ->withInput()
                ->withErrors(['nombre' => 'Por favor ingresa tu nombre completo para crear tu tarjeta.']);
        }

        $resultado = DB::transaction(function () use ($telefonoNormalizado, $nombreIngresado) {
            $cliente = Cliente::where('telefono', $telefonoNormalizado)->lockForUpdate()->first();
            $esNuevo = false;

            if (! $cliente) {
                $cliente = Cliente::create([
                    'nombre' => $nombreIngresado,
                    'telefono' => $telefonoNormalizado,
                    'telefono_display' => Cliente::formatearTelefono($telefonoNormalizado),
                    'activo' => true,
                ]);
                $esNuevo = true;
            } elseif (! $cliente->activo) {
                return ['cliente' => null, 'esNuevo' => false];
            }

            $cliente->obtenerOCrearTarjetaActiva(Carbon::now('America/El_Salvador')->year);

            return ['cliente' => $cliente, 'esNuevo' => $esNuevo];
        });

        if (! $resultado['cliente']) {
            return back()
                ->withInput()
                ->withErrors(['telefono' => 'Esta tarjeta está inactiva. Consulta directamente en GZ Barber Studio.']);
        }

        $request->session()->put(self::SESSION_KEY, $resultado['cliente']->id);

        $mensaje = $resultado['esNuevo']
            ? '¡Bienvenido a GZ Barber Studio! Tu tarjeta de fidelidad está lista.'
            : '¡Qué gusto verte de nuevo, ' . $resultado['cliente']->nombre . '! Aquí tienes tu tarjeta.';

        return redirect()->route('cliente.index')->with('success', $mensaje);
    }

    /**
     * Cierra la consulta rápida del cliente en este dispositivo.
     */
    public function salir(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('cliente.index');
    }

    /**
     * Vista de solo lectura de una tarjeta específica mediante su código QR UUID.
     */
    public function mostrarPorQr(string $codigo_qr): View
    {
        if (! Str::isUuid($codigo_qr)) {
            abort(404);
        }

        $tarjeta = Tarjeta::with(['cliente', 'historialCortes'])
            ->where('codigo_qr', $codigo_qr)
            ->firstOrFail();

        $cliente = $tarjeta->cliente;
        $tarjetaActiva = null;

        if ($tarjeta->estaCanjeada()) {
            $tarjetaActiva = $cliente->tarjetas()
                ->where('estado', '!=', Tarjeta::ESTADO_CANJEADA)
                ->first();
        }

        return view('cliente.tarjeta', [
            'studio' => self::studioInfo(),
            'cliente' => $cliente,
            'tarjeta' => $tarjeta,
            'tarjetaActiva' => $tarjetaActiva,
            'casillas' => $tarjeta->casillasPorNumero(),
            'historialTarjetas' => collect(),
            'corteHoy' => $cliente->tieneCortePagadoHoy(),
            'soloLectura' => true,
            'anioActual' => Carbon::now('America/El_Salvador')->year,
        ]);
    }
}
