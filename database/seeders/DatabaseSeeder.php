<?php

namespace Database\Seeders;

use App\Models\Abono;
use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\CategoriaGasto;
use App\Models\Comision;
use App\Models\Cuota;
use App\Models\DetalleVenta;
use App\Models\Evento;
use App\Models\EventoInscripcion;
use App\Models\Gasto;
use App\Models\Membresia;
use App\Models\MembresiaAlumno;
use App\Models\MetodoPago;
use App\Models\MovimientoCaja;
use App\Models\Padre;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\Producto;
use App\Models\ProductoSede;
use App\Models\Sede;
use App\Models\User;
use App\Models\Venta;
use App\Services\NotificationService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
        ]);

        $hoy = now();

        DB::table('sexo')->insertOrIgnore([
            ['id_sexo' => 1, 'sexo_nombre' => 'Masculino'],
            ['id_sexo' => 2, 'sexo_nombre' => 'Femenino'],
        ]);

        // Usa las sedes existentes por id para no duplicarlas si fueron renombradas.
        $sede = Sede::orderBy('id_sede')->first();
        if (! $sede) {
            $sede = Sede::create([
                'sede_nombre' => 'Sede Principal',
                'sede_direccion' => 'Av. Principal 123',
                'sede_horario' => 'Lun-Sab 6:00-22:00',
            ]);
        }

        $sede2 = Sede::where('id_sede', '!=', $sede->id_sede)->orderBy('id_sede')->first();
        if (! $sede2) {
            $sede2 = Sede::create([
                'sede_nombre' => 'Sede Norte',
                'sede_direccion' => 'Calle Los Olivos 456',
                'sede_horario' => 'Lun-Dom 7:00-21:00',
            ]);
        }

        $metodos = ['Efectivo', 'Tarjeta', 'Transferencia', 'Yape/Plin'];
        foreach ($metodos as $metodo) {
            MetodoPago::firstOrCreate(
                ['metod_nombre' => $metodo],
                ['es_efectivo' => $metodo === 'Efectivo', 'es_tarjeta' => $metodo === 'Tarjeta']
            );
        }

        $categoriasProducto = ['Suplementos', 'Bebidas', 'Accesorios', 'Ropa', 'Equipamiento'];
        foreach ($categoriasProducto as $cat) {
            Categoria::firstOrCreate(['cat_nombre' => $cat]);
        }

        $categoriasGasto = ['Mantenimiento', 'Servicios', 'Suministros', 'Nomina', 'Otros'];
        foreach ($categoriasGasto as $cat) {
            CategoriaGasto::firstOrCreate(['cat_nombre' => $cat]);
        }

        $planes = [
            ['mem_nombre' => 'Diaria', 'mem_precio' => 10, 'mem_duracion' => 1, 'mem_categoria' => 'Regular', 'mem_tipo' => 'Diaria', 'comision' => 5, 'modalidad' => 'por_fechas'],
            ['mem_nombre' => 'Semanal', 'mem_precio' => 50, 'mem_duracion' => 7, 'mem_categoria' => 'Regular', 'mem_tipo' => 'Semanal', 'comision' => 8, 'modalidad' => 'por_fechas'],
            ['mem_nombre' => 'Mensual', 'mem_precio' => 150, 'mem_duracion' => 30, 'mem_categoria' => 'Regular', 'mem_tipo' => 'Mensual', 'comision' => 10, 'modalidad' => 'por_meses'],
            ['mem_nombre' => 'Trimestral', 'mem_precio' => 400, 'mem_duracion' => 90, 'mem_categoria' => 'Premium', 'mem_tipo' => 'Trimestral', 'comision' => 12, 'modalidad' => 'por_meses'],
            ['mem_nombre' => 'Semestral', 'mem_precio' => 750, 'mem_duracion' => 180, 'mem_categoria' => 'Premium', 'mem_tipo' => 'Semestral', 'comision' => 15, 'modalidad' => 'por_meses'],
            ['mem_nombre' => 'Anual', 'mem_precio' => 1400, 'mem_duracion' => 365, 'mem_categoria' => 'VIP', 'mem_tipo' => 'Anual', 'comision' => 20, 'modalidad' => 'por_meses'],
        ];
        foreach ($planes as $plan) {
            Membresia::firstOrCreate(['mem_nombre' => $plan['mem_nombre']], $plan);
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@gym.com'],
            [
                'name' => 'Administrador',
                'password' => bcrypt('admin123'),
                'rol' => User::ROL_ADMIN,
                'fksede' => $sede->id_sede,
                'estado' => true,
            ]
        );
        $admin->assignRole('Administrador');

        $recepcion = User::firstOrCreate(
            ['email' => 'recepcion@gym.com'],
            [
                'name' => 'Recepcionista',
                'password' => bcrypt('recepcion123'),
                'rol' => User::ROL_ASISTENCIA,
                'fksede' => $sede->id_sede,
                'estado' => true,
            ]
        );
        $recepcion->assignRole('Asistencia');

        $ventasUser = User::firstOrCreate(
            ['email' => 'ventas@gym.com'],
            [
                'name' => 'Asesor Ventas',
                'password' => bcrypt('ventas123'),
                'rol' => User::ROL_REDES,
                'fksede' => $sede->id_sede,
                'estado' => true,
            ]
        );
        $ventasUser->assignRole('Redes');

        $empleado = User::firstOrCreate(
            ['email' => 'empleado@gym.com'],
            [
                'name' => 'Empleado Local',
                'password' => bcrypt('empleado123'),
                'rol' => User::ROL_EMPLEDO_LOCAL,
                'fksede' => $sede2->id_sede,
                'estado' => true,
            ]
        );
        $empleado->assignRole('Local');

        // Usuarios demo creados antes de existir la columna fksede: se les asigna su sede.
        foreach ([[$admin, $sede], [$recepcion, $sede], [$ventasUser, $sede], [$empleado, $sede2]] as [$usuarioDemo, $sedeDemo]) {
            if (! $usuarioDemo->fksede) {
                $usuarioDemo->update(['fksede' => $sedeDemo->id_sede]);
            }
        }

        $alumnosData = [
            ['alum_codigo' => 'ALU000001', 'alum_nombre' => 'Juan Carlos', 'alum_apellido' => 'García López', 'fksexo' => 1, 'fecha_nac' => '1995-03-15', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '12345678', 'alum_telefo' => '987654321', 'alum_correro' => 'juan.garcia@email.com', 'alum_direccion' => 'Av. Los Pinos 123', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000002', 'alum_nombre' => 'María Fernanda', 'alum_apellido' => 'Rodríguez Sánchez', 'fksexo' => 2, 'fecha_nac' => '1998-07-22', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '87654321', 'alum_telefo' => '912345678', 'alum_correro' => 'maria.rodriguez@email.com', 'alum_direccion' => 'Calle Las Flores 456', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000003', 'alum_nombre' => 'Carlos Alberto', 'alum_apellido' => 'Mendoza Ruiz', 'fksexo' => 1, 'fecha_nac' => '1990-11-08', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '11223344', 'alum_telefo' => '945678912', 'alum_correro' => 'carlos.mendoza@email.com', 'alum_direccion' => 'Jr. La Paz 789', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000004', 'alum_nombre' => 'Ana Lucía', 'alum_apellido' => 'Torres Vargas', 'fksexo' => 2, 'fecha_nac' => '2005-05-30', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '55667788', 'alum_telefo' => '956789123', 'alum_correro' => 'ana.torres@email.com', 'alum_direccion' => 'Av. El Sol 321', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000005', 'alum_nombre' => 'Roberto José', 'alum_apellido' => 'Herrera Castillo', 'fksexo' => 1, 'fecha_nac' => '1988-01-12', 'fksede' => $sede2->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '99887766', 'alum_telefo' => '967891234', 'alum_correro' => 'roberto.herrera@email.com', 'alum_direccion' => 'Calle Los Robles 654', 'fkuser' => $empleado->id],
            ['alum_codigo' => 'ALU000006', 'alum_nombre' => 'Sofía Isabel', 'alum_apellido' => 'Ramírez Delgado', 'fksexo' => 2, 'fecha_nac' => '1993-09-18', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '44332211', 'alum_telefo' => '978912345', 'alum_correro' => 'sofia.ramirez@email.com', 'alum_direccion' => 'Av. La Marina 987', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000007', 'alum_nombre' => 'Diego Alejandro', 'alum_apellido' => 'Vargas Morales', 'fksexo' => 1, 'fecha_nac' => '2000-12-05', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '66778899', 'alum_telefo' => '989123456', 'alum_correro' => 'diego.vargas@email.com', 'alum_direccion' => 'Jr. Arequipa 147', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000008', 'alum_nombre' => 'Valentina', 'alum_apellido' => 'Castro Jiménez', 'fksexo' => 2, 'fecha_nac' => '2007-04-25', 'fksede' => $sede2->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '33445566', 'alum_telefo' => '991234567', 'alum_correro' => 'valentina.castro@email.com', 'alum_direccion' => 'Calle San Martín 258', 'fkuser' => $empleado->id],
            ['alum_codigo' => 'ALU000009', 'alum_nombre' => 'Luis Miguel', 'alum_apellido' => 'Paredes Silva', 'fksexo' => 1, 'fecha_nac' => '1992-06-14', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '77889900', 'alum_telefo' => '912345670', 'alum_correro' => 'luis.paredes@email.com', 'alum_direccion' => 'Av. Brasil 369', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000010', 'alum_nombre' => 'Camila Andrea', 'alum_apellido' => 'Flores Benítez', 'fksexo' => 2, 'fecha_nac' => '1997-02-28', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '22334455', 'alum_telefo' => '923456789', 'alum_correro' => 'camila.flores@email.com', 'alum_direccion' => 'Jr. Ucayali 741', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000011', 'alum_nombre' => 'Fernando', 'alum_apellido' => 'Ríos Acosta', 'fksexo' => 1, 'fecha_nac' => '1985-08-20', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '10203040', 'alum_telefo' => '934567890', 'alum_correro' => 'fernando.rios@email.com', 'alum_direccion' => 'Av. España 852', 'alum_condi' => 'Hipertensión controlada', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000012', 'alum_nombre' => 'Gabriela', 'alum_apellido' => 'Chávez Núñez', 'fksexo' => 2, 'fecha_nac' => '1999-10-10', 'fksede' => $sede2->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '50607080', 'alum_telefo' => '945678901', 'alum_correro' => 'gabriela.chavez@email.com', 'alum_direccion' => 'Calle Lima 963', 'fkuser' => $empleado->id],
            ['alum_codigo' => 'ALU000013', 'alum_nombre' => 'Bruno Alonso', 'alum_apellido' => 'Salazar Ponce', 'fksexo' => 1, 'fecha_nac' => '1996-04-12', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506070', 'alum_telefo' => '900111222', 'alum_correro' => 'bruno.salazar@email.com', 'alum_direccion' => 'Av. Central 147', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000014', 'alum_nombre' => 'Daniela Sofía', 'alum_apellido' => 'Ortiz Campos', 'fksexo' => 2, 'fecha_nac' => '2001-08-19', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506071', 'alum_telefo' => '900111223', 'alum_correro' => 'daniela.ortiz@email.com', 'alum_direccion' => 'Jr. Junín 258', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000015', 'alum_nombre' => 'Mateo Sebastián', 'alum_apellido' => 'Rojas Aguilar', 'fksexo' => 1, 'fecha_nac' => '1994-01-27', 'fksede' => $sede2->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506072', 'alum_telefo' => '900111224', 'alum_correro' => 'mateo.rojas@email.com', 'alum_direccion' => 'Calle Las Palmeras 369', 'fkuser' => $empleado->id],
            ['alum_codigo' => 'ALU000016', 'alum_nombre' => 'Lucía Belén', 'alum_apellido' => 'Medina Ríos', 'fksexo' => 2, 'fecha_nac' => '2003-11-03', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506073', 'alum_telefo' => '900111225', 'alum_correro' => 'lucia.medina@email.com', 'alum_direccion' => 'Av. Grau 741', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000017', 'alum_nombre' => 'Andrés Felipe', 'alum_apellido' => 'Cárdenas Soto', 'fksexo' => 1, 'fecha_nac' => '1991-05-16', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506074', 'alum_telefo' => '900111226', 'alum_correro' => 'andres.cardenas@email.com', 'alum_direccion' => 'Jr. Tacna 852', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000018', 'alum_nombre' => 'Paola Andrea', 'alum_apellido' => 'Navarro Cruz', 'fksexo' => 2, 'fecha_nac' => '1998-09-09', 'fksede' => $sede2->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506075', 'alum_telefo' => '900111227', 'alum_correro' => 'paola.navarro@email.com', 'alum_direccion' => 'Calle San José 963', 'fkuser' => $empleado->id],
            ['alum_codigo' => 'ALU000019', 'alum_nombre' => 'Ricardo Martín', 'alum_apellido' => 'Guzmán Vera', 'fksexo' => 1, 'fecha_nac' => '1989-12-01', 'fksede' => $sede->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506076', 'alum_telefo' => '900111228', 'alum_correro' => 'ricardo.guzman@email.com', 'alum_direccion' => 'Av. Argentina 159', 'alum_condi' => 'Asma leve controlada', 'fkuser' => $admin->id],
            ['alum_codigo' => 'ALU000020', 'alum_nombre' => 'Claudia Milagros', 'alum_apellido' => 'Reyes Pardo', 'fksexo' => 2, 'fecha_nac' => '2006-06-21', 'fksede' => $sede2->id_sede, 'alum_documento' => 'DNI', 'alum_numDoc' => '40506077', 'alum_telefo' => '900111229', 'alum_correro' => 'claudia.reyes@email.com', 'alum_direccion' => 'Jr. Huánuco 753', 'fkuser' => $empleado->id],
        ];

        $alumnos = [];
        foreach ($alumnosData as $data) {
            // Se identifica por documento para respetar códigos/nombres editados manualmente.
            $alumnos[] = Alumno::firstOrCreate(['alum_numDoc' => $data['alum_numDoc']], $data);
        }

        $padresData = [
            ['padre_nombre' => 'María', 'padre_apellido' => 'Torres Vargas', 'padre_telefono' => '999888777', 'padre_parentesco' => 'Madre', 'fkalumno' => $alumnos[3]->id_alumno],
            ['padre_nombre' => 'Roberto', 'padre_apellido' => 'Castro', 'padre_telefono' => '988776655', 'padre_parentesco' => 'Padre', 'fkalumno' => $alumnos[7]->id_alumno],
            ['padre_nombre' => 'Carmen', 'padre_apellido' => 'Pardo Díaz', 'padre_telefono' => '977666555', 'padre_parentesco' => 'Madre', 'fkalumno' => $alumnos[19]->id_alumno],
        ];
        foreach ($padresData as $data) {
            Padre::firstOrCreate(['fkalumno' => $data['fkalumno'], 'padre_nombre' => $data['padre_nombre']], $data);
        }

        // Catálogo único: el stock vive en producto_sede (sede1 = cantidad base, sede2 = mitad).
        $productosData = [
            ['prod_codigo' => 'SUP001', 'prod_nombre' => 'Whey Protein Gold Standard', 'prod_precio' => 180, 'prod_marca' => 'Optimum Nutrition', 'stock' => 25, 'prod_stock_minimo' => 5, 'fkcategoria' => 1, 'fkusers' => $admin->id],
            ['prod_codigo' => 'SUP002', 'prod_nombre' => 'Creatina Monohidrato', 'prod_precio' => 85, 'prod_marca' => 'MuscleTech', 'stock' => 40, 'prod_stock_minimo' => 10, 'fkcategoria' => 1, 'fkusers' => $admin->id],
            ['prod_codigo' => 'SUP003', 'prod_nombre' => 'BCAA 2:1:1', 'prod_precio' => 120, 'prod_marca' => 'Dymatize', 'stock' => 15, 'prod_stock_minimo' => 5, 'fkcategoria' => 1, 'fkusers' => $admin->id],
            ['prod_codigo' => 'BEB001', 'prod_nombre' => 'Agua Mineral 500ml', 'prod_precio' => 2.5, 'prod_marca' => 'San Luis', 'stock' => 100, 'prod_stock_minimo' => 20, 'fkcategoria' => 2, 'fkusers' => $admin->id],
            ['prod_codigo' => 'BEB002', 'prod_nombre' => 'Gatorade 1L', 'prod_precio' => 8, 'prod_marca' => 'Gatorade', 'stock' => 50, 'prod_stock_minimo' => 15, 'fkcategoria' => 2, 'fkusers' => $admin->id],
            ['prod_codigo' => 'BEB003', 'prod_nombre' => 'Red Bull 250ml', 'prod_precio' => 10, 'prod_marca' => 'Red Bull', 'stock' => 30, 'prod_stock_minimo' => 10, 'fkcategoria' => 2, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ACC001', 'prod_nombre' => 'Guantes de Entrenamiento', 'prod_precio' => 45, 'prod_marca' => 'Everlast', 'stock' => 20, 'prod_stock_minimo' => 5, 'fkcategoria' => 3, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ACC002', 'prod_nombre' => 'Cuerda de Saltar', 'prod_precio' => 25, 'prod_marca' => 'Nike', 'stock' => 35, 'prod_stock_minimo' => 10, 'fkcategoria' => 3, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ACC003', 'prod_nombre' => 'Shaker 750ml', 'prod_precio' => 15, 'prod_marca' => 'BlenderBottle', 'stock' => 60, 'prod_stock_minimo' => 15, 'fkcategoria' => 3, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ROP001', 'prod_nombre' => 'Polo Dry-Fit', 'prod_precio' => 55, 'prod_marca' => 'Adidas', 'stock' => 18, 'prod_stock_minimo' => 5, 'fkcategoria' => 4, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ROP002', 'prod_nombre' => 'Short Deportivo', 'prod_precio' => 40, 'prod_marca' => 'Nike', 'stock' => 22, 'prod_stock_minimo' => 5, 'fkcategoria' => 4, 'fkusers' => $admin->id],
            ['prod_codigo' => 'EQU001', 'prod_nombre' => 'Mancuerna 5kg', 'prod_precio' => 90, 'prod_marca' => 'Ruff', 'stock' => 12, 'prod_stock_minimo' => 4, 'fkcategoria' => 5, 'fkusers' => $admin->id],
            ['prod_codigo' => 'EQU002', 'prod_nombre' => 'Banda Elástica', 'prod_precio' => 30, 'prod_marca' => 'TheraBand', 'stock' => 40, 'prod_stock_minimo' => 10, 'fkcategoria' => 5, 'fkusers' => $admin->id],
            ['prod_codigo' => 'SUP004', 'prod_nombre' => 'Pre-Entreno C4', 'prod_precio' => 95, 'prod_marca' => 'Cellucor', 'stock' => 0, 'prod_stock_minimo' => 5, 'fkcategoria' => 1, 'fkusers' => $empleado->id],
            ['prod_codigo' => 'SUP005', 'prod_nombre' => 'Glutamina 500g', 'prod_precio' => 70, 'prod_marca' => 'Optimum Nutrition', 'stock' => 20, 'prod_stock_minimo' => 5, 'fkcategoria' => 1, 'fkusers' => $admin->id],
            ['prod_codigo' => 'BEB004', 'prod_nombre' => 'Bebida Isotónica 600ml', 'prod_precio' => 6, 'prod_marca' => 'Powerade', 'stock' => 80, 'prod_stock_minimo' => 20, 'fkcategoria' => 2, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ACC004', 'prod_nombre' => 'Botella Térmica 1L', 'prod_precio' => 50, 'prod_marca' => 'Thermos', 'stock' => 25, 'prod_stock_minimo' => 5, 'fkcategoria' => 3, 'fkusers' => $admin->id],
            ['prod_codigo' => 'ROP003', 'prod_nombre' => 'Casaca Deportiva', 'prod_precio' => 120, 'prod_marca' => 'Puma', 'stock' => 10, 'prod_stock_minimo' => 3, 'fkcategoria' => 4, 'fkusers' => $admin->id],
        ];

        $productos = [];
        foreach ($productosData as $data) {
            $stockBase = $data['stock'];
            unset($data['stock']);
            $producto = Producto::updateOrCreate(['prod_codigo' => $data['prod_codigo']], $data);
            ProductoSede::updateOrCreate(
                ['fkproducto' => $producto->id_productos, 'fksede' => $sede->id_sede],
                ['stock' => $stockBase, 'estado' => true]
            );
            ProductoSede::updateOrCreate(
                ['fkproducto' => $producto->id_productos, 'fksede' => $sede2->id_sede],
                ['stock' => (int) floor($stockBase / 2), 'estado' => true]
            );
            $productos[] = $producto;
        }

        $caja = Caja::where('fkuser', $admin->id)
            ->where('observacion', 'Caja del día')
            ->first();

        if (! $caja) {
            $caja = Caja::create([
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'fecha_apertura' => $hoy->copy()->setTime(8, 0),
                'fecha_operativa' => $hoy->toDateString(),
                'monto_inicial' => 200,
                'estado' => 'abierta',
                'observacion' => 'Caja del día',
            ]);
        } else {
            $caja->update([
                'fecha_apertura' => $hoy->copy()->setTime(8, 0),
                'fecha_operativa' => $hoy->toDateString(),
                'fecha_cierre' => $caja->fecha_cierre ? $hoy->copy()->setTime(23, 59, 59) : null,
                'enviado_cierre_at' => $caja->enviado_cierre_at ? $hoy->copy()->setTime(22, 0) : null,
                'revisada_at' => $caja->revisada_at ? $hoy->copy()->setTime(23, 0) : null,
            ]);
        }

        $cajaAyer = Caja::updateOrCreate(
            ['fksede' => $sede2->id_sede, 'fkuser' => $empleado->id, 'observacion' => 'Caja de ejemplo - ayer'],
            [
                'fecha_apertura' => $hoy->copy()->subDay()->setTime(8, 0),
                'fecha_operativa' => $hoy->copy()->subDay()->toDateString(),
                'fecha_cierre' => $hoy->copy()->subDay()->setTime(23, 59, 59),
                'enviado_cierre_at' => $hoy->copy()->subDay()->setTime(22, 0),
                'revisada_at' => $hoy->copy()->subDay()->setTime(23, 0),
                'revisada_por' => $admin->id,
                'monto_inicial' => 100,
                'monto_final' => 230,
                'total_ingresos_esperado' => 230,
                'total_egresos' => 20,
                'monto_entregado' => 230,
                'diferencia' => 0,
                'estado' => 'cerrada',
            ]
        );

        $cajaHoy = Caja::updateOrCreate(
            ['fksede' => $sede2->id_sede, 'fkuser' => $empleado->id, 'observacion' => 'Caja de ejemplo - hoy'],
            [
                'fecha_apertura' => $hoy->copy()->setTime(8, 0),
                'fecha_operativa' => $hoy->toDateString(),
                'fecha_cierre' => null,
                'enviado_cierre_at' => null,
                'revisada_at' => null,
                'revisada_por' => null,
                'monto_inicial' => 100,
                'estado' => 'abierta',
            ]
        );

        $pagosData = [
            [
                'fkalum' => $alumnos[0]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->startOfMonth()->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->endOfMonth()->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 150,
                'saldo' => 0,
                'num_comprobante' => 'B001-0001',
            ],
            [
                'fkalum' => $alumnos[1]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 4,
                'fkmem' => 4,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(10)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(80)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 400,
                'pag_descuento' => 20,
                'total' => 380,
                'monto_pagado' => 380,
                'saldo' => 0,
                'num_comprobante' => 'B001-0002',
            ],
            [
                'fkalum' => $alumnos[2]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(25)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(5)->format('Y-m-d'),
                'estado_pago' => 'incompleto',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 80,
                'saldo' => 70,
                'fecha_limite_pago' => $hoy->copy()->addDays(3)->format('Y-m-d'),
                'num_comprobante' => 'B001-0003',
            ],
            [
                'fkalum' => $alumnos[3]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 3,
                'fkmem' => 2,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(30)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->subDays(23)->format('Y-m-d'),
                'estado_pago' => 'incompleto',
                'pag_monto' => 50,
                'pag_descuento' => 0,
                'total' => 50,
                'monto_pagado' => 20,
                'saldo' => 30,
                'fecha_limite_pago' => $hoy->copy()->subDays(5)->format('Y-m-d'),
                'num_comprobante' => null,
                'observacion' => 'Alumna no completó el pago',
            ],
            [
                'fkalum' => $alumnos[4]->id_alumno,
                'fkuser' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 5,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->startOfMonth()->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addMonths(6)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 750,
                'pag_descuento' => 50,
                'total' => 700,
                'monto_pagado' => 700,
                'saldo' => 0,
                'num_comprobante' => 'B002-0001',
            ],
            [
                'fkalum' => $alumnos[5]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 2,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(45)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->subDays(15)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 150,
                'saldo' => 0,
                'num_comprobante' => 'B001-0004',
            ],
            [
                'fkalum' => $alumnos[6]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 1,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->format('Y-m-d'),
                'pag_fin' => $hoy->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 10,
                'pag_descuento' => 0,
                'total' => 10,
                'monto_pagado' => 10,
                'saldo' => 0,
                'num_comprobante' => 'B001-0005',
            ],
            [
                'fkalum' => $alumnos[8]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 4,
                'fkmem' => 6,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->startOfMonth()->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addYear()->format('Y-m-d'),
                'estado_pago' => 'incompleto',
                'pag_monto' => 1400,
                'pag_descuento' => 100,
                'total' => 1300,
                'monto_pagado' => 600,
                'saldo' => 700,
                'fecha_limite_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
                'num_comprobante' => 'B001-0006',
            ],
            [
                'fkalum' => $alumnos[9]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(60)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->subDays(30)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 150,
                'saldo' => 0,
                'num_comprobante' => 'B001-0007',
            ],
            [
                'fkalum' => $alumnos[11]->id_alumno,
                'fkuser' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->startOfMonth()->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->endOfMonth()->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 150,
                'saldo' => 0,
                'num_comprobante' => 'B002-0002',
            ],
            [
                'fkalum' => $alumnos[12]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 2,
                'fkmem' => 4,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(89)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 400,
                'pag_descuento' => 0,
                'total' => 400,
                'monto_pagado' => 400,
                'saldo' => 0,
                'num_comprobante' => 'B001-0008',
            ],
            [
                'fkalum' => $alumnos[13]->id_alumno,
                'fkuser' => $ventasUser->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 3,
                'fkmem' => 2,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(2)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(5)->format('Y-m-d'),
                'estado_pago' => 'incompleto',
                'pag_monto' => 50,
                'pag_descuento' => 0,
                'total' => 50,
                'monto_pagado' => 20,
                'saldo' => 30,
                'fecha_limite_pago' => $hoy->copy()->addDays(2)->format('Y-m-d'),
                'num_comprobante' => 'B001-0009',
            ],
            [
                'fkalum' => $alumnos[14]->id_alumno,
                'fkuser' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 4,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(5)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(25)->format('Y-m-d'),
                'estado_pago' => 'incompleto',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 100,
                'saldo' => 50,
                'fecha_limite_pago' => $hoy->copy()->addDays(5)->format('Y-m-d'),
                'num_comprobante' => 'B002-0003',
            ],
            [
                'fkalum' => $alumnos[15]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 4,
                'fkmem' => 6,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addYear()->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 1400,
                'pag_descuento' => 100,
                'total' => 1300,
                'monto_pagado' => 1300,
                'saldo' => 0,
                'num_comprobante' => 'B001-0010',
            ],
            [
                'fkalum' => $alumnos[17]->id_alumno,
                'fkuser' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 5,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(3)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addMonths(6)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 750,
                'pag_descuento' => 50,
                'total' => 700,
                'monto_pagado' => 700,
                'saldo' => 0,
                'num_comprobante' => 'B002-0004',
            ],
            [
                'fkalum' => $alumnos[7]->id_alumno,
                'fkuser' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkmem' => 3,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->copy()->subDays(28)->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(2)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 150,
                'pag_descuento' => 0,
                'total' => 150,
                'monto_pagado' => 150,
                'saldo' => 0,
                'num_comprobante' => 'B002-0005',
            ],
            [
                'fkalum' => $alumnos[10]->id_alumno,
                'fkuser' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 2,
                'fkmem' => 4,
                'tipo_membresia' => 'principal',
                'pag_inicio' => $hoy->format('Y-m-d'),
                'pag_fin' => $hoy->copy()->addDays(89)->format('Y-m-d'),
                'estado_pago' => 'completo',
                'pag_monto' => 400,
                'pag_descuento' => 0,
                'total' => 400,
                'monto_pagado' => 400,
                'saldo' => 0,
                'num_comprobante' => 'B001-0011',
            ],
        ];

        $pagos = [];
        foreach ($pagosData as $i => $data) {
            $key = 'SEED-PAGO-'.($i + 1);
            $data['observacion'] = $key;
            $data['created_at'] = $hoy->copy()->setTime(9, 0)->addMinutes($i * 6);
            $pagos[] = Pago::updateOrCreate(['observacion' => $key], $data);
        }

        // Refresca las fechas de ventas/membresías/abonos ya migrados de pagos anteriores.
        foreach ($pagos as $pago) {
            $ventaExistente = Venta::where('legacy_pago_id', $pago->id_pag)->first();
            if (! $ventaExistente) {
                continue;
            }

            $pagado = (float) $pago->monto_pagado;
            $saldo = (float) $pago->saldo;

            $ventaExistente->update([
                'fkusers' => $pago->fkuser,
                'fksede' => $pago->fksede,
                'fkmetodo' => $pago->fkmetodo,
                'fkmem' => $pago->fkmem,
                'venta_fecha' => $pago->created_at->toDateString(),
                'estado_venta' => 'completado',
                'estado_pago' => $pagado <= 0 ? 'pendiente' : ($saldo > 0 ? 'parcial' : 'pagado'),
                'venta_total' => $pago->total,
                'venta_descuento' => $pago->pag_descuento,
                'monto_pagado' => $pagado,
                'saldo' => $pago->saldo,
                'fecha_acordada' => $saldo > 0 ? $pago->fecha_limite_pago : null,
                'pagada_at' => $saldo <= 0 ? $pago->created_at : null,
                'observacion' => $pago->observacion,
                'created_at' => $pago->created_at,
                'updated_at' => $pago->created_at,
            ]);

            MembresiaAlumno::where('fkventa', $ventaExistente->id_venta)->update([
                'fecha_inicio' => $pago->pag_inicio,
                'fecha_fin' => $pago->pag_fin,
                'precio_vendido' => $pago->total,
                'estado' => Carbon::parse($pago->pag_fin)->lt($hoy->copy()->startOfDay()) ? 'vencida' : 'activa',
            ]);

            Abono::where('legacy_pago_id', $pago->id_pag)->update([
                'fecha_abono' => $pago->created_at,
                'created_at' => $pago->created_at,
                'updated_at' => $pago->created_at,
            ]);
        }

        $pagoDetallesData = [
            ['fkpago' => $pagos[0]->id_pag, 'concepto' => 'Membresía Mensual', 'monto' => 150],
            ['fkpago' => $pagos[1]->id_pag, 'concepto' => 'Membresía Trimestral', 'monto' => 380],
            ['fkpago' => $pagos[2]->id_pag, 'concepto' => 'Membresía Mensual - Pago parcial', 'monto' => 80],
            ['fkpago' => $pagos[3]->id_pag, 'concepto' => 'Membresía Semanal - Pago parcial', 'monto' => 20],
            ['fkpago' => $pagos[4]->id_pag, 'concepto' => 'Membresía Semestral', 'monto' => 700],
            ['fkpago' => $pagos[5]->id_pag, 'concepto' => 'Membresía Mensual', 'monto' => 150],
            ['fkpago' => $pagos[6]->id_pag, 'concepto' => 'Membresía Diaria', 'monto' => 10],
            ['fkpago' => $pagos[7]->id_pag, 'concepto' => 'Membresía Anual - Pago inicial', 'monto' => 600],
            ['fkpago' => $pagos[8]->id_pag, 'concepto' => 'Membresía Mensual', 'monto' => 150],
            ['fkpago' => $pagos[9]->id_pag, 'concepto' => 'Membresía Mensual', 'monto' => 150],
            ['fkpago' => $pagos[10]->id_pag, 'concepto' => 'Membresía Trimestral', 'monto' => 400],
            ['fkpago' => $pagos[11]->id_pag, 'concepto' => 'Membresía Semanal - Pago parcial', 'monto' => 20],
            ['fkpago' => $pagos[12]->id_pag, 'concepto' => 'Membresía Mensual - Pago parcial', 'monto' => 100],
            ['fkpago' => $pagos[13]->id_pag, 'concepto' => 'Membresía Anual', 'monto' => 1300],
            ['fkpago' => $pagos[14]->id_pag, 'concepto' => 'Membresía Semestral', 'monto' => 700],
            ['fkpago' => $pagos[15]->id_pag, 'concepto' => 'Membresía Mensual', 'monto' => 150],
            ['fkpago' => $pagos[16]->id_pag, 'concepto' => 'Membresía Trimestral', 'monto' => 400],
        ];
        foreach ($pagoDetallesData as $data) {
            PagoDetalle::updateOrCreate(
                ['fkpago' => $data['fkpago'], 'concepto' => $data['concepto']],
                ['monto' => $data['monto']]
            );
        }

        $planesPorId = Membresia::all()->keyBy('id_mem');
        $comisionPorPlan = collect($planes)->pluck('comision', 'mem_nombre');
        foreach ($pagos as $pago) {
            $plan = $planesPorId->get($pago->fkmem);
            $porcentajeComision = $comisionPorPlan->get($plan->mem_nombre ?? '', 0);
            MembresiaAlumno::updateOrCreate(
                [
                    'fkalumno' => $pago->fkalum,
                    'fkmem' => $pago->fkmem,
                    'fecha_inicio' => $pago->pag_inicio,
                    'fecha_fin' => $pago->pag_fin,
                ],
                [
                    'precio_vendido' => $pago->total,
                    'comision_aplicada' => round((float) $pago->total * (float) $porcentajeComision / 100, 2),
                    'modalidad' => $plan->modalidad ?? 'por_meses',
                    'estado' => Carbon::parse($pago->pag_fin)->lt($hoy->copy()->startOfDay()) ? 'vencida' : 'activa',
                ]
            );
        }

        $ventasData = [
            [
                'fkalum' => $alumnos[0]->id_alumno,
                'fkusers' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[0]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 180,
                'monto_pagado' => 180,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-1',
            ],
            [
                'fkalum' => $alumnos[1]->id_alumno,
                'fkusers' => $ventasUser->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 4,
                'fkproducto' => $productos[4]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 24,
                'monto_pagado' => 24,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-2',
            ],
            [
                'fkalum' => $alumnos[2]->id_alumno,
                'fkusers' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[6]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'reservado',
                'estado_pago' => 'parcial',
                'venta_total' => 45,
                'monto_pagado' => 20,
                'saldo' => 25,
                'venta_fecha' => $hoy->copy()->addDays(3)->format('Y-m-d'),
                'fecha_acordada' => $hoy->copy()->addDays(3)->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-3',
            ],
            [
                'fkalum' => $alumnos[5]->id_alumno,
                'fkusers' => $ventasUser->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 2,
                'fkproducto' => null,
                'tipo_venta' => 'rapida',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 35,
                'monto_pagado' => 35,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-4 - Venta rápida - Toalla y agua',
            ],
            [
                'fkalum' => $alumnos[7]->id_alumno,
                'fkusers' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[8]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 30,
                'monto_pagado' => 30,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-5',
            ],
            [
                'fkalum' => $alumnos[9]->id_alumno,
                'fkusers' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[11]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 180,
                'monto_pagado' => 180,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-6',
            ],
            [
                'fkalum' => $alumnos[12]->id_alumno,
                'fkusers' => $ventasUser->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 4,
                'fkproducto' => $productos[15]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 12,
                'monto_pagado' => 12,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-7',
            ],
            [
                'fkalum' => $alumnos[16]->id_alumno,
                'fkusers' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[14]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 70,
                'monto_pagado' => 70,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-8',
            ],
            [
                'fkalum' => $alumnos[17]->id_alumno,
                'fkusers' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[16]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 50,
                'monto_pagado' => 50,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-9',
            ],
            [
                'fkalum' => $alumnos[18]->id_alumno,
                'fkusers' => $ventasUser->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 2,
                'fkproducto' => $productos[17]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 120,
                'monto_pagado' => 120,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-10',
            ],
            [
                'fkalum' => $alumnos[19]->id_alumno,
                'fkusers' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 4,
                'fkproducto' => $productos[6]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 45,
                'monto_pagado' => 45,
                'saldo' => 0,
                'venta_fecha' => $hoy->copy()->subDay()->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-11',
            ],
            [
                'fkalum' => $alumnos[14]->id_alumno,
                'fkusers' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[1]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 85,
                'monto_pagado' => 85,
                'saldo' => 0,
                'venta_fecha' => $hoy->copy()->subDay()->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-12',
            ],
            [
                'fkalum' => $alumnos[13]->id_alumno,
                'fkusers' => $ventasUser->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 3,
                'fkproducto' => $productos[10]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'reservado',
                'estado_pago' => 'parcial',
                'venta_total' => 40,
                'monto_pagado' => 15,
                'saldo' => 25,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'fecha_acordada' => $hoy->copy()->addDays(4)->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-13',
            ],
            [
                'fkalum' => $alumnos[11]->id_alumno,
                'fkusers' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => null,
                'tipo_venta' => 'rapida',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 25,
                'monto_pagado' => 25,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-14 - Venta rápida - Agua y snack',
            ],
            [
                'fkalum' => $alumnos[15]->id_alumno,
                'fkusers' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[1]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pagado',
                'venta_total' => 170,
                'monto_pagado' => 170,
                'saldo' => 0,
                'venta_fecha' => $hoy->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-15',
            ],
            [
                'fkalum' => $alumnos[16]->id_alumno,
                'fkusers' => $admin->id,
                'fksede' => $sede->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[6]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pendiente',
                'venta_total' => 45,
                'monto_pagado' => 0,
                'saldo' => 45,
                'venta_fecha' => $hoy->copy()->subDay()->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-16',
            ],
            [
                'fkalum' => $alumnos[17]->id_alumno,
                'fkusers' => $empleado->id,
                'fksede' => $sede2->id_sede,
                'fkmetodo' => 1,
                'fkproducto' => $productos[10]->id_productos,
                'tipo_venta' => 'producto',
                'estado_venta' => 'completado',
                'estado_pago' => 'pendiente',
                'venta_total' => 40,
                'monto_pagado' => 0,
                'saldo' => 40,
                'venta_fecha' => $hoy->copy()->subDay()->format('Y-m-d'),
                'observacion' => 'SEED-VENTA-17',
            ],
        ];

        $ventas = [];
        foreach ($ventasData as $i => $data) {
            $data['fkcaja'] = ((int) $data['fkusers'] === (int) $admin->id) ? $caja->id_caja : null;
            $data['created_at'] = $hoy->copy()->setTime(10, 0)->addMinutes($i * 5);
            $data['pagada_at'] = $data['estado_pago'] === 'pagado' ? $data['created_at'] : null;
            $ventas[] = Venta::updateOrCreate(['observacion' => $data['observacion']], $data);
        }

        $detalleVentasData = [
            ['fkventa' => $ventas[0]->id_venta, 'fkproducto' => $productos[0]->id_productos, 'cantidad' => 1, 'precio_unitario' => 180, 'subtotal' => 180],
            ['fkventa' => $ventas[1]->id_venta, 'fkproducto' => $productos[4]->id_productos, 'cantidad' => 3, 'precio_unitario' => 8, 'subtotal' => 24],
            ['fkventa' => $ventas[2]->id_venta, 'fkproducto' => $productos[6]->id_productos, 'cantidad' => 1, 'precio_unitario' => 45, 'subtotal' => 45],
            ['fkventa' => $ventas[4]->id_venta, 'fkproducto' => $productos[8]->id_productos, 'cantidad' => 2, 'precio_unitario' => 15, 'subtotal' => 30],
            ['fkventa' => $ventas[5]->id_venta, 'fkproducto' => $productos[11]->id_productos, 'cantidad' => 2, 'precio_unitario' => 90, 'subtotal' => 180],
            ['fkventa' => $ventas[6]->id_venta, 'fkproducto' => $productos[15]->id_productos, 'cantidad' => 2, 'precio_unitario' => 6, 'subtotal' => 12],
            ['fkventa' => $ventas[7]->id_venta, 'fkproducto' => $productos[14]->id_productos, 'cantidad' => 1, 'precio_unitario' => 70, 'subtotal' => 70],
            ['fkventa' => $ventas[8]->id_venta, 'fkproducto' => $productos[16]->id_productos, 'cantidad' => 1, 'precio_unitario' => 50, 'subtotal' => 50],
            ['fkventa' => $ventas[9]->id_venta, 'fkproducto' => $productos[17]->id_productos, 'cantidad' => 1, 'precio_unitario' => 120, 'subtotal' => 120],
            ['fkventa' => $ventas[10]->id_venta, 'fkproducto' => $productos[6]->id_productos, 'cantidad' => 1, 'precio_unitario' => 45, 'subtotal' => 45],
            ['fkventa' => $ventas[11]->id_venta, 'fkproducto' => $productos[1]->id_productos, 'cantidad' => 1, 'precio_unitario' => 85, 'subtotal' => 85],
            ['fkventa' => $ventas[12]->id_venta, 'fkproducto' => $productos[10]->id_productos, 'cantidad' => 1, 'precio_unitario' => 40, 'subtotal' => 40],
            ['fkventa' => $ventas[14]->id_venta, 'fkproducto' => $productos[1]->id_productos, 'cantidad' => 2, 'precio_unitario' => 85, 'subtotal' => 170],
            ['fkventa' => $ventas[15]->id_venta, 'fkproducto' => $productos[6]->id_productos, 'cantidad' => 1, 'precio_unitario' => 45, 'subtotal' => 45],
            ['fkventa' => $ventas[16]->id_venta, 'fkproducto' => $productos[10]->id_productos, 'cantidad' => 1, 'precio_unitario' => 40, 'subtotal' => 40],
        ];
        foreach ($detalleVentasData as $data) {
            DetalleVenta::updateOrCreate(
                ['fkventa' => $data['fkventa'], 'fkproducto' => $data['fkproducto']],
                ['cantidad' => $data['cantidad'], 'precio_unitario' => $data['precio_unitario'], 'subtotal' => $data['subtotal']]
            );
        }

        $cuotasData = [
            ['fkpago' => $pagos[3]->id_pag, 'numero_cuota' => 1, 'monto' => 50, 'monto_pagado' => 20, 'saldo' => 30, 'fecha_acordada' => $hoy->copy()->subDays(5)->format('Y-m-d'), 'estado' => 'vencida'],
            ['fkpago' => $pagos[2]->id_pag, 'numero_cuota' => 1, 'monto' => 75, 'monto_pagado' => 75, 'saldo' => 0, 'fecha_acordada' => $hoy->copy()->subDays(20)->format('Y-m-d'), 'fecha_pago_real' => $hoy->copy()->subDays(20)->format('Y-m-d'), 'estado' => 'pagada'],
            ['fkpago' => $pagos[2]->id_pag, 'numero_cuota' => 2, 'monto' => 75, 'monto_pagado' => 5, 'saldo' => 70, 'fecha_acordada' => $hoy->copy()->addDays(3)->format('Y-m-d'), 'estado' => 'pendiente'],
            ['fkpago' => $pagos[7]->id_pag, 'numero_cuota' => 1, 'monto' => 650, 'monto_pagado' => 600, 'saldo' => 50, 'fecha_acordada' => $hoy->copy()->startOfMonth()->format('Y-m-d'), 'fecha_pago_real' => $hoy->copy()->startOfMonth()->format('Y-m-d'), 'estado' => 'parcial'],
            ['fkpago' => $pagos[7]->id_pag, 'numero_cuota' => 2, 'monto' => 650, 'monto_pagado' => 0, 'saldo' => 650, 'fecha_acordada' => $hoy->copy()->addDays(15)->format('Y-m-d'), 'estado' => 'pendiente'],
            ['fkventa' => $ventas[2]->id_venta, 'numero_cuota' => 1, 'monto' => 20, 'monto_pagado' => 20, 'saldo' => 0, 'fecha_acordada' => $hoy->format('Y-m-d'), 'fecha_pago_real' => $hoy->format('Y-m-d'), 'estado' => 'pagada'],
            ['fkventa' => $ventas[2]->id_venta, 'numero_cuota' => 2, 'monto' => 25, 'monto_pagado' => 0, 'saldo' => 25, 'fecha_acordada' => $hoy->copy()->addDays(3)->format('Y-m-d'), 'estado' => 'pendiente'],
            ['fkpago' => $pagos[11]->id_pag, 'numero_cuota' => 1, 'monto' => 25, 'monto_pagado' => 20, 'saldo' => 5, 'fecha_acordada' => $hoy->copy()->subDays(2)->format('Y-m-d'), 'fecha_pago_real' => $hoy->copy()->subDays(2)->format('Y-m-d'), 'estado' => 'parcial'],
            ['fkpago' => $pagos[11]->id_pag, 'numero_cuota' => 2, 'monto' => 25, 'monto_pagado' => 0, 'saldo' => 25, 'fecha_acordada' => $hoy->copy()->addDays(2)->format('Y-m-d'), 'estado' => 'pendiente'],
            ['fkpago' => $pagos[12]->id_pag, 'numero_cuota' => 1, 'monto' => 75, 'monto_pagado' => 75, 'saldo' => 0, 'fecha_acordada' => $hoy->copy()->subDays(5)->format('Y-m-d'), 'fecha_pago_real' => $hoy->copy()->subDays(5)->format('Y-m-d'), 'estado' => 'pagada'],
            ['fkpago' => $pagos[12]->id_pag, 'numero_cuota' => 2, 'monto' => 75, 'monto_pagado' => 25, 'saldo' => 50, 'fecha_acordada' => $hoy->copy()->addDays(5)->format('Y-m-d'), 'estado' => 'parcial'],
            ['fkventa' => $ventas[12]->id_venta, 'numero_cuota' => 1, 'monto' => 15, 'monto_pagado' => 15, 'saldo' => 0, 'fecha_acordada' => $hoy->format('Y-m-d'), 'fecha_pago_real' => $hoy->format('Y-m-d'), 'estado' => 'pagada'],
            ['fkventa' => $ventas[12]->id_venta, 'numero_cuota' => 2, 'monto' => 25, 'monto_pagado' => 0, 'saldo' => 25, 'fecha_acordada' => $hoy->copy()->addDays(4)->format('Y-m-d'), 'estado' => 'pendiente'],
        ];
        foreach ($cuotasData as $data) {
            if (! empty($data['fkpago'])) {
                $key = ['fkpago' => $data['fkpago'], 'numero_cuota' => $data['numero_cuota']];
            } else {
                $key = ['fkventa' => $data['fkventa'], 'numero_cuota' => $data['numero_cuota']];
            }
            $valores = $data;
            unset($valores['fkpago'], $valores['fkventa'], $valores['numero_cuota']);
            Cuota::updateOrCreate($key, $valores);
        }

        // Reubica las asistencias antiguas del dataset demo dentro de los últimos 30 días.
        Asistencia::where('visi_fecha', '<', $hoy->copy()->subDays(45))
            ->whereIn('fkuser', [$recepcion->id, $admin->id, $empleado->id])
            ->get()
            ->each(function (Asistencia $asistencia) use ($hoy) {
                $asistencia->update([
                    'visi_fecha' => $hoy->copy()->subDays(rand(0, 30))->setTime(rand(6, 21), rand(0, 59)),
                ]);
            });

        // Asegura visitas recientes para cada alumno (incluye los nuevos del dataset).
        foreach ($alumnos as $alumno) {
            $visitasRecientes = Asistencia::where('fkalum', $alumno->id_alumno)
                ->where('visi_fecha', '>=', $hoy->copy()->subDays(30))
                ->count();

            if ($visitasRecientes >= 3) {
                continue;
            }

            $faltantes = rand(4, 10) - $visitasRecientes;
            for ($d = 0; $d < $faltantes; $d++) {
                Asistencia::create([
                    'fkalum' => $alumno->id_alumno,
                    'fkuser' => $recepcion->id,
                    'fksede' => $alumno->fksede,
                    'visi_fecha' => $hoy->copy()->subDays(rand(0, 30))->setTime(rand(6, 21), rand(0, 59)),
                    'tipo_ingreso' => ['codigo', 'dni', 'qr', 'huella'][rand(0, 3)],
                ]);
            }
        }

        // Garantiza asistencias de hoy para que el dashboard tenga movimiento diario.
        if (Asistencia::whereDate('visi_fecha', $hoy->toDateString())->count() === 0) {
            foreach ($alumnos as $index => $alumno) {
                if ($index % 2 !== 0) {
                    continue;
                }
                Asistencia::create([
                    'fkalum' => $alumno->id_alumno,
                    'fkuser' => $recepcion->id,
                    'fksede' => $alumno->fksede,
                    'visi_fecha' => $hoy->copy()->setTime(7 + ($index % 8), rand(0, 59)),
                    'tipo_ingreso' => ['codigo', 'dni', 'qr'][$index % 3],
                ]);
            }
        }

        $gastosData = [
            [
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'fkcategoria' => 1,
                'gas_fecha' => $hoy->copy()->subDays(5)->format('Y-m-d'),
                'gas_concepto' => 'Reparación de equipos de cardio',
                'gas_monto' => 350,
                'gas_observacion' => 'Cambio de correa en 2 cintas',
                'estado' => 'aprobado',
                'aprobado_por' => $admin->id,
                'fecha_aprobacion' => $hoy->copy()->subDays(4)->format('Y-m-d H:i:s'),
            ],
            [
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'fkcategoria' => 2,
                'gas_fecha' => $hoy->copy()->subDays(10)->format('Y-m-d'),
                'gas_concepto' => 'Recibo de luz',
                'gas_monto' => 800,
                'gas_observacion' => 'Mes anterior',
                'estado' => 'aprobado',
                'aprobado_por' => $admin->id,
                'fecha_aprobacion' => $hoy->copy()->subDays(9)->format('Y-m-d H:i:s'),
            ],
            [
                'fksede' => $sede->id_sede,
                'fkuser' => $empleado->id,
                'fkcategoria' => 4,
                'gas_fecha' => $hoy->copy()->subDays(3)->format('Y-m-d'),
                'gas_concepto' => 'Pago instructor de yoga',
                'gas_monto' => 500,
                'gas_observacion' => 'Clases del mes',
                'estado' => 'pendiente',
            ],
            [
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'fkcategoria' => 3,
                'gas_fecha' => $hoy->copy()->subDays(2)->format('Y-m-d'),
                'gas_concepto' => 'Compra de toallas y productos de limpieza',
                'gas_monto' => 120,
                'gas_observacion' => 'Reposición mensual',
                'estado' => 'pendiente',
            ],
            [
                'fksede' => $sede2->id_sede,
                'fkuser' => $empleado->id,
                'fkcategoria' => 5,
                'gas_fecha' => $hoy->copy()->subDays(7)->format('Y-m-d'),
                'gas_concepto' => 'Publicidad en redes sociales',
                'gas_monto' => 200,
                'gas_observacion' => 'Campaña Facebook e Instagram',
                'estado' => 'rechazado',
                'aprobado_por' => $admin->id,
                'fecha_aprobacion' => $hoy->copy()->subDays(6)->format('Y-m-d H:i:s'),
                'motivo_rechazo' => 'No se presentó la cotización previa',
            ],
            [
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'fkcategoria' => 1,
                'gas_fecha' => $hoy->copy()->subDay()->format('Y-m-d'),
                'gas_concepto' => 'Mantenimiento de área de pesas',
                'gas_monto' => 180,
                'gas_observacion' => 'Cambio de cableado y ajuste de máquinas',
                'estado' => 'aprobado',
                'aprobado_por' => $admin->id,
                'fecha_aprobacion' => $hoy->copy()->subDay()->setTime(18, 0)->format('Y-m-d H:i:s'),
            ],
            [
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'fkcategoria' => 2,
                'gas_fecha' => $hoy->copy()->subDays(3)->format('Y-m-d'),
                'gas_concepto' => 'Recibo de internet fibra óptica',
                'gas_monto' => 120,
                'gas_observacion' => 'Servicio mensual de internet',
                'estado' => 'aprobado',
                'aprobado_por' => $admin->id,
                'fecha_aprobacion' => $hoy->copy()->subDays(2)->format('Y-m-d H:i:s'),
            ],
            [
                'fksede' => $sede2->id_sede,
                'fkuser' => $empleado->id,
                'fkcategoria' => 3,
                'gas_fecha' => $hoy->format('Y-m-d'),
                'gas_concepto' => 'Insumos de primeros auxilios',
                'gas_monto' => 65,
                'gas_observacion' => 'Botiquín y vendajes',
                'estado' => 'pendiente',
            ],
            [
                'fksede' => $sede2->id_sede,
                'fkuser' => $empleado->id,
                'fkcategoria' => 1,
                'gas_fecha' => $hoy->copy()->subDays(2)->format('Y-m-d'),
                'gas_concepto' => 'Limpieza profunda de vestuarios',
                'gas_monto' => 90,
                'gas_observacion' => 'Servicio externo de limpieza',
                'estado' => 'aprobado',
                'aprobado_por' => $admin->id,
                'fecha_aprobacion' => $hoy->copy()->subDay()->format('Y-m-d H:i:s'),
            ],
        ];
        foreach ($gastosData as $data) {
            $gasto = Gasto::firstOrCreate(
                ['gas_concepto' => $data['gas_concepto'], 'fksede' => $data['fksede']],
                $data
            );

            $fechas = ['gas_fecha' => $data['gas_fecha']];
            if (array_key_exists('fecha_aprobacion', $data)) {
                $fechas['fecha_aprobacion'] = $data['fecha_aprobacion'];
            }
            $gasto->update($fechas);
        }

        $movimientosData = [
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'ingreso', 'monto' => 150, 'concepto' => 'Pago membresía - Juan García'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'ingreso', 'monto' => 180, 'concepto' => 'Venta producto - Whey Protein'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'ingreso', 'monto' => 24, 'concepto' => 'Venta producto - Gatorade x3'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'ingreso', 'monto' => 10, 'concepto' => 'Pago membresía diaria - Diego Vargas'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'egreso', 'monto' => 50, 'concepto' => 'Compra de agua embotellada'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'ingreso', 'monto' => 150, 'concepto' => 'Pago membresía - María Rodríguez'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'ingreso', 'monto' => 80, 'concepto' => 'Abono membresía - Carlos Mendoza'],
            ['fkcaja' => $caja->id_caja, 'fkuser' => $admin->id, 'tipo' => 'egreso', 'monto' => 120, 'concepto' => 'Compra de insumos de limpieza'],
        ];
        foreach ($movimientosData as $i => $data) {
            $data['created_at'] = $hoy->copy()->setTime(9, 5)->addMinutes($i * 4);
            MovimientoCaja::updateOrCreate(
                ['fkcaja' => $data['fkcaja'], 'concepto' => $data['concepto']],
                $data
            );
        }

        $movimientosExtra = [
            ['fkcaja' => $cajaAyer->id_caja, 'fkuser' => $empleado->id, 'tipo' => 'ingreso', 'monto' => 150, 'concepto' => 'Venta de producto - Shaker', 'fecha' => $hoy->copy()->subDay()->setTime(9, 30)],
            ['fkcaja' => $cajaAyer->id_caja, 'fkuser' => $empleado->id, 'tipo' => 'egreso', 'monto' => 20, 'concepto' => 'Compra de hielo', 'fecha' => $hoy->copy()->subDay()->setTime(12, 0)],
            ['fkcaja' => $cajaHoy->id_caja, 'fkuser' => $empleado->id, 'tipo' => 'ingreso', 'monto' => 150, 'concepto' => 'Pago membresía - Valentina Castro', 'fecha' => $hoy->copy()->setTime(9, 15)],
            ['fkcaja' => $cajaHoy->id_caja, 'fkuser' => $empleado->id, 'tipo' => 'ingreso', 'monto' => 50, 'concepto' => 'Venta de producto - Botella térmica', 'fecha' => $hoy->copy()->setTime(9, 45)],
        ];
        foreach ($movimientosExtra as $data) {
            $fecha = $data['fecha'];
            unset($data['fecha']);
            $data['created_at'] = $fecha;
            MovimientoCaja::updateOrCreate(
                ['fkcaja' => $data['fkcaja'], 'concepto' => $data['concepto']],
                $data
            );
        }

        $comisionesData = [
            [
                'fkuser' => $ventasUser->id,
                'fkcaja' => $caja->id_caja,
                'fkventa' => $ventas[1]->id_venta,
                'porcentaje' => 8,
                'monto' => 24,
                'tipo' => 'venta',
                'comision_base' => 1.92,
                'penalizacion' => 0,
                'comision_final' => 1.92,
                'estado' => 'pendiente_revision',
                'fecha_habilitacion' => $hoy->copy()->subDay()->setTime(18, 0)->format('Y-m-d H:i:s'),
                'fecha_acordada_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
            ],
            [
                'fkuser' => $ventasUser->id,
                'fkcaja' => $caja->id_caja,
                'fkventa' => $ventas[3]->id_venta,
                'porcentaje' => 5,
                'monto' => 35,
                'tipo' => 'venta',
                'comision_base' => 1.75,
                'penalizacion' => 0,
                'comision_final' => 1.75,
                'estado' => 'pendiente_revision',
                'fecha_habilitacion' => $hoy->copy()->subDay()->setTime(18, 0)->format('Y-m-d H:i:s'),
                'fecha_acordada_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
            ],
            [
                'fkuser' => $ventasUser->id,
                'fkcaja' => $caja->id_caja,
                'fkventa' => $ventas[6]->id_venta,
                'porcentaje' => 8,
                'monto' => 12,
                'tipo' => 'venta',
                'comision_base' => 0.96,
                'penalizacion' => 0,
                'comision_final' => 0.96,
                'estado' => 'pendiente_revision',
                'fecha_habilitacion' => $hoy->format('Y-m-d H:i:s'),
                'fecha_acordada_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
            ],
            [
                'fkuser' => $ventasUser->id,
                'fkcaja' => $caja->id_caja,
                'fkventa' => $ventas[9]->id_venta,
                'porcentaje' => 12,
                'monto' => 120,
                'tipo' => 'venta',
                'comision_base' => 14.4,
                'penalizacion' => 0,
                'comision_final' => 14.4,
                'estado' => 'pendiente_revision',
                'fecha_habilitacion' => $hoy->format('Y-m-d H:i:s'),
                'fecha_acordada_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
            ],
        ];

        foreach ($comisionesData as $data) {
            $comision = Comision::firstOrCreate(
                ['fkventa' => $data['fkventa'], 'tipo' => 'venta'],
                $data
            );

            $fechas = [
                'fecha_habilitacion' => $data['fecha_habilitacion'],
                'fecha_acordada_pago' => $data['fecha_acordada_pago'],
            ];
            if ($comision->fecha_aprobacion) {
                $fechas['fecha_aprobacion'] = $hoy->copy()->subDay()->setTime(19, 0);
            }
            $comision->update($fechas);
        }

        $comisionMembresia = Comision::firstOrCreate(
            ['fkuser' => $admin->id, 'tipo' => 'membresia', 'fkventa' => null, 'monto' => 150],
            [
                'fkcaja' => $caja->id_caja,
                'porcentaje' => 10,
                'comision_base' => 15,
                'penalizacion' => 0,
                'comision_final' => 15,
                'estado' => 'liquidada',
                'fecha_habilitacion' => $hoy->copy()->subDays(12)->format('Y-m-d H:i:s'),
                'fecha_acordada_pago' => $hoy->copy()->subDays(10)->format('Y-m-d'),
                'fecha_pago_real' => $hoy->copy()->subDays(9)->format('Y-m-d'),
            ]
        );
        $comisionMembresia->update([
            'fecha_habilitacion' => $hoy->copy()->subDays(12)->format('Y-m-d H:i:s'),
            'fecha_acordada_pago' => $hoy->copy()->subDays(10)->format('Y-m-d'),
            'fecha_pago_real' => $comisionMembresia->fecha_pago_real ? $hoy->copy()->subDays(9)->format('Y-m-d') : null,
        ]);

        $migracionCobranza = require database_path('migrations/2026_09_23_000001_consolidate_pagos_into_cobranza.php');
        $migracionCobranza->up();

        // Sincroniza ventas/abonos/cuotas/membresías recién migrados con las fechas actuales.
        foreach ($pagos as $pago) {
            $venta = Venta::where('legacy_pago_id', $pago->id_pag)->first();
            if (! $venta) {
                continue;
            }

            $pagado = (float) $pago->monto_pagado;
            $saldo = (float) $pago->saldo;

            $venta->update([
                'fkcaja' => ((int) $pago->fkuser === (int) $admin->id) ? $caja->id_caja : $venta->fkcaja,
                'fkmem' => $pago->fkmem,
                'venta_fecha' => $pago->created_at->toDateString(),
                'estado_pago' => $pagado <= 0 ? 'pendiente' : ($saldo > 0 ? 'parcial' : 'pagado'),
                'venta_total' => $pago->total,
                'venta_descuento' => $pago->pag_descuento,
                'monto_pagado' => $pagado,
                'saldo' => $pago->saldo,
                'fecha_acordada' => $saldo > 0 ? $pago->fecha_limite_pago : null,
                'pagada_at' => $saldo <= 0 ? $pago->created_at : null,
                'created_at' => $pago->created_at,
            ]);

            MembresiaAlumno::where('fkventa', $venta->id_venta)->update([
                'fecha_inicio' => $pago->pag_inicio,
                'fecha_fin' => $pago->pag_fin,
                'estado' => Carbon::parse($pago->pag_fin)->lt($hoy->copy()->startOfDay()) ? 'vencida' : 'activa',
            ]);

            Abono::where('legacy_pago_id', $pago->id_pag)->update([
                'fecha_abono' => $pago->created_at,
                'created_at' => $pago->created_at,
            ]);
        }

        foreach ($ventas as $venta) {
            $fechaVenta = $venta->created_at ?? $hoy->copy();
            Abono::where('fkventa', $venta->id_venta)
                ->where('legacy_pago_id', null)
                ->update([
                    'fecha_abono' => $fechaVenta,
                    'created_at' => $fechaVenta,
                ]);
        }

        // Comisión de ejemplo para una venta de membresía recién migrada.
        $ventaMembresia = Venta::where('legacy_pago_id', $pagos[10]->id_pag)->first();
        if ($ventaMembresia) {
            $comisionVentaMembresia = Comision::firstOrCreate(
                ['fkventa' => $ventaMembresia->id_venta, 'tipo' => 'membresia'],
                [
                    'fkuser' => $admin->id,
                    'fkcaja' => $caja->id_caja,
                    'porcentaje' => 12,
                    'monto' => 400,
                    'comision_base' => 48,
                    'penalizacion' => 0,
                    'comision_final' => 48,
                    'estado' => 'aprobada',
                    'fecha_habilitacion' => $hoy->format('Y-m-d H:i:s'),
                    'fecha_aprobacion' => $hoy->copy()->setTime(18, 0),
                    'fecha_acordada_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
                ]
            );
            $comisionVentaMembresia->update([
                'fecha_habilitacion' => $hoy->format('Y-m-d H:i:s'),
                'fecha_acordada_pago' => $hoy->copy()->addDays(15)->format('Y-m-d'),
            ]);
        }

        // Eventos y actividades de ejemplo con fecha actual.
        $eventosData = [
            [
                'event_nombre' => 'Clase de Funcional',
                'event_descripcion' => 'Entrenamiento funcional para todos los niveles',
                'event_fecha' => $hoy->copy()->addDays(2)->format('Y-m-d'),
                'event_precio' => 15,
                'event_cupo' => 20,
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'event_estado' => 'A',
            ],
            [
                'event_nombre' => 'Maratón de Spinning',
                'event_descripcion' => 'Ruta ciclística indoor de 60 minutos',
                'event_fecha' => $hoy->copy()->addDays(5)->format('Y-m-d'),
                'event_precio' => 20,
                'event_cupo' => 30,
                'fksede' => $sede2->id_sede,
                'fkuser' => $empleado->id,
                'event_estado' => 'A',
            ],
            [
                'event_nombre' => 'Taller de Nutrición Deportiva',
                'event_descripcion' => 'Charlas sobre alimentación y rendimiento',
                'event_fecha' => $hoy->copy()->addDays(9)->format('Y-m-d'),
                'event_precio' => 0,
                'event_cupo' => 15,
                'fksede' => $sede->id_sede,
                'fkuser' => $admin->id,
                'event_estado' => 'A',
            ],
        ];

        $eventos = [];
        foreach ($eventosData as $data) {
            $eventos[] = Evento::updateOrCreate(
                ['event_nombre' => $data['event_nombre']],
                $data
            );
        }

        $inscripcionesData = [
            ['evento' => 0, 'alumno' => $alumnos[0], 'fkmetodo' => 1, 'insc_estado_pago' => 'completo', 'insc_asistio' => false],
            ['evento' => 0, 'alumno' => $alumnos[12], 'fkmetodo' => 2, 'insc_estado_pago' => 'completo', 'insc_asistio' => false],
            ['evento' => 0, 'alumno' => $alumnos[15], 'fkmetodo' => 1, 'insc_estado_pago' => 'pendiente', 'insc_asistio' => false],
            ['evento' => 1, 'alumno' => $alumnos[4], 'fkmetodo' => 1, 'insc_estado_pago' => 'completo', 'insc_asistio' => false],
            ['evento' => 1, 'alumno' => $alumnos[15], 'fkmetodo' => 4, 'insc_estado_pago' => 'completo', 'insc_asistio' => false],
            ['evento' => 1, 'alumno' => $alumnos[18], 'fkmetodo' => 2, 'insc_estado_pago' => 'pendiente', 'insc_asistio' => false],
            ['evento' => 2, 'alumno' => $alumnos[1], 'fkmetodo' => 1, 'insc_estado_pago' => 'completo', 'insc_asistio' => false],
            ['evento' => 2, 'alumno' => $alumnos[13], 'fkmetodo' => 1, 'insc_estado_pago' => 'completo', 'insc_asistio' => false],
        ];
        foreach ($inscripcionesData as $data) {
            $evento = $eventos[$data['evento']];
            $alumno = $data['alumno'];
            $monto = (float) $evento->event_precio;
            $esPendiente = $data['insc_estado_pago'] === 'pendiente' && $monto > 0;

            $inscripcion = EventoInscripcion::firstOrNew([
                'fk_evento' => $evento->id_evento,
                'fkalum' => $alumno->id_alumno,
            ]);
            $inscripcion->fill([
                'insc_nombre' => $alumno->alum_nombre.' '.$alumno->alum_apellido,
                'insc_telefono' => $alumno->alum_telefo,
                'insc_monto' => $evento->event_precio,
                'insc_asistio' => $data['insc_asistio'],
                'fkuser' => $evento->fkuser,
            ]);

            if (! $inscripcion->exists) {
                $inscripcion->insc_estado_pago = $monto <= 0 ? 'completo' : $data['insc_estado_pago'];
                $inscripcion->fkmetodo = $esPendiente || $monto <= 0 ? null : $data['fkmetodo'];
            }
            $inscripcion->save();

            if ($monto > 0 && ! $inscripcion->fkventa) {
                $fechaAcordada = $esPendiente
                    ? ($evento->event_fecha->greaterThan($hoy->copy()->startOfDay())
                        ? $evento->event_fecha->toDateString()
                        : $hoy->toDateString())
                    : null;

                $ventaEvento = Venta::create([
                    'fkalum' => $alumno->id_alumno,
                    'fkusers' => $admin->id,
                    'fksede' => $evento->fksede ?? $sede->id_sede,
                    'fkcaja' => $esPendiente ? null : $caja->id_caja,
                    'fkmetodo' => $esPendiente ? null : $data['fkmetodo'],
                    'tipo_venta' => 'evento',
                    'estado_venta' => 'completado',
                    'estado_pago' => $esPendiente ? 'pendiente' : 'pagado',
                    'venta_total' => $monto,
                    'venta_descuento' => 0,
                    'monto_pagado' => $esPendiente ? 0 : $monto,
                    'saldo' => $esPendiente ? $monto : 0,
                    'fecha_acordada' => $fechaAcordada,
                    'pagada_at' => $esPendiente ? null : now(),
                    'venta_fecha' => $hoy->toDateString(),
                    'observacion' => 'Inscripción a evento: '.$evento->event_nombre.' ('.$inscripcion->insc_nombre.')',
                ]);

                if ($esPendiente) {
                    Cuota::create([
                        'fkventa' => $ventaEvento->id_venta,
                        'numero_cuota' => 1,
                        'monto' => $monto,
                        'monto_pagado' => 0,
                        'saldo' => $monto,
                        'fecha_acordada' => $fechaAcordada,
                        'estado' => 'pendiente',
                    ]);
                } else {
                    Abono::create([
                        'fkventa' => $ventaEvento->id_venta,
                        'fkmetodo' => $data['fkmetodo'],
                        'fksede' => $ventaEvento->fksede,
                        'fkcaja' => $caja->id_caja,
                        'fkuser' => $admin->id,
                        'monto' => $monto,
                        'recargo' => 0,
                        'fecha_abono' => now(),
                        'observacion' => 'Cobro inicial de la venta',
                    ]);
                }

                $inscripcion->update([
                    'fkventa' => $ventaEvento->id_venta,
                    'fkmetodo' => $esPendiente ? null : $data['fkmetodo'],
                    'insc_estado_pago' => $esPendiente ? 'pendiente' : 'completo',
                ]);
            } elseif ($monto <= 0) {
                $inscripcion->update([
                    'insc_estado_pago' => 'completo',
                    'fkmetodo' => null,
                ]);
            }
        }

        // Genera notificaciones internas (membresías por vencer/vencidas y pagos pendientes/vencidos).
        app(NotificationService::class)->generarNotificaciones();
    }
}
