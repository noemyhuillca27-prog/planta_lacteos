<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VentaService
{
    public function __construct(private InventarioService $inventario) {}

    /** @param array<int, array{producto_id:int, cantidad:float}> $items */
    public function registrar(int $clienteId, array $items, int $userId): Venta
    {
        return DB::transaction(function () use ($clienteId, $items, $userId) {
            $venta = Venta::create([
                'cliente_id' => $clienteId,
                'user_id'    => $userId,
                'fecha'      => now(),
                'total'      => 0,
                'estado'     => 'completada',
            ]);

            $total = 0;
            foreach ($items as $i => $item) {
                $producto = Producto::lockForUpdate()->findOrFail($item['producto_id']);

                // RB-04: no vender más unidades que el stock disponible
                if ($item['cantidad'] > $producto->stock_actual) {
                    throw ValidationException::withMessages([
                        "items.$i.cantidad" => "Stock insuficiente de {$producto->nombre}: disponible {$producto->stock_actual}.",
                    ]);
                }

                $subtotal = round($item['cantidad'] * $producto->precio_venta, 2);
                $venta->detalles()->create([
                    'producto_id'     => $producto->id,
                    'cantidad'        => $item['cantidad'],
                    'precio_unitario' => $producto->precio_venta,
                    'subtotal'        => $subtotal,
                ]);

                $producto->decrement('stock_actual', $item['cantidad']);
                $this->inventario->registrar('producto', 'salida', 'venta', $item['cantidad'], $userId, $producto->id, $venta);
                $total += $subtotal;
            }

            $venta->update(['total' => $total]);

            return $venta;
        });
    }

    /**
     * Corrige una venta completada: cliente, fecha y productos.
     * Devuelve el stock de la versión anterior, quita sus movimientos y vuelve a aplicar la nueva.
     * Los productos que ya estaban en la venta conservan su precio original; los nuevos usan el precio vigente.
     *
     * @param array<int, array{producto_id:int, cantidad:float}> $items
     */
    public function actualizar(Venta $venta, int $clienteId, string $fecha, array $items, int $userId): Venta
    {
        if ($venta->estado !== 'completada') {
            throw ValidationException::withMessages(['venta' => 'Solo se puede editar una venta completada.']);
        }

        return DB::transaction(function () use ($venta, $clienteId, $fecha, $items, $userId) {
            $venta->load('detalles');
            $preciosOriginales = $venta->detalles->pluck('precio_unitario', 'producto_id');

            // 1) Deshacer el efecto anterior sobre el inventario
            foreach ($venta->detalles as $d) {
                Producto::whereKey($d->producto_id)->increment('stock_actual', $d->cantidad);
            }
            $this->inventario->quitarPorReferencia($venta);
            $venta->detalles()->delete();

            // 2) Aplicar la nueva versión (si falta stock, la transacción completa se revierte)
            $total = 0;
            foreach ($items as $i => $item) {
                $producto = Producto::lockForUpdate()->findOrFail($item['producto_id']);

                if ($item['cantidad'] > $producto->stock_actual) {
                    throw ValidationException::withMessages([
                        "items.$i.cantidad" => "Stock insuficiente de {$producto->nombre}: disponible {$producto->stock_actual}.",
                    ]);
                }

                $precio   = $preciosOriginales[$producto->id] ?? $producto->precio_venta;
                $subtotal = round($item['cantidad'] * $precio, 2);
                $venta->detalles()->create([
                    'producto_id'     => $producto->id,
                    'cantidad'        => $item['cantidad'],
                    'precio_unitario' => $precio,
                    'subtotal'        => $subtotal,
                ]);

                $producto->decrement('stock_actual', $item['cantidad']);
                $this->inventario->registrar('producto', 'salida', 'venta', (float) $item['cantidad'], $userId, $producto->id, $venta);
                $total += $subtotal;
            }

            $venta->update(['cliente_id' => $clienteId, 'fecha' => $fecha, 'total' => $total]);

            return $venta;
        });
    }

    /** RB-05: anular una venta devuelve las unidades al inventario. */
    public function anular(Venta $venta, int $userId): void
    {
        if ($venta->estado === 'anulada') {
            throw ValidationException::withMessages(['venta' => 'La venta ya está anulada.']);
        }

        DB::transaction(function () use ($venta, $userId) {
            foreach ($venta->detalles as $d) {
                Producto::whereKey($d->producto_id)->increment('stock_actual', $d->cantidad);
                $this->inventario->registrar('producto', 'entrada', 'anulacion', (float) $d->cantidad, $userId, $d->producto_id, $venta);
            }
            $venta->update(['estado' => 'anulada']);
        });
    }
}
