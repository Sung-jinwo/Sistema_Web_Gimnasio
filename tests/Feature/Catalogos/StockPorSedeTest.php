<?php

namespace Tests\Feature\Catalogos;

use App\Models\Producto;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockPorSedeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_admin_ajusta_stock_de_varias_sedes_a_la_vez(): void
    {
        $sedeA = Sede::factory()->create();
        $sedeB = Sede::factory()->create();
        $admin = User::factory()->create(['fksede' => $sedeA->id_sede]);
        $admin->assignRole('Administrador');
        $producto = Producto::factory()->create();

        $this->actingAs($admin)->putJson(
            route('productos.ajustar-stock', $producto),
            ['stocks' => [$sedeA->id_sede => 10, $sedeB->id_sede => 7]]
        )->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeA->id_sede, 'stock' => 10]);
        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeB->id_sede, 'stock' => 7]);
    }

    public function test_local_ajusta_solo_su_sede(): void
    {
        $sedeA = Sede::factory()->create();
        $sedeB = Sede::factory()->create();
        $local = User::factory()->create(['fksede' => $sedeA->id_sede]);
        $local->assignRole('Local');
        $producto = Producto::factory()->create();

        $this->actingAs($local)->putJson(
            route('productos.ajustar-stock', $producto),
            ['stocks' => [$sedeA->id_sede => 9]]
        )->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeA->id_sede, 'stock' => 9]);

        $this->actingAs($local)->putJson(
            route('productos.ajustar-stock', $producto),
            ['stocks' => [$sedeB->id_sede => 9]]
        )->assertForbidden();
        $this->assertDatabaseMissing('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeB->id_sede, 'stock' => 9]);
    }

    public function test_guardado_con_formulario_multipart_como_el_navegador(): void
    {
        $sedeA = Sede::factory()->create();
        $sedeB = Sede::factory()->create();
        $admin = User::factory()->create(['fksede' => $sedeA->id_sede]);
        $admin->assignRole('Administrador');
        $producto = Producto::factory()->create();

        $respuesta = $this->actingAs($admin)->call(
            'POST',
            route('productos.ajustar-stock', $producto),
            ['_token' => csrf_token(), '_method' => 'PUT', 'stocks' => [$sedeA->id_sede => '12', $sedeB->id_sede => '3']],
            [],
            [],
            ['HTTP_Accept' => 'application/json', 'HTTP_X-Requested-With' => 'XMLHttpRequest']
        );

        $respuesta->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeA->id_sede, 'stock' => 12]);
        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeB->id_sede, 'stock' => 3]);
    }
}
