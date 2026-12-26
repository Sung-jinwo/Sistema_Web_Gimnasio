<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\MetodoPago;
use App\Models\SolicitudCancelacion;
use App\Models\Venta;
use App\Services\CancellationService;
use App\Services\CashClosingService;
use Illuminate\Http\Request;

class CancellationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Venta::class);
        $ventas = Venta::with('alumno')->orderByDesc('id_venta');
        if (auth()->user()->hasRole('Redes')) {
            $ventas->where('fkusers', auth()->id());
        } elseif (auth()->user()->hasRole('Local')) {
            $ventas->where('fksede', auth()->user()->fksede);
        }
        $ids = (clone $ventas)->select('id_venta');
        $solicitudes = SolicitudCancelacion::with(['venta.alumno', 'devolucion.gasto'])->whereIn('fkventa', $ids)->latest()->paginate(15)->withQueryString();
        $ventas = $ventas->where('estado_venta', '!=', 'anulado')->withSum('abonos as cobrado', 'monto')->withSum('abonos as recargo_cobrado', 'recargo')->get();
        $cajas = auth()->user()->hasRole('Administrador') ? Caja::with('usuario')->where('estado', 'abierta')->whereDate('fecha_operativa', CashClosingService::fechaOperativaActual())->get() : collect();

        return $this->renderizarVista('cancelaciones.index', ['ventas' => $ventas, 'solicitudes' => $solicitudes, 'cajas' => $cajas, 'metodos' => MetodoPago::all()]);
    }

    public function store(Request $request, CancellationService $service)
    {
        $data = $request->validate(['fkventa' => 'required|integer|exists:ventas,id_venta', 'motivo' => 'required|string|max:500', 'monto_solicitado' => 'required|numeric|min:0|decimal:0,2']);
        $venta = Venta::findOrFail($data['fkventa']);
        $this->authorize('view', $venta);
        $service->solicitar($venta, $data);

        return redirect()->route('cancelaciones.index')->with('success', 'Solicitud enviada al administrador. Todavía no se ha cancelado ni devuelto dinero.');
    }

    public function review(Request $request, SolicitudCancelacion $solicitud, CancellationService $service)
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);
        $data = $request->validate(['decision' => 'required|in:aprobar,rechazar', 'monto_aprobado' => 'required_if:decision,aprobar|nullable|numeric|min:0|decimal:0,2', 'observacion_revision' => 'required|string|max:500']);
        $service->revisar($solicitud, $data);

        return redirect()->route('cancelaciones.index')->with('success', 'Solicitud revisada. Una devolución aprobada debe registrarse cuando se entregue el dinero.');
    }

    public function refund(Request $request, SolicitudCancelacion $solicitud, CancellationService $service)
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);
        $data = $request->validate(['fkcaja' => 'required|integer|exists:cajas,id_caja', 'fkmetodo' => 'required|integer|exists:metodos_pago,id_metod', 'destinatario' => 'required|string|max:150', 'documento' => 'required|string|max:20', 'referencia' => 'required|string|max:150', 'confirmar_entrega' => 'accepted']);
        $service->devolver($solicitud, $data);

        return redirect()->route('cancelaciones.index')->with('success', 'Devolución registrada como egreso en caja. Los cobros originales se conservan.');
    }
}
