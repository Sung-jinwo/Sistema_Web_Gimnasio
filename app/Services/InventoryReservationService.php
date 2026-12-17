<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ProductoSede;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryReservationService
{
    public function liberarReservaVencida(Venta $venta): bool
    {
        return DB::transaction(function () use ($venta) {
            $venta = Venta::lockForUpdate()->findOrFail($venta->id_venta);
            if ($venta->tipo_venta !== 'producto' || $venta->estado_venta === 'anulado' || $venta->saldo <= 0 || $venta->stock_liberado_at) {
                return false;
            }

            foreach ($venta->detalles()->orderBy('fkproducto')->get() as $detalle) {
                ProductoSede::ajustarStock($detalle->fkproducto, $venta->fksede, $detalle->cantidad);
            }

            $venta->update([
                'stock_liberado_at' => now(),
                'estado_venta' => 'reserva_vencida',
                'estado_pago' => 'vencido',
            ]);

            return true;
        });
    }

    public function reapartarParaCobroFinal(Venta $venta): void
    {
        if (! $venta->stock_liberado_at || $venta->tipo_venta !== 'producto') {
            return;
        }

        $detalles = $venta->detalles()->orderBy('fkproducto')->get();
        $productos = Producto::whereIn('id_productos', $detalles->pluck('fkproducto'))
            ->orderBy('id_productos')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_productos');
        $pivots = ProductoSede::deSede($venta->fksede)
            ->whereIn('fkproducto', $detalles->pluck('fkproducto'))
            ->lockForUpdate()
            ->get()
            ->keyBy('fkproducto');

        foreach ($detalles as $detalle) {
            $producto = $productos->get($detalle->fkproducto);
            $pivot = $pivots->get($detalle->fkproducto);
            if (! $producto || ! $producto->prod_estado || ! $pivot || ! $pivot->estado || $pivot->stock < $detalle->cantidad) {
                throw ValidationException::withMessages([
                    'monto' => 'No hay stock suficiente para completar esta reserva.',
                ]);
            }
        }

        foreach ($detalles as $detalle) {
            $pivots->get($detalle->fkproducto)->decrement('stock', $detalle->cantidad);
        }

        $venta->update(['stock_liberado_at' => null, 'estado_venta' => 'reservado']);
    }

    public function devolverStockAlAnular(Venta $venta): void
    {
        if (! in_array($venta->tipo_venta, ['producto', 'rapida'], true) || $venta->stock_liberado_at) {
            return;
        }

        foreach ($venta->detalles()->orderBy('fkproducto')->get() as $detalle) {
            ProductoSede::ajustarStock($detalle->fkproducto, $venta->fksede, $detalle->cantidad);
        }
    }
}
