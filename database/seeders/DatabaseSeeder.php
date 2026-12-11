<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Role;
use App\Models\User;
use App\Services\ProduccionService;
use App\Services\RecepcionService;
use App\Services\VentaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        $roles = [];
        foreach ([
            'admin'      => 'Administrador: acceso total, reportes y anulaciones',
            'recepcion'  => 'Encargado de acopio: proveedores y recepción de leche',
            'produccion' => 'Encargado de producción: productos y lotes',
            'ventas'     => 'Vendedor: clientes y ventas',
        ] as $nombre => $desc) {
            $roles[$nombre] = Role::create(['nombre' => $nombre, 'descripcion' => $desc]);
        }

        // Usuarios de demostración (contraseña: "password" — solo para entorno de pruebas)
        $usuarios = [];
        foreach ([
            ['Administrador',   'admin@lacteos.test',      'admin'],
            ['Encargado Acopio', 'recepcion@lacteos.test',  'recepcion'],
            ['Jefe Producción',  'produccion@lacteos.test', 'produccion'],
            ['Vendedor',         'ventas@lacteos.test',     'ventas'],
        ] as [$n, $e, $r]) {
            $usuarios[$r] = User::create(['name' => $n, 'email' => $e, 'password' => Hash::make('12345'), 'role_id' => $roles[$r]->id]);
        }

        // 20 proveedores de leche (nombres de ejemplo: reemplázalos por tus ganaderos reales,
        // o edítalos desde el menú Proveedores). Precio pactado de ejemplo: S/ 1.30 por litro.
        $nombres = [
            'Juan Quispe Mamani', 'María Condori Huanca', 'Pedro Apaza Flores', 'Rosa Choque Ticona', 'Luis Mamani Colque',
            'Ana Ccori Vilca', 'Carlos Huamán Paredes', 'Julia Yucra Sucso', 'Miguel Cutipa Llanos', 'Elena Pari Zea',
            'Jorge Calla Nina', 'Sofía Humpiri Cáceres', 'Víctor Ramos Anccori', 'Lucía Turpo Mendoza', 'Raúl Vilca Quenta',
            'Carmen Salas Rivera', 'Hugo Ccama Ponce', 'Isabel Larico Tapia', 'Mario Cahuana Ortiz', 'Paola Valdivia Cruz',
        ];
        $zonas = ['Yura', 'Characato', 'Cayma', 'Socabaya', 'Chiguata', 'Uchumayo', 'Tiabaya', 'La Joya'];
        foreach ($nombres as $i => $nombre) {
            Proveedor::create([
                'nombre'    => $nombre,
                'documento' => (string) (40100200 + $i * 137),
                'telefono'  => '9' . (54000000 + $i * 7919),
                'zona'      => $zonas[$i % count($zonas)],
                'direccion' => 'Sector ' . ($i + 1) . ', ' . $zonas[$i % count($zonas)],
                'precio_litro' => 1.30,
                'activo'    => true,
            ]);
        }

        // Catálogo: la planta elabora únicamente dos tipos de queso
        // (rendimiento = litros de leche necesarios por kg de queso)
        $prod = [];
        foreach ([
            ['Queso pasteurizado', 'queso pasteurizado', 'kg', 11.0, 22.00, 2],
            ['Queso paria',       'queso paria',       'kg', 10.0, 18.00, 2],
        ] as [$n, $t, $u, $l, $pv, $m]) {
            $prod[] = Producto::create(['nombre' => $n, 'tipo' => $t, 'unidad' => $u, 'litros_por_unidad' => $l, 'precio_venta' => $pv, 'stock_minimo' => $m, 'activo' => true]);
        }

        // 8 clientes
        foreach ([
            ['Bodega Don Pepe', '10456789012', 'minorista'], ['Supermercado El Ahorro', '20123456781', 'mayorista'],
            ['Restaurante La Campiña', '20234567892', 'mayorista'], ['Panadería San José', '10567890123', 'minorista'],
            ['Hotel Colonial', '20345678903', 'mayorista'], ['Minimarket Ana', '10678901234', 'minorista'],
            ['Pizzería Il Forno', '20456789014', 'mayorista'], ['Carlos Medina', '29876543', 'minorista'],
        ] as [$n, $d, $t]) {
            Cliente::create(['nombre' => $n, 'documento' => $d, 'tipo' => $t, 'telefono' => '9' . random_int(10000000, 99999999), 'direccion' => 'Arequipa']);
        }

        // Movimientos de ejemplo generados con la misma lógica de negocio del sistema.
        // Para arrancar con el sistema vacío (sin recepciones, producción ni ventas) pon SEED_DEMO=false en .env
        if (! filter_var(env('SEED_DEMO', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        mt_srand(42);
        $rec = app(RecepcionService::class);
        $pro = app(ProduccionService::class);
        $ven = app(VentaService::class);

        for ($d = 14; $d >= 1; $d--) {
            // Prototipo: pocos litros por entrega (10, 15, 20, 25 o 30 L; nunca más de 30)
            foreach (array_rand(range(1, 20), 8) as $k) {
                $malo = mt_rand(1, 12) === 1;
                $rec->registrar([
                    'proveedor_id' => $k + 1,
                    'fecha'        => now()->subDays($d)->setTime(6, mt_rand(0, 59)),
                    'litros'       => [10, 15, 20, 25, 30][mt_rand(0, 4)],
                    'grasa'        => round(3.0 + mt_rand(0, 12) / 10, 2),
                    'acidez'       => $malo ? 20.0 : round(15 + mt_rand(0, 25) / 10, 1),
                    'temperatura'  => round(5 + mt_rand(0, 40) / 10, 1),
                    'precio_litro' => 1.30,
                ], $usuarios['recepcion']->id);
            }
            // Producción diaria de ambos quesos
            foreach ($prod as $p) {
                // Con tan pocos litros, cada lote es de 1 a 6 kg (usa como máximo la mitad de la leche disponible)
                $max = (int) floor(app(\App\Services\InventarioService::class)->stockLeche() / $p->litros_por_unidad / 2);
                if ($max >= 1) {
                    $pro->registrar($p->id, (float) mt_rand(1, min($max, 6)), now()->subDays($d)->toDateString(), null, $usuarios['produccion']->id);
                }
            }
        }

        for ($i = 0; $i < 12; $i++) {
            $p = Producto::where('stock_actual', '>', 3)->inRandomOrder()->first();
            if ($p) {
                $ven->registrar(mt_rand(1, 8), [['producto_id' => $p->id, 'cantidad' => (float) mt_rand(1, 3)]], $usuarios['ventas']->id);
            }
        }
    }
}
