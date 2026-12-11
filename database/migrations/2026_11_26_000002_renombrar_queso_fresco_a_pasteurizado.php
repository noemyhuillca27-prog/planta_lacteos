<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** El catálogo pasa de "queso fresco" a "queso pasteurizado". Conserva stock, lotes y ventas. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('productos')->where('tipo', 'queso fresco')->update([
            'tipo'   => 'queso pasteurizado',
            'nombre' => DB::raw("REPLACE(REPLACE(nombre, 'Queso fresco', 'Queso pasteurizado'), 'queso fresco', 'queso pasteurizado')"),
        ]);
    }

    public function down(): void
    {
        DB::table('productos')->where('tipo', 'queso pasteurizado')->update([
            'tipo'   => 'queso fresco',
            'nombre' => DB::raw("REPLACE(nombre, 'Queso pasteurizado', 'Queso fresco')"),
        ]);
    }
};
