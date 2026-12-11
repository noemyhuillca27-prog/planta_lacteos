<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            // Precio pactado por litro con este ganadero; se sugiere al registrar cada recepción.
            $table->decimal('precio_litro', 8, 2)->nullable()->after('direccion');
        });
    }

    public function down(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->dropColumn('precio_litro');
        });
    }
};
