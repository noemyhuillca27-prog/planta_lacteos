<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Produccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProduccionService
{
    public function __construct(private InventarioService $inventario) {}

    public function registrar(int $productoId, float $cantidad, string $fecha, ?string $obs, int $userId): Produccion
    {
        return DB::transaction(function () use ($productoId, $cantidad, $fecha, $obs, $userId) {
            $producto = Producto::lockForUpdate()->findOrFail($productoId);
            $litros   = round($cantidad * $producto->litros_por_unidad, 2);
            $disponible = $this->inventario->stockLeche();

            // RB-03: no se puede producir con más leche de la disponible
            if ($litros > $disponible) {
                throw ValidationException::withMessages([
                    'cantidad_producida' => "Se necesitan {$litros} L de leche y solo hay {$disponible} L disponibles.",
                ]);
            }

            $produccion = Produccion::create([
                'producto_id'        => $producto->id,
                'user_id'            => $userId,
                'lote'               => $this->generarLote($fecha),
                'fecha'              => $fecha,
                'litros_usados'      => $litros,
                'cantidad_producida' => $cantidad,
                'observaciones'      => $obs,
            ]);

            $this->inventario->registrar('leche', 'salida', 'produccion', $litros, $userId, null, $produccion);
            $this->inventario->registrar('producto', 'entrada', 'produccion', $cantidad, $userId, $producto->id, $produccion);
            $producto->increment('stock_actual', $cantidad);

            return $produccion;
        });
    }

    private function generarLote(string $fecha): string
    {
        $prefijo = 'L-' . date('Ymd', strtotime($fecha));
        $n = Produccion::where('lote', 'like', $prefijo . '-%')->count() + 1;

        return sprintf('%s-%03d', $prefijo, $n);
    }

    /** RB-08: un lote solo se corrige/elimina si su queso no fue vendido. */
    public function actualizar(Produccion $p, float $cantidad, string $fecha, ?string $obs, int $userId): Produccion
    {
        return DB::transaction(function () use ($p, $cantidad, $fecha, $obs, $userId) {
            $producto = $this->revertir($p);

            $litros = round($cantidad * $producto->litros_por_unidad, 2);
            $disponible = $this->inventario->stockLeche();
            if ($litros > $disponible) {
                throw ValidationException::withMessages([
                    'cantidad_producida' => "Se necesitan {$litros} L de leche y solo hay {$disponible} L disponibles.",
                ]);
            }

            $p->update(['fecha' => $fecha, 'litros_usados' => $litros, 'cantidad_producida' => $cantidad, 'observaciones' => $obs]);
            $this->inventario->registrar('leche', 'salida', 'produccion', $litros, $userId, null, $p);
            $this->inventario->registrar('producto', 'entrada', 'produccion', $cantidad, $userId, $producto->id, $p);
            $producto->increment('stock_actual', $cantidad);

            return $p;
        });
    }

    public function eliminar(Produccion $p): void
    {
        DB::transaction(function () use ($p) {
            $this->revertir($p);
            $p->delete();
        });
    }

    /** Deshace el efecto del lote en el inventario (devuelve la leche y quita el queso). */
    private function revertir(Produccion $p): Producto
    {
        $producto = Producto::lockForUpdate()->findOrFail($p->producto_id);

        if ($producto->stock_actual < $p->cantidad_producida) {
            throw ValidationException::withMessages([
                'cantidad_producida' => 'No se puede modificar: parte del queso de este lote ya fue vendido.',
            ]);
        }

        $producto->decrement('stock_actual', $p->cantidad_producida);
        $this->inventario->quitarPorReferencia($p);

        return $producto;
    }
}
