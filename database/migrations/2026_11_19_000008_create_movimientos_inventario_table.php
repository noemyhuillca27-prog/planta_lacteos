<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->string('item', 15);                       // leche | producto
            $table->foreignId('producto_id')->nullable()->constrained('productos')->restrictOnDelete();
            $table->string('tipo', 10);                       // entrada | salida
            $table->string('concepto', 30);                   // recepcion, produccion, venta, anulacion
            $table->decimal('cantidad', 12, 2);               // litros (leche) o unidades (producto)
            $table->nullableMorphs('referencia');             // documento origen
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha');
            $table->timestamps();

            $table->index(['item', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
