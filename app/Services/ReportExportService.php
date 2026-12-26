<?php

namespace App\Services;

use App\Models\Evento;
use App\Models\EventoInscripcion;
use Carbon\Carbon;
use Generator;

/**
 * Define columnas y filas de exportación completas (sin paginar) para cada
 * reporte. Las filas se generan por lotes (lazy) para soportar miles de
 * registros sin cargar todo en memoria.
 */
class ReportExportService
{
    public const PDF_MAX_FILAS = 1000;

    public function __construct(private readonly ReportService $reportes) {}

    public function headings(string $tipo): array
    {
        return match ($tipo) {
            'ventas' => ['ID', 'Fecha', 'Tipo', 'Alumno', 'Producto/Membresia', 'Total', 'Pagado', 'Saldo', 'Metodo', 'Empleado', 'Sede'],
            'caja' => ['Empleado', 'Sede', 'Apertura', 'Cierre', 'Inicial', 'Esperado', 'Entregado', 'Diferencia', 'Estado'],
            'gastos' => ['Fecha', 'Concepto', 'Monto', 'Estado', 'Categoria', 'Sede', 'Registrado por'],
            'comisiones' => ['Beneficiario', 'Tipo', 'Base', 'Penalizacion', 'Final', 'Estado'],
            'productos' => ['Codigo', 'Nombre', 'Precio', 'Stock', 'Minimo', 'Categoria', 'Estado'],
            'membresias' => ['Alumno', 'Membresia', 'Inicio', 'Fin', 'Precio vendido', 'Estado'],
            'vencimientos' => ['Alumno', 'Membresia', 'Vencimiento', 'Estado'],
            'eventos' => ['Evento', 'Fecha', 'Inscritos', 'Pagados', 'Asistieron', 'Recaudado'],
            default => [],
        };
    }

    public function contar(string $tipo, array $f): int
    {
        return match ($tipo) {
            'ventas' => $this->reportes->consultaVentas($f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null, $f['sede'] ?? null, $f['empleado'] ?? null, $f['tipo_venta'] ?? null)->count(),
            'membresias' => $this->reportes->consultaMembresias($f['estado'] ?? null, $f['sede'] ?? null)->count(),
            'productos' => $this->reportes->consultaProductos($f['sede'] ?? null, $f['categoria'] ?? null)->count(),
            'comisiones' => $this->reportes->consultaComisiones($f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null, $f['empleado'] ?? null)->count(),
            'gastos' => $this->reportes->consultaGastos($f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null, $f['sede'] ?? null, $f['categoria'] ?? null, $f['estado'] ?? null)->count(),
            'caja' => $this->reportes->consultaCaja($f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null, $f['sede'] ?? null, $f['empleado'] ?? null)->count(),
            'vencimientos' => $this->reportes->consultaVencimientos($f['mes'] ?? null, $f['anio'] ?? null, $f['sede'] ?? null, $f['estado'] ?? null)->count(),
            'eventos' => $this->reportes->consultaEventos($f['sede'] ?? null, $f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null)->count(),
            default => 0,
        };
    }

    /**
     * @return Generator<int, array<int, mixed>>
     */
    public function filas(string $tipo, array $f): Generator
    {
        return match ($tipo) {
            'ventas' => $this->ventas($f),
            'membresias' => $this->membresias($f),
            'productos' => $this->productos($f),
            'comisiones' => $this->comisiones($f),
            'gastos' => $this->gastos($f),
            'caja' => $this->caja($f),
            'vencimientos' => $this->vencimientos($f),
            'eventos' => $this->eventos($f),
            default => $this->vacio(),
        };
    }

    private function vacio(): Generator
    {
        if (false) {
            yield [];
        }
    }

