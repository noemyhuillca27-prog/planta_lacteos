<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** El módulo de empleados se retiró del sistema: se elimina su tabla si existe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('empleados');
    }

    public function down(): void
    {
        // No se recrea: el módulo ya no forma parte del sistema.
    }
};
