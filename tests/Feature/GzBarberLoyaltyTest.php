<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\HistorialCorte;
use App\Models\Tarjeta;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GzBarberLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_puede_registrarse_y_ver_su_tarjeta_sin_enlaces_admin(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertDontSee('/gz-panel', false);
        $response->assertSee('GZ Barber Studio');
        $response->assertSee('(503) 6312-5586');

        $post = $this->post('/acceder', [
            'nombre' => 'Carlos Hernández',
            'telefono' => '7123-4567',
        ]);
        $post->assertRedirect(route('cliente.index'));

        $cliente = Cliente::where('telefono', '50371234567')->firstOrFail();
        $tarjeta = $cliente->tarjetas()->firstOrFail();

        $this->assertSame(0, $tarjeta->cortes_pagados);
        $this->assertSame(Tarjeta::ESTADO_ACTIVA, $tarjeta->estado);

        $cardView = $this->get('/');
        $cardView->assertOk();
        $cardView->assertSee('Carlos Hernández');
        $cardView->assertSee($tarjeta->codigo_qr);
        $cardView->assertSee('GRATIS');
        $cardView->assertDontSee('/gz-panel', false);

        // Vista pública de solo lectura por UUID
        $readOnly = $this->get(route('cliente.tarjeta.publica', $tarjeta->codigo_qr));
        $readOnly->assertOk();
        $readOnly->assertSee('Solo lectura');
        $readOnly->assertDontSee('/gz-panel', false);
    }

    public function test_panel_admin_bloquea_invitados_y_clientes(): void
    {
        $this->get('/gz-panel')->assertRedirect(route('admin.login'));
        $this->getJson('/gz-panel/buscar?q=Carlos')->assertUnauthorized();
        $this->postJson('/gz-panel/registrar-corte', ['tarjeta_id' => 1])->assertUnauthorized();

        $usuarioCliente = User::factory()->create([
            'rol' => User::ROL_CLIENTE,
            'activo' => true,
        ]);

        $this->actingAs($usuarioCliente)
            ->get('/gz-panel')
            ->assertRedirect(route('admin.login'));
    }

    public function test_flujo_completo_antifraude_canje_16_y_nuevo_ciclo(): void
    {
        $this->seed(AdminUserSeeder::class);
        $admin = User::where('email', 'admin@gzbarber.sv')->firstOrFail();

        $this->post('/acceder', [
            'nombre' => 'Mario López',
            'telefono' => '6000-1122',
        ]);

        $cliente = Cliente::where('telefono', '50360001122')->firstOrFail();
        $tarjeta = $cliente->tarjetas()->firstOrFail();

        // Día 1: registrar corte #1 OK
        Carbon::setTestNow(Carbon::create(2026, 3, 1, 10, 0, 0, 'America/El_Salvador'));

        $r1 = $this->actingAs($admin)->postJson('/gz-panel/registrar-corte', [
            'tarjeta_id' => $tarjeta->id,
            'notas' => 'Fade clásico',
        ]);
        $r1->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.tarjeta.cortes_pagados', 1)
            ->assertJsonPath('data.tarjeta.ya_cortado_hoy', true);

        // Día 1: segundo intento debe bloquearse con 409 (antifraude)
        $rDup = $this->actingAs($admin)->postJson('/gz-panel/registrar-corte', [
            'tarjeta_id' => $tarjeta->id,
        ]);
        $rDup->assertStatus(409)->assertJsonPath('ok', false);

        // Intentar canjear gratis antes de tiempo debe fallar (422)
        $this->actingAs($admin)
            ->postJson('/gz-panel/canjear-gratis', ['tarjeta_id' => $tarjeta->id])
            ->assertStatus(422);

        // Completar cortes #2 hasta #15 en días distintos
        for ($dia = 2; $dia <= 15; $dia++) {
            Carbon::setTestNow(Carbon::create(2026, 3, $dia, 11, 0, 0, 'America/El_Salvador'));
            $resp = $this->actingAs($admin)->postJson('/gz-panel/registrar-corte', [
                'tarjeta_id' => $tarjeta->id,
            ]);
            $resp->assertOk();
        }

        $tarjeta->refresh();
        $this->assertSame(15, $tarjeta->cortes_pagados);
        $this->assertSame(Tarjeta::ESTADO_LISTA_CANJE, $tarjeta->estado);

        // No debe permitir corte #16 pagado
        Carbon::setTestNow(Carbon::create(2026, 3, 16, 11, 0, 0, 'America/El_Salvador'));
        $this->actingAs($admin)
            ->postJson('/gz-panel/registrar-corte', ['tarjeta_id' => $tarjeta->id])
            ->assertStatus(422);

        // Canjear corte #16 GRATIS -> marca canjeada y crea ciclo #2
        $canje = $this->actingAs($admin)->postJson('/gz-panel/canjear-gratis', [
            'tarjeta_id' => $tarjeta->id,
        ]);
        $canje->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.tarjeta.ciclo', 2)
            ->assertJsonPath('data.tarjeta.cortes_pagados', 0)
            ->assertJsonPath('data.tarjeta.estado', Tarjeta::ESTADO_ACTIVA);

        $tarjeta->refresh();
        $this->assertSame(Tarjeta::ESTADO_CANJEADA, $tarjeta->estado);
        $this->assertNotNull($tarjeta->fecha_canje);
        $this->assertSame(16, HistorialCorte::where('tarjeta_id', $tarjeta->id)->count());

        // Escanear el QR antiguo resuelve automáticamente al ciclo activo #2
        $scanOld = $this->actingAs($admin)->getJson('/gz-panel/tarjeta/' . $tarjeta->codigo_qr);
        $scanOld->assertOk()
            ->assertJsonPath('clientes.0.tarjeta.ciclo', 2);

        Carbon::setTestNow();
    }
}