    private function ventas(array $f): Generator
    {
        $query = $this->reportes->consultaVentasDetalle(
            $f['fecha_inicio'] ?? null,
            $f['fecha_fin'] ?? null,
            $f['sede'] ?? null,
            $f['empleado'] ?? null,
            $f['tipo_venta'] ?? null
        );

        foreach ($query->lazy(500) as $v) {
            $concepto = $v->tipo_venta === 'evento'
                ? ($v->eventoInscripcion?->evento?->event_nombre ?? $v->concepto_descripcion ?? '-')
                : ($v->producto?->prod_nombre ?? $v->membresiaAlumno?->membresia?->mem_nombre ?? $v->membresia?->mem_nombre ?? '-');

            yield [
                $v->id_venta,
                $v->created_at?->format('d/m/Y H:i'),
                $v->tipo_venta,
                $v->cliente_nombre,
                $concepto,
                (float) $v->venta_total,
                (float) $v->monto_pagado,
                (float) $v->saldo,
                $v->metodo?->metod_nombre ?? '-',
                $v->user?->name ?? '-',
                $v->sede?->sede_nombre ?? '-',
            ];
        }
    }

    private function membresias(array $f): Generator
    {
        $query = $this->reportes->consultaMembresias($f['estado'] ?? null, $f['sede'] ?? null)
            ->select([
                'membresias_alumno.id_membresia_alumno',
                'membresias_alumno.fkalumno',
                'membresias_alumno.fkmem',
                'membresias_alumno.fecha_inicio',
                'membresias_alumno.fecha_fin',
                'membresias_alumno.precio_vendido',
                'membresias_alumno.estado',
            ])
            ->with([
                'alumno:id_alumno,alum_nombre,alum_apellido',
                'membresia:id_mem,mem_nombre',
            ])
            ->orderBy('membresias_alumno.fecha_fin')
            ->orderBy('membresias_alumno.id_membresia_alumno');

        foreach ($query->lazy(500) as $m) {
            yield [
                $m->alumno?->nombreCompleto ?? '-',
                $m->membresia?->mem_nombre ?? '-',
                $m->fecha_inicio ? Carbon::parse($m->fecha_inicio)->format('d/m/Y') : '-',
                $m->fecha_fin ? Carbon::parse($m->fecha_fin)->format('d/m/Y') : '-',
                (float) $m->precio_vendido,
                $m->estado,
            ];
        }
    }

    private function productos(array $f): Generator
    {
        $query = $this->reportes->consultaProductos($f['sede'] ?? null, $f['categoria'] ?? null)
            ->select('productos.*')
            ->selectRaw('COALESCE(stock_agregado.stock_total, 0) as stock_mostrar')
            ->with('categoria:id_categoria,cat_nombre')
            ->orderBy('productos.prod_nombre')
            ->orderBy('productos.id_productos');

        foreach ($query->lazy(500) as $p) {
            yield [
                $p->prod_codigo,
                $p->prod_nombre,
                (float) $p->prod_precio,
                (int) $p->stock_mostrar,
                (int) $p->prod_stock_minimo,
                $p->categoria?->cat_nombre ?? '-',
                $p->prod_estado ? 'Activo' : 'Inactivo',
            ];
        }
    }

    private function comisiones(array $f): Generator
    {
        $query = $this->reportes->consultaComisiones($f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null, $f['empleado'] ?? null)
            ->select([
                'comisiones.id_comision',
                'comisiones.fkuser',
                'comisiones.tipo',
                'comisiones.estado',
                'comisiones.comision_base',
                'comisiones.penalizacion',
                'comisiones.comision_final',
            ])
            ->with('usuario:id,name')
            ->orderByDesc('comisiones.created_at')
            ->orderByDesc('comisiones.id_comision');

        foreach ($query->lazy(500) as $c) {
            yield [
                $c->usuario?->name ?? '-',
                $c->tipo ?? '-',
                (float) $c->comision_base,
                (float) $c->penalizacion,
                (float) $c->comision_final,
                $c->estado,
            ];
        }
    }

    private function gastos(array $f): Generator
    {
        $query = $this->reportes->consultaGastos(
            $f['fecha_inicio'] ?? null,
            $f['fecha_fin'] ?? null,
            $f['sede'] ?? null,
            $f['categoria'] ?? null,
            $f['estado'] ?? null
        )->select([
            'gastos.id_gasto',
            'gastos.fksede',
            'gastos.fkuser',
            'gastos.fkcategoria',
            'gastos.gas_fecha',
            'gastos.gas_concepto',
            'gastos.gas_monto',
            'gastos.estado',
        ])->with([
            'categoria:id_categoria,cat_nombre',
            'user:id,name',
            'sede:id_sede,sede_nombre',
        ])->orderByDesc('gastos.gas_fecha')->orderByDesc('gastos.id_gasto');

        foreach ($query->lazy(500) as $g) {
            yield [
                $g->gas_fecha ? Carbon::parse($g->gas_fecha)->format('d/m/Y') : '-',
                $g->gas_concepto,
                (float) $g->gas_monto,
                $g->estado,
                $g->categoria?->cat_nombre ?? '-',
                $g->sede?->sede_nombre ?? '-',
                $g->user?->name ?? '-',
            ];
        }
    }

