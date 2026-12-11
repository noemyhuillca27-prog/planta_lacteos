<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recepciones_leche', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha');
            $table->decimal('litros', 10, 2);
            $table->decimal('grasa', 4, 2);            // % materia grasa
            $table->decimal('acidez', 4, 1);           // grados Dornic
            $table->decimal('temperatura', 4, 1);      // °C
            $table->decimal('precio_litro', 8, 2);
            $table->decimal('total', 12, 2);
            $table->string('estado', 15);              // aceptada | rechazada
            $table->string('motivo_rechazo')->nullable();
            $table->timestamps();

            $table->index(['fecha', 'proveedor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recepciones_leche');
    }
};
