<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';
    protected $fillable = [
        'nombre', 'tipo', 'unidad', 'litros_por_unidad', 'precio_venta',
        'stock_actual', 'stock_minimo', 'activo',
    ];
    protected $casts = ['activo' => 'boolean'];

    public function producciones()
    {
        return $this->hasMany(Produccion::class);
    }

    public function stockBajo(): bool
    {
        return $this->stock_actual <= $this->stock_minimo;
    }
}