    private function caja(array $f): Generator
    {
        $query = $this->reportes->consultaCaja(
            $f['fecha_inicio'] ?? null,
            $f['fecha_fin'] ?? null,
            $f['sede'] ?? null,
            $f['empleado'] ?? null
        )->select([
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
        ])->with(['usuario:id,name', 'sede:id_sede,sede_nombre'])
            ->orderByDesc('cajas.fecha_apertura')
            ->orderByDesc('cajas.id_caja');

        foreach ($query->lazy(500) as $c) {
            yield [
                $c->usuario?->name ?? '-',
                $c->sede?->sede_nombre ?? '-',
                $c->fecha_apertura?->format('d/m/Y H:i'),
                $c->fecha_cierre?->format('d/m/Y H:i') ?? '-',
                (float) $c->monto_inicial,
                (float) ($c->total_ingresos_esperado ?? 0),
                (float) ($c->monto_entregado ?? 0),
                (float) ($c->diferencia ?? 0),
                $c->estado,
            ];
        }
    }

    private function vencimientos(array $f): Generator
    {
        $query = $this->reportes->consultaVencimientos($f['mes'] ?? null, $f['anio'] ?? null, $f['sede'] ?? null, $f['estado'] ?? null)
            ->select([
                'membresias_alumno.id_membresia_alumno',
                'membresias_alumno.fkalumno',
                'membresias_alumno.fkmem',
                'membresias_alumno.fecha_inicio',
                'membresias_alumno.fecha_fin',
                'membresias_alumno.estado',
            ])
            ->with(['alumno:id_alumno,alum_nombre,alum_apellido', 'membresia:id_mem,mem_nombre'])
            ->orderBy('membresias_alumno.fecha_fin')
            ->orderBy('membresias_alumno.id_membresia_alumno');

        foreach ($query->lazy(500) as $v) {
            yield [
                $v->alumno?->nombreCompleto ?? '-',
                $v->membresia?->mem_nombre ?? '-',
                $v->fecha_fin ? Carbon::parse($v->fecha_fin)->format('d/m/Y') : '-',
                $v->estado,
            ];
        }
    }

    private function eventos(array $f): Generator
    {
        $recaudadoSub = EventoInscripcion::query()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN evento_inscripciones.fkventa IS NOT NULL THEN COALESCE((SELECT SUM(abonos.monto) FROM abonos WHERE abonos.fkventa = evento_inscripciones.fkventa), 0) WHEN evento_inscripciones.insc_estado_pago = 'completo' THEN evento_inscripciones.insc_monto ELSE 0 END), 0)"
            )
            ->whereColumn('evento_inscripciones.fk_evento', 'eventos.id_evento');

        $query = $this->reportes->consultaEventos($f['sede'] ?? null, $f['fecha_inicio'] ?? null, $f['fecha_fin'] ?? null)
            ->select('eventos.*')
            ->addSelect(['recaudado' => $recaudadoSub])
            ->withCount([
                'inscripciones as pagados_count' => fn ($q) => $q->where('insc_estado_pago', 'completo'),
                'inscripciones as asistieron_count' => fn ($q) => $q->where('insc_asistio', true),
                'inscripciones as inscritos_count',
            ])
            ->orderByDesc('eventos.event_fecha')
            ->orderByDesc('eventos.id_evento');

        foreach ($query->lazy(500) as $e) {
            /** @var Evento $e */
            yield [
                $e->event_nombre ?? '-',
                $e->event_fecha?->format('d/m/Y'),
                (int) ($e->inscritos_count ?? 0),
                (int) ($e->pagados_count ?? 0),
                (int) ($e->asistieron_count ?? 0),
                (float) ($e->recaudado ?? 0),
            ];
        }
    }
}
