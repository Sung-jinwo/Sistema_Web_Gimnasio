<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\ApoderadoAlumno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_migracion_de_documentos_es_sin_perdida_repetible_y_reversible(): void
    {
        $a = Alumno::factory()->create();
        $datos = ['fkalumno' => $a->id_alumno, 'nombre' => 'Apoderado de prueba', 'documento' => '12345678', 'telefono' => '999999999', 'parentesco' => 'madre'];
        $multiple = ApoderadoAlumno::create($datos + ['evidencia' => 'autorizaciones/uno.png', 'evidencias' => ['autorizaciones/uno.png', 'autorizaciones/dos.pdf']]);
        $unico = ApoderadoAlumno::create($datos + ['evidencia' => 'autorizaciones/unico.jpg']);
        $migration = require database_path('migrations/2026_12_24_000002_normalize_guardian_documents.php');
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('apoderado_documentos', 3);
        $this->assertSame(['autorizaciones/uno.png', 'autorizaciones/dos.pdf'], $multiple->archivosFirmados());
        $this->assertSame(['autorizaciones/unico.jpg'], $unico->archivosFirmados());
        $multiple->documentos()->create(['orden' => 3, 'ruta' => 'autorizaciones/tres.png']);
        $migration->down();
        $this->assertSame(['autorizaciones/uno.png', 'autorizaciones/dos.pdf', 'autorizaciones/tres.png'], $multiple->fresh()->archivosFirmados());
        $migration->up();
        $this->assertDatabaseCount('apoderado_documentos', 4);
        $this->assertSame(2, ApoderadoAlumno::count());
    }

    public function test_plan_anual_y_comision_fija_amplia_se_guardan_y_se_valida_el_limite(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $datos = ['mem_nombre' => 'Anual de prueba', 'mem_precio' => 10000, 'comision' => 1500.25, 'modalidad' => 'por_duracion', 'mem_duracion' => 365, 'mem_categoria' => 'VIP', 'mem_tipo' => 'Anual'];
        $this->actingAs($admin)->postJson('/membresias', $datos)->assertCreated();
        $this->assertDatabaseHas('membresias', ['mem_nombre' => $datos['mem_nombre'], 'mem_duracion' => 365, 'comision' => 1500.25, 'modalidad' => 'por_meses']);
        $datos['mem_duracion'] = 65536;
        $this->postJson('/membresias', $datos)->assertUnprocessable()->assertJsonValidationErrors('mem_duracion');
        $this->assertSame(1, DB::table('membresias')->count());
    }
}
