<?php

namespace Tests\Feature\Catalogos;

use App\Models\Alumno;
use App\Models\Categoria;
use App\Models\Membresia;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Sede;
use App\Models\User;
use App\Services\MembresiaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CatalogoAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_administrador_administra_membresias_productos_y_categorias(): void
    {
        $sede = Sede::factory()->create();
        $admin = User::factory()->create(['fksede' => $sede->id_sede]);
        $admin->assignRole('Administrador');
        $categoria = Categoria::factory()->create();

        $this->actingAs($admin)->post(route('membresias.store'), $this->datosMembresia())
            ->assertRedirect(route('membresias.index'));
        $membresia = Membresia::where('mem_nombre', 'Plan Administrado')->firstOrFail();

        $this->getJson(route('membresias.edit', $membresia))->assertOk();
        $this->put(route('membresias.update', $membresia), $this->datosMembresia(['mem_precio' => 120]))
            ->assertRedirect(route('membresias.index'));
        $this->delete(route('membresias.destroy', $membresia))->assertRedirect(route('membresias.index'));
        $this->assertDatabaseHas('membresias', ['id_mem' => $membresia->id_mem, 'mem_precio' => 120, 'estado' => 'I']);

        $this->post(route('productos.store'), $this->datosProducto($sede, $categoria))
            ->assertRedirect(route('productos.index'));
        $producto = Producto::where('prod_nombre', 'Producto Administrado')->firstOrFail();

        $this->put(route('productos.update', $producto), $this->datosProducto($sede, $categoria, ['prod_precio' => 25]))
            ->assertRedirect(route('productos.index'));
        $this->delete(route('productos.destroy', $producto))->assertRedirect(route('productos.index'));
        $this->assertDatabaseHas('productos', ['id_productos' => $producto->id_productos, 'prod_precio' => 25, 'prod_estado' => false]);

        $this->post(route('categorias.store'), ['cat_nombre' => 'Categoría Administrada'])->assertRedirect();
        $this->assertDatabaseHas('categorias', ['cat_nombre' => 'Categoría Administrada']);

        $this->get(route('membresias.index'))->assertOk()->assertSee('Nueva Membresía')->assertSee('Activar');
        $this->get(route('productos.index'))->assertOk()->assertSee('Nuevo producto')->assertSee('title="Editar"', false);
        $this->get(route('categorias.index'))->assertOk()->assertSee('Nueva categoría')->assertSee('Nombre de la categoría');
    }

    public function test_editar_producto_usa_fetch_y_endpoint_json(): void
    {
        $sede = Sede::factory()->create();
        $admin = User::factory()->create(['fksede' => $sede->id_sede]);
        $admin->assignRole('Administrador');
        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['fkcategoria' => $categoria->id_categoria]);

        // El botón de editar debe llamar a editProducto(id) — nunca inyectar @json en el atributo
        // (las comillas escapadas como \u0022 rompían la evaluación de Alpine y el modal no abría).
        $this->actingAs($admin)->get(route('productos.index'))
            ->assertOk()
            ->assertSee('editProducto('.$producto->id_productos.')', false)
            ->assertDontSee('editar({', false);

        // El endpoint JSON alimenta el modal y el update persiste los cambios.
        $this->getJson(route('productos.edit', $producto))
            ->assertOk()
            ->assertJsonPath('id_productos', $producto->id_productos)
            ->assertJsonPath('prod_nombre', $producto->prod_nombre);

        $this->put(route('productos.update', $producto), $this->datosProducto($sede, $categoria, ['prod_nombre' => 'Producto Editado']))
            ->assertRedirect(route('productos.index'));
        $this->assertDatabaseHas('productos', ['id_productos' => $producto->id_productos, 'prod_nombre' => 'Producto Editado']);
    }

    public function test_crear_producto_registra_stock_inicial_por_sede(): void
    {
        $sedeA = Sede::factory()->create();
        $sedeB = Sede::factory()->create();
        $admin = User::factory()->create(['fksede' => $sedeA->id_sede]);
        $admin->assignRole('Administrador');
        $categoria = Categoria::factory()->create();

        $this->actingAs($admin)->post(
            route('productos.store'),
            $this->datosProducto($sedeA, $categoria) + ['stocks' => [$sedeA->id_sede => 12, $sedeB->id_sede => 3]]
        )->assertRedirect(route('productos.index'));

        $producto = Producto::where('prod_codigo', 'ADMIN-001')->firstOrFail();
        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeA->id_sede, 'stock' => 12]);
        $this->assertDatabaseHas('producto_sede', ['fkproducto' => $producto->id_productos, 'fksede' => $sedeB->id_sede, 'stock' => 3]);
    }

    public function test_columna_stock_muestra_sedes_en_bajo_stock(): void
    {
        $sedeNorte = Sede::factory()->create(['sede_nombre' => 'Sede Norte Unica']);
        $sedeSur = Sede::factory()->create(['sede_nombre' => 'Sede Sur Unica']);
        $admin = User::factory()->create(['fksede' => $sedeNorte->id_sede]);
        $admin->assignRole('Administrador');
        Producto::factory()->enSede($sedeNorte->id_sede, 0)->enSede($sedeSur->id_sede, 50)->create(['prod_stock_minimo' => 5]);

        $this->actingAs($admin)->get(route('productos.index'))
            ->assertOk()
            ->assertSee('title="Bajo stock: Sede Norte Unica"', false);
    }

    public function test_local_solo_consulta_catalogos_y_no_ve_controles_administrativos(): void
    {
        $sede = Sede::factory()->create();
        $local = User::factory()->create(['fksede' => $sede->id_sede]);
        $local->assignRole('Local');
        $membresia = Membresia::factory()->create();
        $producto = Producto::factory()->create();

        $this->assertFalse($local->can('create', Membresia::class));
        $this->assertFalse($local->can('update', $membresia));
        $this->assertFalse($local->can('create', Producto::class));
        $this->assertFalse($local->can('update', $producto));

        $this->actingAs($local)->get(route('membresias.index'))
            ->assertOk()
            ->assertDontSee('Nueva Membresía')
            ->assertDontSee('Editar Membresía')
            ->assertDontSee('Desactivar');

        $this->get(route('productos.index'))
            ->assertOk()
            ->assertDontSee('Nuevo producto')
            ->assertDontSee('Complete los datos del inventario')
            ->assertDontSee('title="Editar"', false);

        $this->get(route('categorias.index'))
            ->assertOk()
            ->assertDontSee('Nueva categoría')
            ->assertDontSee('Nombre de la categoría');

        $this->post(route('membresias.store'), $this->datosMembresia())->assertForbidden();
        $this->put(route('membresias.update', $membresia), $this->datosMembresia())->assertForbidden();
        $this->delete(route('membresias.destroy', $membresia))->assertForbidden();
        $this->post(route('productos.store'), [])->assertForbidden();
        $this->put(route('productos.update', $producto), [])->assertForbidden();
        $this->delete(route('productos.destroy', $producto))->assertForbidden();
        $this->post(route('categorias.store'), [])->assertForbidden();
    }

    public function test_redes_y_asistencia_conservan_solo_los_accesos_definidos(): void
    {
        $sede = Sede::factory()->create();
        $redes = User::factory()->create(['fksede' => $sede->id_sede]);
        $redes->assignRole('Redes');
        $asistencia = User::factory()->create(['fksede' => $sede->id_sede]);
        $asistencia->assignRole('Asistencia');
        $producto = Producto::factory()->create();

        $this->actingAs($redes)->get(route('membresias.index'))->assertOk();
        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('Productos')
            ->assertDontSee('Nuevo producto')
            ->assertDontSee('title="Editar"', false);
        $this->get(route('categorias.index'))->assertOk();
        $this->post(route('membresias.store'), $this->datosMembresia())->assertForbidden();
        $this->post(route('productos.store'), [])->assertForbidden();
        $this->put(route('productos.update', $producto), [])->assertForbidden();
        $this->delete(route('productos.destroy', $producto))->assertForbidden();

        $this->actingAs($asistencia)->get(route('membresias.index'))->assertForbidden();
        $this->get(route('productos.index'))->assertForbidden();
    }

    public function test_asignacion_manual_desaparece_y_servicio_exige_venta(): void
    {
        $sede = Sede::factory()->create();
        $admin = User::factory()->create(['fksede' => $sede->id_sede]);
        $admin->assignRole('Administrador');
        $alumno = Alumno::factory()->create(['fksede' => $sede->id_sede]);
        $membresia = Membresia::factory()->create();

        $this->assertFalse(Route::has('membresias.asignar'));
        $this->assertFalse(Route::has('membresias.renovar'));

        $this->actingAs($admin)->get(route('alumnos.show', $alumno))
            ->assertOk()
            ->assertDontSee('Asignar Membresía');
        $this->post("/alumnos/{$alumno->id_alumno}/membresias/asignar", [])->assertNotFound();

        $this->expectException(\LogicException::class);
        app(MembresiaService::class)->asignarMembresia(
            $alumno->id_alumno,
            $membresia->id_mem,
            'por_meses',
            today()->format('Y-m-d')
        );
    }

    public function test_ventas_rechazan_catalogos_inactivos_y_productos_de_otra_sede(): void
    {
        $sede = Sede::factory()->create();
        $otraSede = Sede::factory()->create();
        $local = User::factory()->create(['fksede' => $sede->id_sede]);
        $local->assignRole('Local');
        \App\Models\Caja::create([
            'fksede' => $sede->id_sede,
            'fkuser' => $local->id,
            'fecha_apertura' => now(),
            'monto_inicial' => 0,
            'estado' => 'abierta',
        ]);
        $alumno = Alumno::factory()->create(['fksede' => $sede->id_sede]);
        $metodo = MetodoPago::factory()->create();
        $membresia = Membresia::factory()->create(['estado' => 'I']);
        $productoInactivo = Producto::factory()->enSede($sede->id_sede, 5)->create(['prod_estado' => false]);
        $productoOtraSede = Producto::factory()->enSede($otraSede->id_sede, 5)->create(['prod_estado' => true]);

        $this->actingAs($local)->postJson(route('ventas.store'), [
            'tipo_venta' => 'membresia',
            'fkalum' => $alumno->id_alumno,
            'fkmem' => $membresia->id_mem,
            'fkmetodo' => $metodo->id_metod,
            'monto_pagado' => $membresia->mem_precio,
        ])->assertUnprocessable()->assertJsonPath('message', 'La membresía seleccionada no está disponible.');

        foreach ([$productoInactivo, $productoOtraSede] as $producto) {
            $this->postJson(route('ventas.store'), [
                'tipo_venta' => 'producto',
                'fkalum' => $alumno->id_alumno,
                'fkproducto' => $producto->id_productos,
                'cantidad' => 1,
                'fkmetodo' => $metodo->id_metod,
                'monto_pagado' => $producto->prod_precio,
            ])->assertUnprocessable()->assertJsonPath('message', 'El producto no está disponible para esta sede.');
        }
    }

    private function datosMembresia(array $cambios = []): array
    {
        return array_merge([
            'mem_nombre' => 'Plan Administrado',
            'mem_precio' => 100,
            'comision' => 10,
            'modalidad' => 'por_meses',
            'mem_duracion' => 30,
            'mem_categoria' => 'Regular',
            'mem_tipo' => 'Mensual',
        ], $cambios);
    }

    private function datosProducto(Sede $sede, Categoria $categoria, array $cambios = []): array
    {
        return array_merge([
            'prod_nombre' => 'Producto Administrado',
            'prod_codigo' => 'ADMIN-001',
            'prod_precio' => 20,
            'prod_stock_minimo' => 2,
            'fkcategoria' => $categoria->id_categoria,
        ], $cambios);
    }
}
