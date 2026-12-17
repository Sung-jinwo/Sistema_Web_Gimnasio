<?php

namespace Tests\Feature;

use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notificacion_de_caja_usa_icono_y_color_correctos(): void
    {
        $notificacion = new Notificacion(['tipo' => 'caja_pendiente_cierre']);

        $this->assertSame('fa-cash-register', $notificacion->icono);
        $this->assertSame('orange', $notificacion->color);
    }

    public function test_usuario_no_puede_marcar_como_leida_una_notificacion_ajena(): void
    {
        $usuario = User::factory()->create();
        $otroUsuario = User::factory()->create();
        $notificacion = Notificacion::create([
            'fkuser' => $otroUsuario->id,
            'tipo' => 'pago_pendiente',
            'titulo' => 'Pago pendiente',
            'mensaje' => 'Existe un pago pendiente.',
            'leida' => false,
        ]);

        $this->actingAs($usuario)
            ->postJson(route('notificaciones.leida', $notificacion->id_notificacion))
            ->assertNotFound()
            ->assertJson(['success' => false]);

        $this->assertFalse($notificacion->fresh()->leida);
    }

    public function test_endpoint_no_leidas_entrega_datos_listos_para_el_campanero(): void
    {
        $usuario = User::factory()->create();
        Notificacion::create([
            'fkuser' => $usuario->id,
            'tipo' => 'pago_vencido',
            'titulo' => 'Pago vencido',
            'mensaje' => 'Existe un pago vencido.',
            'leida' => false,
        ]);

        $this->actingAs($usuario)
            ->getJson(route('notificaciones.no-leidas'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('notificaciones.0.icono', 'fa-exclamation-circle')
            ->assertJsonPath('notificaciones.0.color', 'red')
            ->assertJsonStructure([
                'notificaciones' => [[
                    'id_notificacion',
                    'titulo',
                    'mensaje',
                    'fecha_formato',
                    'icono',
                    'color',
                ]],
                'total',
            ]);
    }
}
