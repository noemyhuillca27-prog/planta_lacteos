<?php

namespace App\Services;

use App\Models\RecepcionLeche;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecepcionService
{
    // RB-01: parámetros de calidad para aceptar la leche
    public const ACIDEZ_MIN = 14.0;   // °Dornic
    public const ACIDEZ_MAX = 18.0;
    public const TEMP_MAX   = 10.0;   // °C
    public const GRASA_MIN  = 2.8;    // %

    public function __construct(private InventarioService $inventario) {}

    /** La temperatura es opcional: solo se evalúa si se midió. */
    public function evaluarCalidad(float $grasa, float $acidez, ?float $temperatura = null): ?string
    {
        $motivos = [];
        if ($acidez < self::ACIDEZ_MIN || $acidez > self::ACIDEZ_MAX) {
            $motivos[] = "acidez fuera de rango ({$acidez} °D)";
        }
        if ($temperatura !== null && $temperatura > self::TEMP_MAX) {
            $motivos[] = "temperatura alta ({$temperatura} °C)";
        }
        if ($grasa < self::GRASA_MIN) {
            $motivos[] = "grasa baja ({$grasa} %)";
        }

        return $motivos ? ucfirst(implode('; ', $motivos)) : null;
    }

    public function registrar(array $datos, int $userId): RecepcionLeche
    {
        return DB::transaction(function () use ($datos, $userId) {
            $motivo = $this->evaluarCalidad($datos['grasa'], $datos['acidez'], $datos['temperatura'] ?? null);
            $aceptada = $motivo === null;

            $recepcion = RecepcionLeche::create($datos + [
                'user_id'        => $userId,
                'fecha'          => $datos['fecha'] ?? now(),
                'total'          => $aceptada ? round($datos['litros'] * $datos['precio_litro'], 2) : 0,
                'estado'         => $aceptada ? 'aceptada' : 'rechazada',
                'motivo_rechazo' => $motivo,
            ]);

            // RB-02: solo la leche aceptada entra al inventario
            if ($aceptada) {
                $this->inventario->registrar('leche', 'entrada', 'recepcion', $datos['litros'], $userId, null, $recepcion);
            }

            return $recepcion;
        });
    }

    /** RB-07: una recepción solo se puede corregir/eliminar si su leche no fue consumida en producción. */
    public function actualizar(RecepcionLeche $r, array $datos, int $userId): RecepcionLeche
    {
        return DB::transaction(function () use ($r, $datos, $userId) {
            $this->inventario->quitarPorReferencia($r);

            $motivo = $this->evaluarCalidad($datos['grasa'], $datos['acidez'], $datos['temperatura'] ?? $r->temperatura);
            $aceptada = $motivo === null;

            $r->update($datos + [
                'total'          => $aceptada ? round($datos['litros'] * $datos['precio_litro'], 2) : 0,
                'estado'         => $aceptada ? 'aceptada' : 'rechazada',
                'motivo_rechazo' => $motivo,
            ]);

            if ($aceptada) {
                $this->inventario->registrar('leche', 'entrada', 'recepcion', $datos['litros'], $userId, null, $r);
            }
            $this->verificarStock('litros');

            return $r;
        });
    }

    public function eliminar(RecepcionLeche $r): void
    {
        DB::transaction(function () use ($r) {
            $this->inventario->quitarPorReferencia($r);
            $this->verificarStock('recepcion');
            $r->delete();
        });
    }

    private function verificarStock(string $campo): void
    {
        if ($this->inventario->stockLeche() < 0) {
            throw ValidationException::withMessages([
                $campo => 'No se puede modificar: la leche de esta recepción ya fue usada en producción (el inventario quedaría negativo).',
            ]);
        }
    }
}
