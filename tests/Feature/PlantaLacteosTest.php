<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Role;
use App\Models\User;
use App\Services\InventarioService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantaLacteosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $role = Role::firstOrCreate(['nombre' => $rol], ['descripcion' => $rol]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function recepcion(array $extra = []): array
    {
        $prov = Proveedor::create(['nombre' => 'Prov', 'documento' => (string) random_int(10000000, 99999999)]);

        return $extra + ['proveedor_id' => $prov->id, 'litros' => 200, 'grasa' => 3.5, 'acidez' => 16, 'temperatura' => 6, 'precio_litro' => 1.4];
    }

    // CP-01
    public function test_login_correcto_e_incorrecto(): void
    {
        $u = User::factory()->create(['password' => bcrypt('secreto123')]);

        $this->post('/login', ['email' => $u->email, 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $u->email, 'password' => 'secreto123'])->assertRedirect('/dashboard');
    }

    // CP-02
    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    // CP-03
    public function test_roles_restringen_el_acceso(): void
    {
        $this->actingAs($this->usuario('ventas'))->get('/recepciones')->assertForbidden();
        $this->actingAs($this->usuario('recepcion'))->get('/ventas')->assertForbidden();
    }

    // CP-04
    public function test_recepcion_valida_ingresa_leche_al_inventario(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', $this->recepcion())->assertRedirect('/recepciones');

        $this->assertDatabaseHas('recepciones_leche', ['estado' => 'aceptada', 'total' => 280.00]);
        $this->assertEquals(200.0, app(InventarioService::class)->stockLeche());
    }

    // CP-05
    public function test_recepcion_con_mala_calidad_se_rechaza_y_no_ingresa(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', $this->recepcion(['acidez' => 22]));

        $this->assertDatabaseHas('recepciones_leche', ['estado' => 'rechazada']);
        $this->assertEquals(0.0, app(InventarioService::class)->stockLeche());
    }

    // CP-06
    public function test_recepcion_valida_campos_obligatorios(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', [])
            ->assertSessionHasErrors(['proveedor_id', 'litros', 'grasa', 'acidez', 'precio_litro']);
    }

    // CP-07
    public function test_produccion_descuenta_leche_y_suma_producto(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', $this->recepcion());
        $queso = Producto::create(['nombre' => 'Queso', 'tipo' => 'queso', 'unidad' => 'kg', 'litros_por_unidad' => 10, 'precio_venta' => 25, 'stock_minimo' => 1]);

        $this->actingAs($this->usuario('produccion'))->post('/producciones', [
            'producto_id' => $queso->id, 'cantidad_producida' => 5, 'fecha' => now()->toDateString(),
        ])->assertRedirect('/producciones');

        $this->assertEquals(150.0, app(InventarioService::class)->stockLeche());
        $this->assertEquals(5, $queso->fresh()->stock_actual);
        $this->assertDatabaseHas('producciones', ['litros_usados' => 50.00]);
    }

    // CP-08
    public function test_produccion_rechazada_si_no_hay_leche_suficiente(): void
    {
        $queso = Producto::create(['nombre' => 'Queso', 'tipo' => 'queso', 'unidad' => 'kg', 'litros_por_unidad' => 10, 'precio_venta' => 25, 'stock_minimo' => 1]);

        $this->actingAs($this->usuario('produccion'))->post('/producciones', [
            'producto_id' => $queso->id, 'cantidad_producida' => 5, 'fecha' => now()->toDateString(),
        ])->assertSessionHasErrors('cantidad_producida');

        $this->assertDatabaseCount('producciones', 0);
    }

    private function productoConStock(float $stock): Producto
    {
        return Producto::create(['nombre' => 'Queso paria', 'tipo' => 'queso paria', 'unidad' => 'kg', 'litros_por_unidad' => 1, 'precio_venta' => 8, 'stock_actual' => $stock, 'stock_minimo' => 1]);
    }

    // CP-09
    public function test_venta_valida_descuenta_stock_y_calcula_total(): void
    {
        $p = $this->productoConStock(10);
        $c = Cliente::create(['nombre' => 'Cli', 'documento' => '123', 'tipo' => 'minorista']);

        $this->actingAs($this->usuario('ventas'))->post('/ventas', [
            'cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 4]],
        ])->assertRedirect();

        $this->assertEquals(6, $p->fresh()->stock_actual);
        $this->assertDatabaseHas('ventas', ['total' => 32.00, 'estado' => 'completada']);
        $this->assertDatabaseHas('movimientos_inventario', ['concepto' => 'venta', 'tipo' => 'salida']);
    }

    // CP-10
    public function test_venta_rechazada_por_stock_insuficiente_no_deja_registros(): void
    {
        $p = $this->productoConStock(3);
        $c = Cliente::create(['nombre' => 'Cli', 'documento' => '123', 'tipo' => 'minorista']);

        $this->actingAs($this->usuario('ventas'))->post('/ventas', [
            'cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 5]],
        ])->assertSessionHasErrors('items.0.cantidad');

        $this->assertEquals(3, $p->fresh()->stock_actual);
        $this->assertDatabaseCount('ventas', 0);   // la transacción se revierte
    }

    // CP-11
    public function test_anular_venta_restituye_stock_y_solo_admin(): void
    {
        $p = $this->productoConStock(10);
        $c = Cliente::create(['nombre' => 'Cli', 'documento' => '123', 'tipo' => 'minorista']);
        $this->actingAs($this->usuario('ventas'))->post('/ventas', ['cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 4]]]);
        $venta = \App\Models\Venta::first();

        $this->actingAs($this->usuario('ventas'))->post("/ventas/{$venta->id}/anular")->assertForbidden();
        $this->actingAs($this->usuario('admin'))->post("/ventas/{$venta->id}/anular")->assertSessionHas('ok');

        $this->assertEquals(10, $p->fresh()->stock_actual);
        $this->assertEquals('anulada', $venta->fresh()->estado);
    }

    // CP-12
    public function test_crud_proveedor_y_restriccion_de_eliminacion(): void
    {
        $admin = $this->usuario('admin');
        $this->actingAs($admin)->post('/proveedores', ['nombre' => 'Nuevo', 'documento' => '77777777', 'activo' => 1])->assertRedirect('/proveedores');
        $prov = Proveedor::where('documento', '77777777')->first();

        $this->actingAs($admin)->post('/proveedores', ['nombre' => 'Dup', 'documento' => '77777777'])->assertSessionHasErrors('documento');
        $this->actingAs($admin)->put("/proveedores/{$prov->id}", ['nombre' => 'Editado', 'documento' => '77777777'])->assertRedirect();
        $this->assertEquals('Editado', $prov->fresh()->nombre);

        $this->actingAs($admin)->post('/recepciones', $this->recepcion(['proveedor_id' => $prov->id]));
        $this->actingAs($admin)->delete("/proveedores/{$prov->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('proveedores', ['id' => $prov->id]);
    }

    // CP-14
    public function test_catalogo_de_quesos_es_fijo_solo_se_edita(): void
    {
        $admin = $this->usuario('admin');
        $queso = Producto::create(['nombre' => 'Queso pasteurizado', 'tipo' => 'queso pasteurizado', 'unidad' => 'kg', 'litros_por_unidad' => 9, 'precio_venta' => 22, 'stock_minimo' => 5]);

        $this->actingAs($admin)->get('/productos/create')->assertStatus(405);
        $this->actingAs($admin)->get("/productos/{$queso->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/productos/{$queso->id}", ['litros_por_unidad' => 8.5, 'precio_venta' => 24, 'stock_minimo' => 8, 'activo' => 1])->assertRedirect('/productos');
        $this->assertEquals(24, $queso->fresh()->precio_venta);
        $this->assertEquals('Queso pasteurizado', $queso->fresh()->nombre);
    }

    // CP-17
    public function test_pantallas_principales_cargan_para_cada_rol(): void
    {
        $mapa = ['admin' => ['/dashboard', '/proveedores', '/recepciones/nueva', '/productos', '/producciones/nueva', '/clientes', '/ventas/nueva'],
                 'recepcion' => ['/dashboard', '/proveedores', '/recepciones'], 'produccion' => ['/dashboard', '/productos', '/producciones'], 'ventas' => ['/dashboard', '/clientes', '/ventas/nueva']];
        foreach ($mapa as $rol => $rutas) {
            $u = $this->usuario($rol);
            foreach ($rutas as $ruta) {
                $this->actingAs($u)->get($ruta)->assertOk();
            }
        }
    }

    // CP-19
    public function test_editar_recepcion_recalcula_inventario_y_estado(): void
    {
        $u = $this->usuario('recepcion');
        $d = $this->recepcion();
        $this->actingAs($u)->post('/recepciones', $d);
        $r = \App\Models\RecepcionLeche::first();

        $this->actingAs($u)->put("/recepciones/{$r->id}", ['litros' => 300] + $d)->assertRedirect('/recepciones');
        $this->assertEquals(300.0, app(InventarioService::class)->stockLeche());
        $this->assertEquals(420.00, $r->fresh()->total);

        $this->actingAs($u)->put("/recepciones/{$r->id}", ['acidez' => 25] + $d);   // ahora no cumple calidad
        $this->assertEquals('rechazada', $r->fresh()->estado);
        $this->assertEquals(0.0, app(InventarioService::class)->stockLeche());
    }

    // CP-20
    public function test_no_se_elimina_recepcion_si_su_leche_ya_fue_usada(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', $this->recepcion());
        $queso = Producto::create(['nombre' => 'Queso pasteurizado', 'tipo' => 'queso pasteurizado', 'unidad' => 'kg', 'litros_por_unidad' => 10, 'precio_venta' => 25, 'stock_minimo' => 1]);
        $this->actingAs($this->usuario('produccion'))->post('/producciones', ['producto_id' => $queso->id, 'cantidad_producida' => 15, 'fecha' => now()->toDateString()]);
        $r = \App\Models\RecepcionLeche::first();

        $this->actingAs($this->usuario('admin'))->delete("/recepciones/{$r->id}")->assertSessionHasErrors('recepcion');
        $this->assertDatabaseHas('recepciones_leche', ['id' => $r->id]);
        $this->assertEquals(50.0, app(InventarioService::class)->stockLeche());
    }

    // CP-21
    public function test_editar_y_eliminar_produccion_recalcula_inventario(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', $this->recepcion());
        $queso = Producto::create(['nombre' => 'Queso pasteurizado', 'tipo' => 'queso pasteurizado', 'unidad' => 'kg', 'litros_por_unidad' => 10, 'precio_venta' => 25, 'stock_minimo' => 1]);
        $u = $this->usuario('produccion');
        $this->actingAs($u)->post('/producciones', ['producto_id' => $queso->id, 'cantidad_producida' => 5, 'fecha' => now()->toDateString()]);
        $p = \App\Models\Produccion::first();

        $this->actingAs($u)->put("/producciones/{$p->id}", ['cantidad_producida' => 8, 'fecha' => now()->toDateString()])->assertRedirect('/producciones');
        $this->assertEquals(8, $queso->fresh()->stock_actual);
        $this->assertEquals(120.0, app(InventarioService::class)->stockLeche());

        $this->actingAs($u)->put("/producciones/{$p->id}", ['cantidad_producida' => 500, 'fecha' => now()->toDateString()])->assertSessionHasErrors('cantidad_producida');
        $this->assertEquals(8, $queso->fresh()->stock_actual);   // sin cambios tras el rechazo

        $this->actingAs($u)->delete("/producciones/{$p->id}");
        $this->assertEquals(0, $queso->fresh()->stock_actual);
        $this->assertEquals(200.0, app(InventarioService::class)->stockLeche());
        $this->assertDatabaseCount('producciones', 0);
    }

    // CP-22
    public function test_no_se_modifica_lote_si_su_queso_ya_se_vendio(): void
    {
        $this->actingAs($this->usuario('recepcion'))->post('/recepciones', $this->recepcion());
        $queso = Producto::create(['nombre' => 'Queso paria', 'tipo' => 'queso paria', 'unidad' => 'kg', 'litros_por_unidad' => 10, 'precio_venta' => 28, 'stock_minimo' => 1]);
        $this->actingAs($this->usuario('produccion'))->post('/producciones', ['producto_id' => $queso->id, 'cantidad_producida' => 5, 'fecha' => now()->toDateString()]);
        $c = Cliente::create(['nombre' => 'Cli', 'documento' => '1', 'tipo' => 'minorista']);
        $this->actingAs($this->usuario('ventas'))->post('/ventas', ['cliente_id' => $c->id, 'items' => [['producto_id' => $queso->id, 'cantidad' => 4]]]);
        $p = \App\Models\Produccion::first();

        $this->actingAs($this->usuario('admin'))->delete("/producciones/{$p->id}")->assertSessionHasErrors('cantidad_producida');
        $this->assertDatabaseCount('producciones', 1);
        $this->assertEquals(1, $queso->fresh()->stock_actual);
    }

    // CP-23
    public function test_listado_muestra_los_20_proveedores_y_busqueda_agrupada(): void
    {
        $admin = $this->usuario('admin');
        foreach (range(1, 20) as $i) {
            Proveedor::create(['nombre' => "Ganadero $i", 'documento' => (string) (40000000 + $i), 'activo' => $i !== 20]);
        }

        $r = $this->actingAs($admin)->get('/proveedores')->assertOk();
        $r->assertSee('Ganadero 1')->assertSee('Ganadero 20')->assertSee('20 registrados')->assertSee('19 activos');

        $this->actingAs($admin)->get('/proveedores?q=40000007')->assertSee('Ganadero 7')->assertDontSee('Ganadero 8');
    }

    // CP-24
    public function test_proveedor_guarda_precio_pactado_y_valida_documento(): void
    {
        $admin = $this->usuario('admin');
        $this->actingAs($admin)->post('/proveedores', ['nombre' => 'Juan', 'documento' => '12345678', 'precio_litro' => '1.30', 'activo' => 1])->assertRedirect('/proveedores');
        $juan = Proveedor::where('documento', '12345678')->first();
        $this->assertEquals('1.30', $juan->precio_litro);

        $this->actingAs($admin)->post('/proveedores', ['nombre' => 'X', 'documento' => '123'])->assertSessionHasErrors('documento');
        $this->actingAs($admin)->post('/proveedores', ['nombre' => 'X', 'documento' => '87654321', 'precio_litro' => 0])->assertSessionHasErrors('precio_litro');

        // el formulario de recepción trae el precio pactado para sugerirlo
        $this->actingAs($admin)->get('/recepciones/nueva')->assertSee('data-precio="1.30"', false);
    }

    // CP-25
    public function test_recepcion_acepta_fecha_de_entrega_y_no_permite_futuro(): void
    {
        $admin = $this->usuario('admin');
        $dia = Carbon::now()->subMonthNoOverflow()->startOfMonth()->addDays(4);

        $this->actingAs($admin)->post('/recepciones', $this->recepcion(['fecha' => $dia->toDateString()]))->assertSessionHasNoErrors();
        $this->assertTrue(\App\Models\RecepcionLeche::first()->fecha->isSameDay($dia));

        $this->actingAs($admin)->post('/recepciones', $this->recepcion(['fecha' => now()->addDay()->toDateString()]))->assertSessionHasErrors('fecha');
    }

    // CP-26
    public function test_recepcion_por_dia_mide_grasa_y_acidez_cada_dia_y_calcula_el_pago(): void
    {
        $admin = $this->usuario('admin');
        $juan = Proveedor::create(['nombre' => 'Juan Quispe', 'documento' => '40000001', 'precio_litro' => 1.30, 'activo' => true]);
        $maria = Proveedor::create(['nombre' => 'María Condori', 'documento' => '40000002', 'activo' => true]);
        $lunes = Carbon::now()->subMonthNoOverflow()->startOfMonth()->addWeek()->startOfWeek();
        $martes = $lunes->copy()->addDay();
        $dia = fn (Carbon $d, array $filas) => ['dia' => $d->toDateString(), 'filas' => $filas];

        // Lunes: Juan 150 L con buena calidad; María 80 L con acidez alta (rechazada)
        $this->actingAs($admin)->post('/recepciones/dia', $dia($lunes, [
            $juan->id  => ['litros' => 150, 'precio' => 1.30, 'grasa' => 3.5, 'acidez' => 16],
            $maria->id => ['litros' => 80, 'precio' => 1.30, 'grasa' => 3.5, 'acidez' => 22],
        ]))->assertRedirect();
        // Martes: la leche de Juan se mide otra vez y ese día sale con grasa baja: se rechaza
        $this->actingAs($admin)->post('/recepciones/dia', $dia($martes, [$juan->id => ['litros' => 100, 'precio' => 1.30, 'grasa' => 2.5, 'acidez' => 16]]));

        $this->assertDatabaseHas('recepciones_leche', ['proveedor_id' => $juan->id, 'litros' => 150, 'total' => 195.00, 'estado' => 'aceptada']);
        $this->assertDatabaseHas('recepciones_leche', ['proveedor_id' => $juan->id, 'litros' => 100, 'total' => 0, 'estado' => 'rechazada']);
        $this->assertDatabaseHas('recepciones_leche', ['proveedor_id' => $maria->id, 'estado' => 'rechazada']);
        $this->assertNull(\App\Models\RecepcionLeche::first()->temperatura);
        $this->assertEquals(150.0, app(InventarioService::class)->stockLeche());

        // Pantalla del lunes: valores medidos ese día y su estado
        $r = $this->actingAs($admin)->get('/recepciones?dia=' . $lunes->toDateString())->assertOk()->assertSee('Aprobado')->assertSee('Rechazado');
        $filas = collect($r->viewData('filas'))->keyBy(fn ($f) => $f['proveedor']->nombre);
        $this->assertEquals(150.0, $filas['Juan Quispe']['dia_litros']);
        $this->assertEquals(16.0, (float) $filas['Juan Quispe']['dia_acidez']);
        $this->assertEquals('aprobada', $filas['Juan Quispe']['dia_estado']);
        $this->assertEquals(195.0, $filas['Juan Quispe']['dia_pago']);
        $this->assertEquals('rechazada', $filas['María Condori']['dia_estado']);

        // Pantalla del martes y resumen de la semana / del mes
        $r = $this->actingAs($admin)->get('/recepciones?dia=' . $martes->toDateString() . '&mes=' . $lunes->format('Y-m'))->assertOk();
        $filas = collect($r->viewData('filas'))->keyBy(fn ($f) => $f['proveedor']->nombre);
        $this->assertEquals('rechazada', $filas['Juan Quispe']['dia_estado']);
        $this->assertEquals(2.5, (float) $filas['Juan Quispe']['dia_grasa']);
        $this->assertEquals([150.0, 100.0], array_slice($filas['Juan Quispe']['litros_dia'], 0, 2));
        $this->assertEquals('rechazada', $filas['Juan Quispe']['estado_dia'][1]);
        $this->assertEquals(195.0, $filas['Juan Quispe']['pago_mes']);
        $this->assertEquals(195.0, $filas['Juan Quispe']['pago_semana']);
        $r->assertViewHas('totalMes', 195.0)->assertDontSee('Pago mensual por proveedor');
    }

    // CP-26b
    public function test_guardar_el_dia_crea_edita_y_elimina_y_exige_grasa_y_acidez(): void
    {
        $admin = $this->usuario('admin');
        $juan = Proveedor::create(['nombre' => 'Juan Quispe', 'documento' => '40000001', 'activo' => true]);
        $lunes = Carbon::now()->subMonthNoOverflow()->startOfMonth()->addWeek()->startOfWeek();
        $dia = fn (array $f) => ['dia' => $lunes->toDateString(), 'filas' => [$juan->id => $f]];

        // sin grasa ni acidez no se registra
        $this->actingAs($admin)->post('/recepciones/dia', $dia(['litros' => 50, 'precio' => 1.30]))->assertSessionHas('error');
        $this->assertDatabaseCount('recepciones_leche', 0);

        $this->actingAs($admin)->post('/recepciones/dia', $dia(['litros' => 120, 'precio' => 1.30, 'grasa' => 3.6, 'acidez' => 16]));
        $this->assertDatabaseHas('recepciones_leche', ['litros' => 120, 'total' => 156.00, 'estado' => 'aceptada']);
        $this->assertEquals(120.0, app(InventarioService::class)->stockLeche());

        // editar: otra cantidad; luego acidez fuera de rango -> pasa a rechazada y sale del inventario
        $this->actingAs($admin)->post('/recepciones/dia', $dia(['litros' => 130, 'precio' => 1.30, 'grasa' => 3.6, 'acidez' => 16]));
        $this->assertDatabaseHas('recepciones_leche', ['litros' => 130, 'total' => 169.00]);
        $this->actingAs($admin)->post('/recepciones/dia', $dia(['litros' => 130, 'precio' => 1.30, 'grasa' => 3.6, 'acidez' => 25]));
        $this->assertDatabaseHas('recepciones_leche', ['litros' => 130, 'total' => 0, 'estado' => 'rechazada']);
        $this->assertEquals(0.0, app(InventarioService::class)->stockLeche());

        // vaciar los litros elimina el registro del día
        $this->actingAs($admin)->post('/recepciones/dia', $dia(['litros' => '', 'precio' => 1.30, 'grasa' => '', 'acidez' => '']));
        $this->assertDatabaseCount('recepciones_leche', 0);

        // no se registra leche de días futuros
        $this->actingAs($admin)->post('/recepciones/dia', ['dia' => now()->addDay()->toDateString(), 'filas' => [$juan->id => ['litros' => 10, 'grasa' => 3.5, 'acidez' => 16]]])->assertSessionHasErrors('dia');
        $this->assertDatabaseCount('recepciones_leche', 0);
    }

    // CP-26c
    public function test_la_temperatura_es_opcional_y_solo_rechaza_si_se_mide_alta(): void
    {
        $u = $this->usuario('recepcion');
        $sin = $this->recepcion();
        unset($sin['temperatura']);
        $this->actingAs($u)->post('/recepciones', $sin)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('recepciones_leche', ['estado' => 'aceptada', 'temperatura' => null]);

        $this->actingAs($u)->post('/recepciones', $this->recepcion(['temperatura' => 14]));
        $this->assertDatabaseHas('recepciones_leche', ['estado' => 'rechazada', 'temperatura' => 14]);
    }

    // CP-26d
    public function test_si_un_dia_tiene_varias_entregas_la_planilla_no_las_pisa(): void
    {
        $admin = $this->usuario('admin');
        $juan = Proveedor::create(['nombre' => 'Juan Quispe', 'documento' => '40000001', 'activo' => true]);
        $dia = Carbon::now()->subDays(3)->toDateString();
        $this->actingAs($admin)->post('/recepciones', $this->recepcion(['proveedor_id' => $juan->id, 'fecha' => $dia, 'litros' => 50]));
        $this->actingAs($admin)->post('/recepciones', $this->recepcion(['proveedor_id' => $juan->id, 'fecha' => $dia, 'litros' => 60]));

        $this->actingAs($admin)->get('/recepciones?dia=' . $dia)->assertOk()->assertSee('2 entregas');
        $this->actingAs($admin)->post('/recepciones/dia', ['dia' => $dia, 'filas' => [$juan->id => ['litros' => 1, 'grasa' => 3.5, 'acidez' => 16, 'precio' => 1.30]]]);
        $this->assertEquals([50.0, 60.0], \App\Models\RecepcionLeche::orderBy('id')->pluck('litros')->map(fn ($v) => (float) $v)->all());
    }

    // CP-26e
    public function test_el_inicio_de_sesion_ya_no_muestra_los_textos_de_funciones(): void
    {
        $r = $this->get('/login')->assertOk()->assertSee('Perlas');
        foreach (['Acopio con control de calidad', 'Producción por lotes', 'Inventario en tiempo real', 'Kardex de leche y productos'] as $texto) {
            $r->assertDontSee($texto);
        }
    }

    // CP-28: editar una venta recalcula stock, total y movimientos
    public function test_editar_venta_recalcula_stock_total_y_cliente(): void
    {
        $p = $this->productoConStock(10);
        $c1 = Cliente::create(['nombre' => 'Cli 1', 'documento' => '111', 'tipo' => 'minorista']);
        $c2 = Cliente::create(['nombre' => 'Cli 2', 'documento' => '222', 'tipo' => 'minorista']);
        $u = $this->usuario('ventas');
        $this->actingAs($u)->post('/ventas', ['cliente_id' => $c1->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 4]]]);
        $venta = \App\Models\Venta::first();

        $this->actingAs($u)->get("/ventas/{$venta->id}/editar")->assertOk();
        // el precio del producto sube, pero la venta conserva el precio original (8)
        $p->update(['precio_venta' => 10]);
        $this->actingAs($u)->put("/ventas/{$venta->id}", [
            'cliente_id' => $c2->id, 'fecha' => now()->subHour()->format('Y-m-d H:i:s'),
            'items' => [['producto_id' => $p->id, 'cantidad' => 7]],
        ])->assertRedirect("/ventas/{$venta->id}");

        $this->assertEquals(3, $p->fresh()->stock_actual);
        $this->assertEquals($c2->id, $venta->fresh()->cliente_id);
        $this->assertEquals(56.00, (float) $venta->fresh()->total);
        $this->assertDatabaseCount('detalle_ventas', 1);
        $this->assertEquals(1, \App\Models\MovimientoInventario::where('concepto', 'venta')->count());
    }

    // CP-29: editar con más cantidad que el stock no deja cambios a medias
    public function test_editar_venta_sin_stock_suficiente_revierte_todo(): void
    {
        $p = $this->productoConStock(10);
        $c = Cliente::create(['nombre' => 'Cli', 'documento' => '123', 'tipo' => 'minorista']);
        $u = $this->usuario('ventas');
        $this->actingAs($u)->post('/ventas', ['cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 4]]]);
        $venta = \App\Models\Venta::first();

        $this->actingAs($u)->put("/ventas/{$venta->id}", [
            'cliente_id' => $c->id, 'fecha' => now()->subHour()->format('Y-m-d H:i:s'),
            'items' => [['producto_id' => $p->id, 'cantidad' => 99]],
        ])->assertSessionHasErrors('items.0.cantidad');

        $this->assertEquals(6, $p->fresh()->stock_actual);
        $this->assertEquals(32.00, (float) $venta->fresh()->total);
        $this->assertDatabaseCount('detalle_ventas', 1);
    }

    // CP-30: una venta anulada no se edita y un rol sin acceso tampoco
    public function test_venta_anulada_no_se_edita_y_roles_sin_acceso(): void
    {
        $p = $this->productoConStock(10);
        $c = Cliente::create(['nombre' => 'Cli', 'documento' => '123', 'tipo' => 'minorista']);
        $this->actingAs($this->usuario('ventas'))->post('/ventas', ['cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 2]]]);
        $venta = \App\Models\Venta::first();

        $this->actingAs($this->usuario('recepcion'))->get("/ventas/{$venta->id}/editar")->assertForbidden();
        $this->actingAs($this->usuario('admin'))->post("/ventas/{$venta->id}/anular");
        $this->actingAs($this->usuario('admin'))->get("/ventas/{$venta->id}/editar")->assertRedirect("/ventas/{$venta->id}");
    }

    // CP-31: nombre y unidad del queso también se pueden corregir
    public function test_se_puede_renombrar_un_queso(): void
    {
        $queso = Producto::create(['nombre' => 'Queso pasteurizado', 'tipo' => 'queso pasteurizado', 'unidad' => 'kg', 'litros_por_unidad' => 9, 'precio_venta' => 22, 'stock_minimo' => 5]);

        $this->actingAs($this->usuario('admin'))->put("/productos/{$queso->id}", [
            'nombre' => 'Queso pasteurizado andino', 'unidad' => 'kg', 'litros_por_unidad' => 9, 'precio_venta' => 22, 'stock_minimo' => 5, 'activo' => 1,
        ])->assertRedirect('/productos');
        $this->assertEquals('Queso pasteurizado andino', $queso->fresh()->nombre);
    }

    // CP-33
    public function test_el_sistema_muestra_el_nombre_de_la_asociacion(): void
    {
        $nombre = 'Agrolac Perlas';
        $this->get('/login')->assertOk()->assertSee($nombre, false);

        $admin = $this->usuario('admin');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee($nombre, false)->assertDontSee('Planta de Lácteos');
        $this->actingAs($admin)->get('/proveedores')->assertSee('<title>Proveedores · Perlas</title>', false);
    }
}
