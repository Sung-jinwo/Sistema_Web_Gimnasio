<?php

namespace Tests\Feature\Eventos;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoFormularioTest extends TestCase
{
    use RefreshDatabase;

    public function test_evento_unico_y_serie_comparten_un_solo_cupo_y_sede_en_el_formulario(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        foreach (['Local', 'Redes'] as $rol) {
            $usuario = User::factory()->create();
            $usuario->assignRole($rol);
            $html = $this->actingAs($usuario)->get('/eventos')->assertOk()->getContent();
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xpath = new \DOMXPath($dom);
            $form = '//form[@method="POST" and @action="'.route('eventos.store').'"]';

            $this->assertSame(1, $xpath->query($form.'//input[@name="event_cupo"]')->length, 'El cupo elegido no debe ser sobrescrito por otro campo oculto.');
            $this->assertSame(1, $xpath->query($form.'//select[@name="fksede"]')->length, 'La sede elegida no debe ser sobrescrita por otro campo oculto.');
        }
    }
}
