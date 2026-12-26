<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Comision;
use App\Models\Evento;
use App\Models\EventoInscripcion;
use App\Models\Gasto;
use App\Models\MembresiaAlumno;
use App\Models\Producto;
use App\Models\ProductoSede;
use App\Models\Sede;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const POR_PAGINA = 15;

    public function reporteVentas(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $empleadoId, ?string $tipoVenta, ?int $porPagina = null)
    {
        $base = $this->consultaVentas($fechaInicio, $fechaFin, $sedeId, $empleadoId, $tipoVenta);

        $resumen = (clone $base)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(ventas.venta_total), 0) as total')
            ->first();

        $porTipo = (clone $base)
            ->selectRaw('ventas.tipo_venta as clave, SUM(ventas.venta_total) as total')
            ->groupBy('ventas.tipo_venta')
            ->pluck('total', 'clave')
            ->map(fn ($total) => (float) $total);

        $porMetodo = (clone $base)
            ->leftJoin('metodos_pago', 'metodos_pago.id_metod', '=', 'ventas.fkmetodo')
            ->selectRaw("COALESCE(metodos_pago.metod_nombre, 'Sin m\u{00E9}todo') as metodo, SUM(ventas.venta_total) as total")
            ->groupBy('metodo')
            ->pluck('total', 'metodo')
            ->map(fn ($total) => (float) $total);

        $consulta = $this->consultaVentasDetalle($fechaInicio, $fechaFin, $sedeId, $empleadoId, $tipoVenta);

        $ventas = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'ventas' => $ventas,
            'total' => (float) ($resumen->total ?? 0),
            'cantidad' => (int) ($resumen->cantidad ?? 0),
            'por_tipo' => $porTipo,
            'por_metodo' => $porMetodo,
        ];
    }

    public function consultaVentasDetalle(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $empleadoId, ?string $tipoVenta): Builder
    {
        return $this->consultaVentas($fechaInicio, $fechaFin, $sedeId, $empleadoId, $tipoVenta)
            ->select($this->columnasVentas())
            ->with([
                'alumno:id_alumno,alum_nombre,alum_apellido',
                'user:id,name',
                'sede:id_sede,sede_nombre',
                'producto:id_productos,prod_nombre',
                'metodo:id_metod,metod_nombre',
                'membresia:id_mem,mem_nombre',
                'membresiaAlumno:id_membresia_alumno,fkventa,fkmem',
                'membresiaAlumno.membresia:id_mem,mem_nombre',
                'eventoInscripcion:id_inscripcion,fkventa,fkalum,fk_evento,insc_nombre',
                'eventoInscripcion.alumno:id_alumno,alum_nombre,alum_apellido',
                'eventoInscripcion.evento:id_evento,event_nombre',
            ])
            ->orderByDesc('ventas.created_at')
            ->orderByDesc('ventas.id_venta');
    }

    public function consultaVentas(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $empleadoId, ?string $tipoVenta): Builder
    {
        $query = Venta::query();
        $this->aplicarRango($query, 'ventas.created_at', $fechaInicio, $fechaFin);

        if ($sedeId) {
            $query->where('ventas.fksede', $sedeId);
        }
        if ($empleadoId) {
            $query->where('ventas.fkusers', $empleadoId);
        }
        if ($tipoVenta) {
            $query->where('ventas.tipo_venta', $tipoVenta);
        }

        return $query;
    }

    public function reporteMembresias(?string $estado, ?int $sedeId, ?int $porPagina = null)
    {
        $base = $this->consultaMembresias($estado, $sedeId);
        $cantidad = (clone $base)->count();

        $consulta = (clone $base)
            ->select($this->columnasMembresia())
            ->with([
                'alumno:id_alumno,alum_nombre,alum_apellido,alum_numDoc,alum_telefo,fksede',
                'alumno.sede:id_sede,sede_nombre',
                'membresia:id_mem,mem_nombre',
            ])
            ->orderBy('membresias_alumno.fecha_fin')
            ->orderBy('membresias_alumno.id_membresia_alumno');

        $membresias = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'membresias' => $membresias,
            'cantidad' => $cantidad,
        ];
    }

    public function consultaMembresias(?string $estado, ?int $sedeId): Builder
    {
        $query = MembresiaAlumno::query();
        $hoy = now()->format('Y-m-d');

        if ($estado === 'activa') {
            $query->where('membresias_alumno.estado', 'activa')->where('membresias_alumno.fecha_fin', '>=', $hoy);
        } elseif ($estado === 'por_vencer') {
            $fechaLimite = now()->addDays(5)->format('Y-m-d');
            $query->where('membresias_alumno.estado', 'activa')->whereBetween('membresias_alumno.fecha_fin', [$hoy, $fechaLimite]);
        } elseif ($estado === 'vencida') {
            $query->where(function ($q) use ($hoy) {
                $q->where('membresias_alumno.estado', 'vencida')
                    ->orWhere(function ($q2) use ($hoy) {
                        $q2->where('membresias_alumno.estado', 'activa')->where('membresias_alumno.fecha_fin', '<', $hoy);
                    });
            });
        }

        if ($sedeId) {
            $query->whereHas('alumno', fn ($q) => $q->where('fksede', $sedeId));
        }

        return $query;
    }

    public function reporteProductos(?int $sedeId, ?int $categoriaId, ?int $porPagina = null)
    {
        $base = $this->consultaProductos($sedeId, $categoriaId);
        $resumen = (clone $base)->selectRaw(
            'COUNT(*) as cantidad,
             COALESCE(SUM(COALESCE(stock_agregado.stock_total, 0)), 0) as total_stock,
             COALESCE(SUM(COALESCE(stock_agregado.stock_total, 0) * productos.prod_precio), 0) as valor_total,
             COALESCE(SUM(CASE WHEN COALESCE(stock_agregado.stock_total, 0) <= productos.prod_stock_minimo THEN 1 ELSE 0 END), 0) as stock_critico'
        )->first();

        $consulta = (clone $base)
            ->select('productos.*')
            ->selectRaw('COALESCE(stock_agregado.stock_total, 0) as stock_mostrar')
            ->with('categoria:id_categoria,cat_nombre')
            ->orderBy('productos.prod_nombre')
            ->orderBy('productos.id_productos');

        $productos = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'productos' => $productos,
            'cantidad' => (int) ($resumen->cantidad ?? 0),
            'sede_mostrar' => $sedeId ? Sede::find($sedeId)?->sede_nombre : null,
            'total_stock' => (int) ($resumen->total_stock ?? 0),
            'valor_total' => (float) ($resumen->valor_total ?? 0),
            'stock_critico' => (int) ($resumen->stock_critico ?? 0),
        ];
    }

    public function consultaProductos(?int $sedeId, ?int $categoriaId): Builder
    {
        $stockSub = ProductoSede::query()
            ->selectRaw('fkproducto, SUM(stock) as stock_total')
            ->when($sedeId, fn ($q) => $q->where('fksede', $sedeId))
            ->groupBy('fkproducto');

        $query = Producto::query()
            ->leftJoinSub($stockSub, 'stock_agregado', fn ($join) => $join->on('stock_agregado.fkproducto', '=', 'productos.id_productos'));

        if ($categoriaId) {
            $query->where('productos.fkcategoria', $categoriaId);
        }

        return $query;
    }

    public function reporteComisiones(?string $fechaInicio, ?string $fechaFin, ?int $empleadoId, ?int $porPagina = null)
    {
        $base = $this->consultaComisiones($fechaInicio, $fechaFin, $empleadoId);

        $resumen = (clone $base)->selectRaw(
            'COUNT(*) as cantidad,
             COALESCE(SUM(CASE WHEN comisiones.estado != ? THEN comisiones.comision_base ELSE 0 END), 0) as total_base,
             COALESCE(SUM(CASE WHEN comisiones.estado != ? THEN comisiones.penalizacion ELSE 0 END), 0) as total_penalizaciones,
             COALESCE(SUM(CASE WHEN comisiones.estado != ? THEN comisiones.comision_final ELSE 0 END), 0) as total_final',
            [Comision::ESTADO_ANULADA, Comision::ESTADO_ANULADA, Comision::ESTADO_ANULADA]
        )->first();

        $porEmpleado = (clone $base)
            ->where('comisiones.estado', '!=', Comision::ESTADO_ANULADA)
            ->leftJoin('users', 'users.id', '=', 'comisiones.fkuser')
            ->selectRaw("COALESCE(users.name, 'N/A') as empleado,
                SUM(comisiones.comision_base) as base,
                SUM(comisiones.penalizacion) as penalizacion,
                SUM(comisiones.comision_final) as final")
            ->groupBy('empleado')
            ->get()
            ->mapWithKeys(fn ($fila) => [$fila->empleado => [
                'base' => (float) $fila->base,
                'penalizacion' => (float) $fila->penalizacion,
                'final' => (float) $fila->final,
            ]]);

        $consulta = (clone $base)
            ->select([
                'comisiones.id_comision',
                'comisiones.fkuser',
                'comisiones.fkventa',
                'comisiones.tipo',
                'comisiones.estado',
                'comisiones.comision_base',
                'comisiones.penalizacion',
                'comisiones.comision_final',
                'comisiones.created_at',
            ])
            ->with([
                'usuario:id,name',
                'venta:id_venta,fkalum',
                'venta.alumno:id_alumno,alum_nombre,alum_apellido',
            ])
            ->orderByDesc('comisiones.created_at')
            ->orderByDesc('comisiones.id_comision');

        $comisiones = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'comisiones' => $comisiones,
            'total_base' => (float) ($resumen->total_base ?? 0),
            'total_penalizaciones' => (float) ($resumen->total_penalizaciones ?? 0),
            'total_final' => (float) ($resumen->total_final ?? 0),
            'cantidad' => (int) ($resumen->cantidad ?? 0),
            'por_empleado' => $porEmpleado,
        ];
    }

    public function consultaComisiones(?string $fechaInicio, ?string $fechaFin, ?int $empleadoId): Builder
    {
        $query = Comision::query()->where('comisiones.comision_final', '>', 0);
        $this->aplicarRango($query, 'comisiones.created_at', $fechaInicio, $fechaFin);

        if ($empleadoId) {
            $query->where('comisiones.fkuser', $empleadoId);
        }

        return $query;
    }

    public function reporteGastos(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $categoriaId, ?string $estado, ?int $porPagina = null)
    {
        $base = $this->consultaGastos($fechaInicio, $fechaFin, $sedeId, $categoriaId, $estado);

        $resumen = (clone $base)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(gastos.gas_monto), 0) as total')
            ->first();

        $porCategoria = (clone $base)
            ->leftJoin('categorias_gasto', 'categorias_gasto.id_categoria', '=', 'gastos.fkcategoria')
            ->selectRaw("COALESCE(categorias_gasto.cat_nombre, 'Sin categor\u{00ED}a') as categoria, SUM(gastos.gas_monto) as total")
            ->groupBy('categoria')
            ->pluck('total', 'categoria')
            ->map(fn ($total) => (float) $total);

        $consulta = (clone $base)
            ->select([
                'gastos.id_gasto',
                'gastos.fksede',
                'gastos.fkuser',
                'gastos.fkcategoria',
                'gastos.gas_fecha',
                'gastos.gas_concepto',
                'gastos.gas_monto',
                'gastos.estado',
            ])
            ->with([
                'categoria:id_categoria,cat_nombre',
                'user:id,name',
                'sede:id_sede,sede_nombre',
            ])
            ->orderByDesc('gastos.gas_fecha')
            ->orderByDesc('gastos.id_gasto');

        $gastos = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'gastos' => $gastos,
            'total' => (float) ($resumen->total ?? 0),
            'cantidad' => (int) ($resumen->cantidad ?? 0),
            'por_categoria' => $porCategoria,
        ];
    }

    public function consultaGastos(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $categoriaId, ?string $estado): Builder
    {
        $query = Gasto::query();
        $this->aplicarRango($query, 'gastos.gas_fecha', $fechaInicio, $fechaFin, false);

        if ($sedeId) {
            $query->where('gastos.fksede', $sedeId);
        }
        if ($categoriaId) {
            $query->where('gastos.fkcategoria', $categoriaId);
        }
        if ($estado) {
            $query->where('gastos.estado', $estado);
        }

        return $query;
    }

    public function reporteCaja(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $empleadoId, ?int $porPagina = null)
    {
        $base = $this->consultaCaja($fechaInicio, $fechaFin, $sedeId, $empleadoId);

        $resumen = (clone $base)->selectRaw(
            'COUNT(*) as cantidad,
             COALESCE(SUM(cajas.diferencia), 0) as total_diferencia,
             COALESCE(SUM(CASE WHEN cajas.diferencia IS NOT NULL AND cajas.diferencia != 0 THEN 1 ELSE 0 END), 0) as con_diferencia'
        )->first();

        $porMetodo = (clone $base)
            ->join('abonos', 'abonos.fkcaja', '=', 'cajas.id_caja')
            ->leftJoin('metodos_pago', 'metodos_pago.id_metod', '=', 'abonos.fkmetodo')
            ->selectRaw("COALESCE(metodos_pago.metod_nombre, 'Sin m\u{00E9}todo') as metodo, SUM(abonos.monto) as total")
            ->groupBy('metodo')
            ->pluck('total', 'metodo')
            ->map(fn ($total) => (float) $total)
            ->sortDesc();

        $consulta = (clone $base)
            ->select([
                'cajas.id_caja',
                'cajas.fksede',
                'cajas.fkuser',
                'cajas.fecha_apertura',
                'cajas.fecha_cierre',
                'cajas.monto_inicial',
                'cajas.total_ingresos_esperado',
                'cajas.monto_entregado',
                'cajas.diferencia',
                'cajas.estado',
            ])
            ->with([
                'usuario:id,name',
                'sede:id_sede,sede_nombre',
            ])
            ->orderByDesc('cajas.fecha_apertura')
            ->orderByDesc('cajas.id_caja');

        $cajas = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'cajas' => $cajas,
            'cantidad' => (int) ($resumen->cantidad ?? 0),
            'total_diferencia' => (float) ($resumen->total_diferencia ?? 0),
            'con_diferencia' => (int) ($resumen->con_diferencia ?? 0),
            'por_metodo' => $porMetodo,
        ];
    }

    public function consultaCaja(?string $fechaInicio, ?string $fechaFin, ?int $sedeId, ?int $empleadoId): Builder
    {
        $query = Caja::query();
        $this->aplicarRango($query, 'cajas.fecha_apertura', $fechaInicio, $fechaFin);

        if ($sedeId) {
            $query->where('cajas.fksede', $sedeId);
        }
        if ($empleadoId) {
            $query->where('cajas.fkuser', $empleadoId);
        }

        return $query;
    }

    public function reporteVencimientos(?int $mes, ?int $anio, ?int $sedeId, ?string $estado, ?int $porPagina = null)
    {
        $base = $this->consultaVencimientos($mes, $anio, $sedeId, $estado);
        $cantidad = (clone $base)->count();

        $consulta = (clone $base)
            ->select($this->columnasMembresia())
            ->with([
                'alumno:id_alumno,alum_nombre,alum_apellido,alum_numDoc,alum_telefo,fksede',
                'alumno.sede:id_sede,sede_nombre',
                'membresia:id_mem,mem_nombre',
            ])
            ->orderBy('membresias_alumno.fecha_fin')
            ->orderBy('membresias_alumno.id_membresia_alumno');

        $vencimientos = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();

        return [
            'vencimientos' => $vencimientos,
            'cantidad' => $cantidad,
        ];
    }

    public function consultaVencimientos(?int $mes, ?int $anio, ?int $sedeId, ?string $estado): Builder
    {
        $query = MembresiaAlumno::query();

        if ($anio && $mes) {
            $inicio = now()->setDate($anio, $mes, 1)->startOfMonth()->toDateString();
            $fin = now()->setDate($anio, $mes, 1)->endOfMonth()->toDateString();
            $query->whereBetween('membresias_alumno.fecha_fin', [$inicio, $fin]);
        } elseif ($anio) {
            $query->whereBetween('membresias_alumno.fecha_fin', ["{$anio}-01-01", "{$anio}-12-31"]);
        } elseif ($mes) {
            $this->aplicarMesEnTodosLosAnios($query, $mes);
        }

        if ($sedeId) {
            $query->whereHas('alumno', fn ($q) => $q->where('fksede', $sedeId));
        }

        $hoy = now()->format('Y-m-d');

        if ($estado === 'por_vencer') {
            $fechaLimite = now()->addDays(5)->format('Y-m-d');
            $query->where('membresias_alumno.estado', 'activa')->whereBetween('membresias_alumno.fecha_fin', [$hoy, $fechaLimite]);
        } elseif ($estado === 'vencido') {
            $query->where(function ($q) use ($hoy) {
                $q->where('membresias_alumno.estado', 'vencida')
                    ->orWhere(function ($q2) use ($hoy) {
                        $q2->where('membresias_alumno.estado', 'activa')->where('membresias_alumno.fecha_fin', '<', $hoy);
                    });
            });
        }

        return $query;
    }

    public function reporteEventos(?int $sedeId, ?string $fechaInicio, ?string $fechaFin, ?int $porPagina = null)
    {
        $base = $this->consultaEventos($sedeId, $fechaInicio, $fechaFin);
        $eventosFiltrados = (clone $base)->select('eventos.id_evento');

        $inscripciones = EventoInscripcion::query()
            ->whereIn('fk_evento', $eventosFiltrados)
            ->selectRaw(
                "COUNT(*) as inscritos,
                 COALESCE(SUM(CASE WHEN insc_estado_pago = 'completo' THEN 1 ELSE 0 END), 0) as pagados,
                 COALESCE(SUM(CASE WHEN insc_asistio = 1 THEN 1 ELSE 0 END), 0) as asistieron,
                 COALESCE(SUM(CASE WHEN fkventa IS NOT NULL THEN COALESCE((SELECT SUM(abonos.monto) FROM abonos WHERE abonos.fkventa = evento_inscripciones.fkventa), 0) WHEN insc_estado_pago = 'completo' THEN insc_monto ELSE 0 END), 0) as recaudado"
            )
            ->first();

        $totales = [
            'eventos' => (clone $base)->count(),
            'inscritos' => (int) ($inscripciones->inscritos ?? 0),
            'pagados' => (int) ($inscripciones->pagados ?? 0),
            'asistieron' => (int) ($inscripciones->asistieron ?? 0),
            'recaudado' => (float) ($inscripciones->recaudado ?? 0),
        ];

        $recaudadoSub = EventoInscripcion::query()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN evento_inscripciones.fkventa IS NOT NULL THEN COALESCE((SELECT SUM(abonos.monto) FROM abonos WHERE abonos.fkventa = evento_inscripciones.fkventa), 0) WHEN evento_inscripciones.insc_estado_pago = 'completo' THEN evento_inscripciones.insc_monto ELSE 0 END), 0)"
            )
            ->whereColumn('evento_inscripciones.fk_evento', 'eventos.id_evento');

        $consulta = (clone $base)
            ->select('eventos.*')
            ->addSelect(['recaudado' => $recaudadoSub])
            ->with('sede:id_sede,sede_nombre')
            ->withCount([
                'inscripciones as pagados_count' => fn ($q) => $q->where('insc_estado_pago', 'completo'),
                'inscripciones as asistieron_count' => fn ($q) => $q->where('insc_asistio', true),
                'inscripciones as inscritos_count',
            ])
            ->orderByDesc('eventos.event_fecha')
            ->orderByDesc('eventos.id_evento');

        $eventos = $porPagina ? $consulta->paginate($porPagina)->withQueryString() : $consulta->get();
        $eventos->each(fn (Evento $evento) => $evento->setAttribute('recaudado', (float) ($evento->recaudado ?? 0)));

        return [
            'eventos' => $eventos,
            'totales' => $totales,
        ];
    }

    public function consultaEventos(?int $sedeId, ?string $fechaInicio, ?string $fechaFin): Builder
    {
        $query = Evento::query();

        if ($sedeId) {
            $query->where('eventos.fksede', $sedeId);
        }
        $this->aplicarRango($query, 'eventos.event_fecha', $fechaInicio, $fechaFin, false);

        return $query;
    }

    /** Conserva el filtro histórico por mes sin envolver la columna del WHERE. */
    private function aplicarMesEnTodosLosAnios(Builder $query, int $mes): void
    {
        $expresion = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', fecha_fin) AS INTEGER)"
            : 'YEAR(fecha_fin)';
        $anios = MembresiaAlumno::selectRaw("DISTINCT {$expresion} as anio")->pluck('anio')->filter();
        if ($anios->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where(function ($rangos) use ($anios, $mes) {
            foreach ($anios as $anio) {
                $inicio = \Carbon\Carbon::parse(sprintf('%04d-%02d-01', (int) $anio, $mes));
                $rangos->orWhereBetween('membresias_alumno.fecha_fin', [$inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString()]);
            }
        });
    }

    private function aplicarRango(Builder $query, string $columna, ?string $inicio, ?string $fin, bool $conHora = true): void
    {
        if ($inicio) {
            $query->where($columna, '>=', $conHora ? $inicio.' 00:00:00' : $inicio);
        }
        if ($fin) {
            $query->where($columna, '<=', $conHora ? $fin.' 23:59:59' : $fin);
        }
    }

    private function columnasVentas(): array
    {
        return [
            'ventas.id_venta',
            'ventas.fkalum',
            'ventas.fkusers',
            'ventas.fksede',
            'ventas.fkmetodo',
            'ventas.fkproducto',
            'ventas.fkmem',
            'ventas.tipo_venta',
            'ventas.estado_venta',
            'ventas.estado_pago',
            'ventas.monto_pagado',
            'ventas.saldo',
            'ventas.venta_total',
            'ventas.created_at',
        ];
    }

    private function columnasMembresia(): array
    {
        return [
            'membresias_alumno.id_membresia_alumno',
            'membresias_alumno.fkalumno',
            'membresias_alumno.fkmem',
            'membresias_alumno.fecha_inicio',
            'membresias_alumno.fecha_fin',
            'membresias_alumno.precio_vendido',
            'membresias_alumno.modalidad',
            'membresias_alumno.estado',
        ];
    }
}
