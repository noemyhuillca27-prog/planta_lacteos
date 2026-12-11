<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use App\Models\RecepcionLeche;
use App\Services\RecepcionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RecepcionController extends Controller
{
    /**
     * Recepción de leche por DÍA: cada mañana se anota, por proveedor, los litros, el precio, la grasa y la
     * acidez medidas ese día, y el sistema indica si la leche es aprobada o rechazada.
     * Las pestañas de arriba muestran los litros de cada día de la semana (lunes a domingo).
     */
    public function index(Request $request)
    {
        $request->validate(['dia' => ['nullable', 'date'], 'semana' => ['nullable', 'date'], 'mes' => ['nullable', 'date_format:Y-m'], 'proveedor_id' => ['nullable', 'integer']]);

        $hoy = now()->startOfDay();
        $ref = Carbon::parse($request->dia ?: $request->semana ?: $hoy)->startOfDay();
        $lunes = $ref->copy()->startOfWeek(Carbon::MONDAY);
        $domingo = $lunes->copy()->addDays(6)->endOfDay();

        // Día mostrado: el elegido; si no hay, hoy (si está en la semana) o el lunes.
        $porDefecto = $hoy->between($lunes, $domingo) ? $hoy->copy() : $lunes->copy();
        $dia = $request->dia ? $ref->copy() : $porDefecto;

        // Mes de pago: el elegido o el mes del día mostrado.
        $inicioMes = $request->mes ? Carbon::createFromFormat('Y-m-d', $request->mes . '-01')->startOfDay() : $dia->copy()->startOfMonth();
        $finMes = $inicioMes->copy()->endOfMonth();

        $desde = $lunes->lt($inicioMes) ? $lunes : $inicioMes;
        $hasta = $domingo->gt($finMes) ? $domingo : $finMes;
        $recepciones = RecepcionLeche::whereBetween('fecha', [$desde, $hasta])
            ->when($request->proveedor_id, fn ($q, $id) => $q->where('proveedor_id', $id))
            ->orderBy('fecha')->orderBy('id')->get()->groupBy('proveedor_id');

        $proveedores = Proveedor::where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $recepciones->keys()->all() ?: [0]))
            ->when($request->proveedor_id, fn ($q, $id) => $q->where('id', $id))
            ->orderBy('nombre')->get();

        $filas = [];
        foreach ($proveedores as $p) {
            $todas = $recepciones->get($p->id, collect());
            $semana = $todas->filter(fn ($r) => $r->fecha->between($lunes, $domingo));
            $delDia = $semana->filter(fn ($r) => $r->fecha->isSameDay($dia))->values();
            $unica = $delDia->count() === 1 ? $delDia->first() : null;

            // Resumen de la semana: litros por día y si hubo leche rechazada ese día.
            $litrosDia = array_fill(0, 7, 0.0);
            $estadoDia = array_fill(0, 7, null);
            $detalleDia = array_fill(0, 7, '');
            foreach ($semana as $r) {
                $i = (int) $lunes->diffInDays($r->fecha->copy()->startOfDay(), true);
                $litrosDia[$i] += (float) $r->litros;
                $estadoDia[$i] = ($estadoDia[$i] === 'rechazada' || $r->estado === 'rechazada') ? 'rechazada' : 'aceptada';
                $detalleDia[$i] .= ($detalleDia[$i] ? ' · ' : '') . "{$r->litros} L, grasa {$r->grasa} %, acidez {$r->acidez} °D: " . ($r->estado === 'aceptada' ? 'aprobada' : 'rechazada');
            }

            $aceptadasMes = $todas->where('estado', 'aceptada')->filter(fn ($r) => $r->fecha->between($inicioMes, $finMes));
            $filas[] = [
                'proveedor'  => $p,
                // entrada del día
                'dia_litros' => $delDia->isEmpty() ? null : round((float) $delDia->sum('litros'), 2),
                'dia_precio' => $unica?->precio_litro ?? $delDia->last()?->precio_litro ?? $p->precio_litro ?? config('planta.precio_litro'),
                'dia_grasa'  => $unica?->grasa,
                'dia_acidez' => $unica?->acidez,
                'dia_estado' => $delDia->isEmpty() ? null : ($delDia->contains('estado', 'rechazada') ? 'rechazada' : 'aprobada'),
                'dia_motivo' => $unica?->motivo_rechazo,
                'dia_pago'   => round((float) $delDia->sum('total'), 2),
                'dia_varias' => $delDia->count() > 1 ? $delDia : null,
                // resumen de la semana y del mes
                'litros_dia'  => $litrosDia,
                'estado_dia'  => $estadoDia,
                'detalle_dia' => $detalleDia,
                'litros'      => round(array_sum($litrosDia), 2),
                'pago_semana' => round((float) $semana->where('estado', 'aceptada')->sum('total'), 2),
                'pago_mes'    => round((float) $aceptadasMes->sum('total'), 2),
            ];
        }

        $col = fn (string $k) => array_column($filas, $k);

        // Si la base de datos viene de una versión anterior (temperatura obligatoria) se avisa en vez de fallar al guardar.
        try {
            $faltaMigrar = collect(Schema::getColumns('recepciones_leche'))->firstWhere('name', 'temperatura')['nullable'] === false;
        } catch (\Throwable) {
            $faltaMigrar = false;
        }

        return view('recepciones.index', [
            'filas'         => $filas,
            'proveedores'   => Proveedor::orderBy('nombre')->get(),
            'hoy'           => $hoy,
            'dia'           => $dia,
            'lunes'         => $lunes,
            'domingo'       => $domingo,
            'inicioMes'     => $inicioMes,
            'mes'           => $inicioMes->format('Y-m'),
            'bloqueado'     => $dia->gt($hoy),
            'faltaMigrar'   => $faltaMigrar,
            'totalesDia'    => array_map(fn ($i) => array_sum(array_column($col('litros_dia'), $i)), range(0, 6)),
            'rechazosDia'   => array_map(fn ($i) => count(array_filter($col('estado_dia'), fn ($e) => $e[$i] === 'rechazada')), range(0, 6)),
            'totalLitrosDia' => round(array_sum(array_map(fn ($v) => (float) $v, $col('dia_litros'))), 2),
            'totalPagoDia'  => round(array_sum($col('dia_pago')), 2),
            'totalLitros'   => round(array_sum($col('litros')), 2),
            'totalSemana'   => round(array_sum($col('pago_semana')), 2),
            'totalMes'      => round(array_sum($col('pago_mes')), 2),
        ]);
    }

    /** Guarda el día mostrado: por proveedor, litros + precio + grasa + acidez; la calidad y el pago se calculan. */
    public function guardarDia(Request $request, RecepcionService $servicio)
    {
        $request->validate([
            'dia'            => ['required', 'date', 'before_or_equal:today'],
            'filas'          => ['array'],
            'filas.*.litros' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'filas.*.grasa'  => ['nullable', 'numeric', 'between:0,10'],
            'filas.*.acidez' => ['nullable', 'numeric', 'between:0,40'],
            'filas.*.precio' => ['nullable', 'numeric', 'gt:0', 'max:999'],
        ]);

        $dia = Carbon::parse($request->dia)->startOfDay();
        $existentes = RecepcionLeche::whereBetween('fecha', [$dia, $dia->copy()->endOfDay()])->orderBy('id')->get()->groupBy('proveedor_id');
        $proveedores = Proveedor::get()->keyBy('id');
        $vacio = fn ($v) => $v === null || $v === '';

        $errores = [];
        $guardados = 0;
        foreach ($request->input('filas', []) as $provId => $f) {
            $prov = $proveedores->get($provId);
            $delDia = $existentes->get($provId, collect());
            if (! $prov || $delDia->count() > 1) {
                continue;   // varias entregas el mismo día: se corrigen una por una con su botón de editar
            }
            $rec = $delDia->first();
            $litros = $vacio($f['litros'] ?? null) ? 0.0 : (float) $f['litros'];

            try {
                if ($litros <= 0) {
                    if ($rec) {
                        $servicio->eliminar($rec);
                        $guardados++;
                    }
                    continue;
                }
                if ($vacio($f['grasa'] ?? null) || $vacio($f['acidez'] ?? null)) {
                    $errores[] = "{$prov->nombre}: anota la grasa y la acidez de ese día para poder registrar sus litros.";
                    continue;
                }
                $datos = [
                    'proveedor_id' => $prov->id,
                    'fecha'        => $rec ? $rec->fecha : $dia->copy()->setTime(6, 0),
                    'litros'       => $litros,
                    'grasa'        => (float) $f['grasa'],
                    'acidez'       => (float) $f['acidez'],
                    'precio_litro' => ! $vacio($f['precio'] ?? null) ? (float) $f['precio'] : (float) ($rec?->precio_litro ?? $prov->precio_litro ?? config('planta.precio_litro')),
                ];
                $igual = $rec && collect(['litros', 'grasa', 'acidez', 'precio_litro'])->every(fn ($k) => abs($datos[$k] - (float) $rec->$k) < 0.001);
                if ($igual) {
                    continue;
                }
                $rec ? $servicio->actualizar($rec, $datos, $request->user()->id) : $servicio->registrar($datos, $request->user()->id);
                $guardados++;
            } catch (ValidationException $e) {
                $errores[] = "{$prov->nombre}: " . collect($e->errors())->flatten()->first();
            }
        }

        $redir = redirect()->route('recepciones.index', array_filter(['dia' => $dia->toDateString(), 'mes' => $request->mes, 'proveedor_id' => $request->proveedor_id]));
        if ($errores) {
            $redir->with('error', implode(' · ', $errores));
        }

        return $redir->with('ok', $guardados ? "Se guardó la recepción del {$dia->format('d/m/Y')} ({$guardados} cambio(s))." : ($errores ? null : 'No había cambios que guardar.'));
    }

    public function create()
    {
        return view('recepciones.form', ['recepcion' => new RecepcionLeche, 'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get()]);
    }

    public function store(Request $request, RecepcionService $servicio)
    {
        $datos = $this->validar($request);

        $recepcion = $servicio->registrar($datos, $request->user()->id);

        return redirect()->route('recepciones.index')->with(
            $recepcion->estado === 'aceptada' ? 'ok' : 'error',
            $recepcion->estado === 'aceptada'
                ? 'Leche aceptada e ingresada al inventario.'
                : 'Leche RECHAZADA: ' . $recepcion->motivo_rechazo
        );
    }

    public function edit(RecepcionLeche $recepcion)
    {
        return view('recepciones.form', ['recepcion' => $recepcion, 'proveedores' => Proveedor::orderBy('nombre')->get()]);
    }

    public function update(Request $request, RecepcionLeche $recepcion, RecepcionService $servicio)
    {
        $servicio->actualizar($recepcion, $this->validar($request, $recepcion), $request->user()->id);

        return redirect()->route('recepciones.index')->with('ok', 'Recepción actualizada y inventario recalculado.');
    }

    public function destroy(RecepcionLeche $recepcion, RecepcionService $servicio)
    {
        $servicio->eliminar($recepcion);

        return back()->with('ok', 'Recepción eliminada y inventario recalculado.');
    }

    private function validar(Request $request, ?RecepcionLeche $actual = null): array
    {
        $datos = $request->validate([
            'proveedor_id' => ['required', 'exists:proveedores,id'],
            'fecha'        => ['nullable', 'date', 'before_or_equal:today'],
            'litros'       => ['required', 'numeric', 'gt:0', 'max:100000'],
            'grasa'        => ['required', 'numeric', 'between:0,10'],
            'acidez'       => ['required', 'numeric', 'between:0,40'],
            'temperatura'  => ['nullable', 'numeric', 'between:-5,60'],
            'precio_litro' => ['required', 'numeric', 'gt:0'],
        ]);
        $datos['fecha'] = $this->fechaHora($datos['fecha'] ?? null, $actual);

        return $datos;
    }

    /** Día elegido por el usuario; si no cambia el día de una recepción existente se conserva su hora. */
    private function fechaHora(?string $fecha, ?RecepcionLeche $actual): Carbon
    {
        if (! $fecha) {
            return $actual?->fecha ?? now();
        }
        $dia = Carbon::parse($fecha);

        return $actual && $actual->fecha->isSameDay($dia) ? $actual->fecha : $dia->setTimeFrom(now());
    }
}
