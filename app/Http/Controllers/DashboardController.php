<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\Caja;
use App\Models\Comision;
use App\Models\Gasto;
use App\Models\MembresiaAlumno;
use App\Models\User;
use App\Models\Venta;
use App\Services\FollowUpService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected FollowUpService $followUpService;

    protected NotificationService $notificationService;

    public function __construct(
        FollowUpService $followUpService,
        NotificationService $notificationService
    ) {
        $this->followUpService = $followUpService;
        $this->notificationService = $notificationService;
    }

    public function index()
    {
        $user = auth()->user();

        if ($user->hasRole('Administrador')) {
            return $this->admin();
        }

        if ($user->hasRole('Local')) {
            return $this->local();
        }

        if ($user->hasRole('Redes')) {
            return $this->redes();
        }

        if ($user->hasRole('Asistencia')) {
            return $this->asistencia();
        }

        // Respaldo para usuarios legacy con columna `rol` pero sin rol Spatie asignado.
        switch ((int) $user->rol) {
            case User::ROL_ADMIN:
                return $this->admin();
            case User::ROL_EMPLEDO_LOCAL:
                return $this->local();
            case User::ROL_REDES:
                return $this->redes();
            case User::ROL_ASISTENCIA:
                return $this->asistencia();
        }

        abort(403, 'No tienes permiso para acceder al dashboard.');
    }

    protected function admin()
    {
        $ahora = now();
        $hoy = $ahora->format('Y-m-d');
        $inicioHoy = $ahora->copy()->startOfDay();
        $finHoy = $ahora->copy()->endOfDay();
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();
        $mesAnterior = $ahora->copy()->subMonthNoOverflow();
        $inicioMesAnterior = $mesAnterior->copy()->startOfMonth();
        $finMesAnterior = $mesAnterior->copy()->endOfMonth();

        $ventas = Venta::where('estado_venta', 'completado')
            ->whereBetween('created_at', [$inicioMesAnterior, $finMes])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN venta_total ELSE 0 END), 0) as hoy', [$inicioHoy, $finHoy])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN venta_total ELSE 0 END), 0) as mes', [$inicioMes, $finMes])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN venta_total ELSE 0 END), 0) as anterior', [$inicioMesAnterior, $finMesAnterior])
            ->first();
        $ventasHoy = (float) $ventas->hoy;
        $ingresosMes = (float) $ventas->mes;
        $ingresosMesAnterior = (float) $ventas->anterior;

        $alumnosActivos = Alumno::where('alum_estado', true)->count();

        $membresias = MembresiaAlumno::query()
            ->selectRaw("SUM(CASE WHEN estado = 'activa' AND fecha_fin >= ? THEN 1 ELSE 0 END) as activas", [$hoy])
            ->selectRaw("SUM(CASE WHEN estado = 'activa' AND fecha_fin BETWEEN ? AND ? THEN 1 ELSE 0 END) as por_vencer", [$hoy, $ahora->copy()->addDays(5)->toDateString()])
            ->selectRaw("SUM(CASE WHEN estado = 'vencida' OR (estado = 'activa' AND fecha_fin < ?) THEN 1 ELSE 0 END) as vencidas", [$hoy])->first();
        $membresiasActivas = (int) $membresias->activas;
        $membresiasPorVencer = (int) $membresias->por_vencer;
        $membresiasVencidas = (int) $membresias->vencidas;
        $cierresPendientes = Caja::where('estado', 'pendiente_cierre')->count();

        $variacionIngresos = $ingresosMesAnterior > 0
            ? round(($ingresosMes - $ingresosMesAnterior) / $ingresosMesAnterior * 100, 1)
            : null;

        $nuevosAlumnosMes = Alumno::whereBetween('created_at', [$inicioMes, $finMes])->count();

        $graficoFinanzas = $this->serieIngresosVsGastos();
        $graficoMembresias = [
            'etiquetas' => ['Activas', 'Por vencer', 'Vencidas'],
            'datos' => [(int) $membresiasActivas, (int) $membresiasPorVencer, (int) $membresiasVencidas],
        ];
        $graficoVentasSede = $this->serieVentasPorSede($inicioMes, $finMes);

        return $this->renderizarVista('dashboard.admin', compact(
            'ventasHoy',
            'alumnosActivos',
            'nuevosAlumnosMes',
            'ingresosMes',
            'variacionIngresos',
            'membresiasPorVencer',
            'membresiasVencidas',
            'cierresPendientes',
            'graficoFinanzas',
            'graficoMembresias',
            'graficoVentasSede'
        ));
    }

    /**
     * Ingresos (ventas completadas) vs gastos aprobados de los últimos 6 meses.
     * Una sola consulta agrupada por mes para cada serie.
     */
    protected function serieIngresosVsGastos(): array
    {
        $etiquetas = [];
        $claves = [];
        $inicio = now()->startOfMonth()->subMonths(5);
        $fin = now()->endOfMonth();

        for ($i = 0; $i < 6; $i++) {
            $fecha = $inicio->copy()->addMonths($i);
            $etiquetas[] = ucfirst($fecha->locale('es')->shortMonthName);
            $claves[] = $fecha->format('Y-m');
        }

        $expresionVentas = $this->expresionMes('ventas.created_at');
        $expresionGastos = $this->expresionMes('gas_fecha');

        $ingresosPorMes = Venta::query()
            ->whereBetween('created_at', [$inicio, $fin])
            ->where('estado_venta', 'completado')
            ->selectRaw($expresionVentas.' as periodo, COALESCE(SUM(venta_total), 0) as total')
            ->groupByRaw($expresionVentas)
            ->pluck('total', 'periodo');

        $gastosPorMes = Gasto::query()
            ->whereBetween('gas_fecha', [$inicio->format('Y-m-d'), $fin->format('Y-m-d')])
            ->where('estado', 'aprobado')
            ->selectRaw($expresionGastos.' as periodo, COALESCE(SUM(gas_monto), 0) as total')
            ->groupByRaw($expresionGastos)
            ->pluck('total', 'periodo');

        $ingresos = [];
        $gastos = [];
        foreach ($claves as $clave) {
            $ingresos[] = (float) ($ingresosPorMes[$clave] ?? 0);
            $gastos[] = (float) ($gastosPorMes[$clave] ?? 0);
        }

        return compact('etiquetas', 'ingresos', 'gastos');
    }

    /**
     * Ventas completadas del mes agrupadas por sede.
     */
    protected function serieVentasPorSede($inicioMes, $finMes): array
    {
        $filas = Venta::query()
            ->leftJoin('sedes', 'sedes.id_sede', '=', 'ventas.fksede')
            ->whereBetween('ventas.created_at', [$inicioMes, $finMes])
            ->where('ventas.estado_venta', 'completado')
            ->selectRaw("COALESCE(sedes.sede_nombre, 'Sin sede') as sede_nombre, SUM(ventas.venta_total) as total")
            ->groupByRaw("COALESCE(sedes.sede_nombre, 'Sin sede')")
            ->get();

        return [
            'etiquetas' => $filas->map(fn ($f) => $f->sede_nombre)->all(),
            'datos' => $filas->map(fn ($f) => (float) $f->total)->all(),
        ];
    }

    protected function local()
    {
        $user = auth()->user();
        $sedeId = $user->fksede;
        $ahora = now();
        $hoy = $ahora->format('Y-m-d');
        $inicioHoy = $ahora->copy()->startOfDay();
        $finHoy = $ahora->copy()->endOfDay();
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();

        $ventasHoy = Venta::where('fksede', $sedeId)
            ->where('fkusers', $user->id)
            ->whereBetween('created_at', [$inicioHoy, $finHoy])
            ->where('estado_venta', 'completado')
            ->sum('venta_total');

        $ventasMes = Venta::where('fksede', $sedeId)
            ->where('fkusers', $user->id)
            ->whereBetween('created_at', [$inicioMes, $finMes])
            ->where('estado_venta', 'completado')
            ->sum('venta_total');

        $alumnosSede = Alumno::where('fksede', $sedeId)
            ->where('alum_estado', true)
            ->count();

        $membresiasPorVencer = MembresiaAlumno::whereHas('alumno', function ($query) use ($sedeId) {
            $query->where('fksede', $sedeId);
        })
            ->where('estado', 'activa')
            ->whereBetween('fecha_fin', [$hoy, $ahora->copy()->addDays(5)->format('Y-m-d')])
            ->count();

        $pagosPendientes = Venta::where('fksede', $sedeId)
            ->where('fkusers', $user->id)
            ->whereIn('estado_pago', ['parcial', 'pendiente'])
            ->count();

        $cajaAbierta = Caja::where('fksede', $sedeId)
            ->where('fkuser', $user->id)
            ->where('estado', 'abierta')
            ->exists();

        $totalNoLeidas = $this->notificationService->contarNoLeidas($user->id);

        return $this->renderizarVista('dashboard.local', compact(
            'ventasHoy',
            'ventasMes',
            'alumnosSede',
            'membresiasPorVencer',
            'pagosPendientes',
            'cajaAbierta',
            'totalNoLeidas'
        ));
    }

    protected function redes()
    {
        $user = auth()->user();
        $sedeId = $user->fksede;
        $ahora = now();
        $hoy = $ahora->format('Y-m-d');
        $inicioHoy = $ahora->copy()->startOfDay();
        $finHoy = $ahora->copy()->endOfDay();
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();

        $alumnosGestionados = Alumno::where('fksede', $sedeId)
            ->where('fkuser', $user->id)
            ->where('alum_estado', true)
            ->count();

        $nuevosAlumnosMes = Alumno::where('fksede', $sedeId)
            ->where('fkuser', $user->id)
            ->whereBetween('created_at', [$inicioMes, $finMes])
            ->count();

        $membresiasPorVencer = MembresiaAlumno::whereHas('alumno', function ($query) use ($sedeId, $user) {
            $query->where('fksede', $sedeId)
                ->where('fkuser', $user->id);
        })
            ->where('estado', 'activa')
            ->whereBetween('fecha_fin', [$hoy, $ahora->copy()->addDays(5)->format('Y-m-d')])
            ->count();

        $membresiasVencidas = MembresiaAlumno::whereHas('alumno', function ($query) use ($sedeId, $user) {
            $query->where('fksede', $sedeId)
                ->where('fkuser', $user->id);
        })
            ->where(function ($query) use ($hoy) {
                $query->where('estado', 'vencida')
                    ->orWhere(function ($q) use ($hoy) {
                        $q->where('estado', 'activa')->where('fecha_fin', '<', $hoy);
                    });
            })
            ->count();

        $seguimientosPendientes = $membresiasPorVencer + $membresiasVencidas;

        $ventasHoy = Venta::where('fkusers', $user->id)
            ->whereBetween('created_at', [$inicioHoy, $finHoy])
            ->where('estado_venta', 'completado')
            ->sum('venta_total');

        $ventasMes = Venta::where('fkusers', $user->id)
            ->whereBetween('created_at', [$inicioMes, $finMes])
            ->where('estado_venta', 'completado')
            ->sum('venta_total');

        $comisionMes = Comision::where('fkuser', $user->id)
            ->where('estado', '!=', Comision::ESTADO_ANULADA)
            ->whereBetween('created_at', [$inicioMes, $finMes])
            ->sum('comision_final');

        $cajaAbierta = Caja::where('fkuser', $user->id)
            ->where('estado', 'abierta')
            ->exists();

        $totalNoLeidas = $this->notificationService->contarNoLeidas($user->id);

        $graficoMisVentas = $this->serieMisVentasSemanales($user->id, $inicioMes, $finMes);
        $graficoSeguimiento = [
            'etiquetas' => ['Por vencer', 'Vencidas'],
            'datos' => [(int) $membresiasPorVencer, (int) $membresiasVencidas],
        ];

        return $this->renderizarVista('dashboard.redes', compact(
            'alumnosGestionados',
            'nuevosAlumnosMes',
            'membresiasPorVencer',
            'membresiasVencidas',
            'seguimientosPendientes',
            'ventasHoy',
            'ventasMes',
            'comisionMes',
            'cajaAbierta',
            'totalNoLeidas',
            'graficoMisVentas',
            'graficoSeguimiento'
        ));
    }

    /**
     * Ventas propias completadas del mes agrupadas por semana (1-7, 8-14, 15-21, 22-fin).
     */
    protected function serieMisVentasSemanales(int $userId, $inicioMes, $finMes): array
    {
        $dia = $this->expresionDia('created_at');

        $fila = Venta::where('fkusers', $userId)
            ->whereBetween('created_at', [$inicioMes, $finMes])
            ->where('estado_venta', 'completado')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN {$dia} BETWEEN 1 AND 7 THEN venta_total ELSE 0 END), 0) as s1,
                 COALESCE(SUM(CASE WHEN {$dia} BETWEEN 8 AND 14 THEN venta_total ELSE 0 END), 0) as s2,
                 COALESCE(SUM(CASE WHEN {$dia} BETWEEN 15 AND 21 THEN venta_total ELSE 0 END), 0) as s3,
                 COALESCE(SUM(CASE WHEN {$dia} >= 22 THEN venta_total ELSE 0 END), 0) as s4"
            )
            ->first();

        return [
            'etiquetas' => ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'],
            'datos' => [
                (float) ($fila->s1 ?? 0),
                (float) ($fila->s2 ?? 0),
                (float) ($fila->s3 ?? 0),
                (float) ($fila->s4 ?? 0),
            ],
        ];
    }

    protected function asistencia()
    {
        $inicioHoy = now()->startOfDay();
        $finHoy = now()->endOfDay();
        $asistenciasHoy = Asistencia::whereBetween('visi_fecha', [$inicioHoy, $finHoy])->count();

        return $this->renderizarVista('dashboard.asistencia', compact('asistenciasHoy'));
    }

    /**
     * Expresión SQL portable (MySQL/MariaDB y SQLite) para agrupar por mes.
     */
    private function expresionMes(string $columna): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$columna})"
            : "DATE_FORMAT({$columna}, '%Y-%m')";
    }

    /**
     * Expresión SQL portable para obtener el día del mes.
     */
    private function expresionDia(string $columna): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%d', {$columna}) AS INTEGER)"
            : "DAY({$columna})";
    }

    public function reportes()
    {
        return $this->renderizarVista('reporte.index');
    }

    public function reportesVentas()
    {
        return $this->renderizarVista('ventas.index');
    }

    public function formulario()
    {
        return $this->renderizarVista('reporte.formulario');
    }

    public function graficos()
    {
        return $this->renderizarVista('graficos.index');
    }
}
