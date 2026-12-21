<?php

namespace Tests\Feature\Ui;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ValidacionInterfazTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_formularios_exponen_al_navegador_los_limites_validados_por_laravel(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $alumnos = $this->actingAs($admin)->get('/alumnos')->assertOk()->getContent();
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_nombre', ['required' => '', 'maxlength' => '100']);
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_apellido', ['required' => '', 'maxlength' => '100']);
        $this->assertControl($alumnos, 'formCreateAlumno', 'fecha_nac', ['required' => '', 'max' => now()->toDateString()]);
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_documento', ['required' => '']);
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_numDoc', ['required' => '', 'maxlength' => '20', 'inputmode' => 'numeric']);
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_telefo', ['required' => '', 'maxlength' => '20', 'inputmode' => 'tel']);
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_correro', ['maxlength' => '100']);
        $this->assertControl($alumnos, 'formCreateAlumno', 'alum_direccion', ['maxlength' => '200']);

        $usuarios = $this->actingAs($admin)->get('/usuarios')->assertOk()->getContent();
        $this->assertControl($usuarios, 'usuarioForm', 'name', ['required' => '', 'maxlength' => '100']);
        $this->assertControl($usuarios, 'usuarioForm', 'email', ['required' => '', 'maxlength' => '255']);
        $this->assertControl($usuarios, 'usuarioForm', 'password', ['minlength' => '6']);
        $this->assertControl($usuarios, 'usuarioForm', 'telefono', ['maxlength' => '20', 'inputmode' => 'tel']);

        $productos = $this->actingAs($admin)->get('/productos')->assertOk()->getContent();
        $this->assertControl($productos, 'productoForm', 'prod_codigo', ['maxlength' => '20']);
        $this->assertControl($productos, 'productoForm', 'prod_nombre', ['required' => '', 'maxlength' => '100']);
        $this->assertControl($productos, 'productoForm', 'prod_marca', ['maxlength' => '50']);

        $membresias = $this->actingAs($admin)->get('/membresias')->assertOk()->getContent();
        $this->assertControl($membresias, 'createForm', 'mem_nombre', ['required' => '', 'maxlength' => '100']);
        $this->assertControl($membresias, 'createForm', 'mem_precio', ['required' => '', 'min' => '0']);
        $this->assertControl($membresias, 'createForm', 'comision', ['min' => '0']);
        $this->assertControl($membresias, 'createForm', 'modalidad', ['required' => '']);

        $sedes = $this->actingAs($admin)->get('/sedes')->assertOk()->getContent();
        $this->assertControl($sedes, 'sedeForm', 'sede_nombre', ['required' => '', 'maxlength' => '100']);
        $this->assertControl($sedes, 'sedeForm', 'sede_direccion', ['maxlength' => '200']);
        $this->assertControl($sedes, 'sedeForm', 'sede_horario', ['maxlength' => '100']);
    }

    public function test_producto_rechaza_un_nombre_mayor_a_cien_caracteres(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $categoria = Categoria::create(['cat_nombre' => 'Bebidas', 'cat_estado' => true]);

        $this->actingAs($admin)->post('/productos', [
            'prod_nombre' => str_repeat('A', 101),
            'prod_precio' => 10,
            'fkcategoria' => $categoria->id_categoria,
        ])->assertSessionHasErrors('prod_nombre');
    }

    public function test_enlace_de_regreso_es_tactil_y_reutilizable_en_vistas_de_detalle(): void
    {
        $html = Blade::render('<x-back-link href="/alumnos">Volver al listado</x-back-link>');
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $link = (new \DOMXPath($document))->query('//a')->item(0);

        $this->assertNotNull($link);
        $this->assertSame('/alumnos', $link->getAttribute('href'));
        $this->assertStringContainsString('sigg-back-link', $link->getAttribute('class'));
        $this->assertStringContainsString('min-h-[44px]', $link->getAttribute('class'));
    }

    private function assertControl(string $html, string $formId, string $name, array $attributes): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new \DOMXPath($document);
        $control = $xpath->query(sprintf('//*[@id="%s"]//*[@name="%s"]', $formId, $name))->item(0);

        $this->assertNotNull($control, "No se encontró {$name} dentro de {$formId}.");
        foreach ($attributes as $attribute => $expected) {
            $this->assertTrue($control->hasAttribute($attribute), "{$name} debe incluir {$attribute}.");
            $this->assertSame($expected, $control->getAttribute($attribute), "{$name}.{$attribute} no coincide.");
        }
    }
}
