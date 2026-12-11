<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    protected $fillable = [
        'item', 'producto_id', 'tipo', 'concepto', 'cantidad',
        'referencia_type', 'referencia_id', 'user_id', 'fecha',
    ];
    protected $casts = ['fecha' => 'datetime'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function referencia()
    {
        return $this->morphTo();
    }
}
