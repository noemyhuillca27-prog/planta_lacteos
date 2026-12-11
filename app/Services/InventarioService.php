<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use Illuminate\Database\Eloquent\Model;

class InventarioService
{
    /** Litros de leche disponibles = entradas - salidas. */
    public function stockLeche(): float
    {
        $entradas = MovimientoInventario::where('item', 'leche')->where('tipo', 'entrada')->sum('cantidad');
        $salidas  = MovimientoInventario::where('item', 'leche')->where('tipo', 'salida')->sum('cantidad');

        return round($entradas - $salidas, 2);
    }

    public function registrar(
        string $item,
        string $tipo,
        string $concepto,
        float $cantidad,
        int $userId,
        ?int $productoId = null,
        ?Model $referencia = null,
    ): MovimientoInventario {
        return MovimientoInventario::create([
            'item'            => $item,
            'producto_id'     => $productoId,
            'tipo'            => $tipo,
            'concepto'        => $concepto,
            'cantidad'        => $cantidad,
            'referencia_type' => $referencia?->getMorphClass(),
            'referencia_id'   => $referencia?->getKey(),
            'user_id'         => $userId,
            'fecha'           => now(),
        ]);
    }

    /** Borra los movimientos generados por un documento (al corregirlo o eliminarlo). */
    public function quitarPorReferencia(Model $referencia): void
    {
        MovimientoInventario::where('referencia_type', $referencia->getMorphClass())
            ->where('referencia_id', $referencia->getKey())->delete();
    }
}
