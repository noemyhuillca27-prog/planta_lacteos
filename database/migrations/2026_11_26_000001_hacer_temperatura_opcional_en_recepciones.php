<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La planilla diaria mide grasa y acidez; la temperatura pasa a ser un dato opcional.
        Schema::table('recepciones_leche', function (Blueprint $table) {
            $table->decimal('temperatura', 4, 1)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('recepciones_leche', function (Blueprint $table) {
            $table->decimal('temperatura', 4, 1)->nullable(false)->default(0)->change();
        });
    }
};
