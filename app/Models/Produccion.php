<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produccion extends Model
{
    protected $table = 'producciones';
    protected $fillable = [
        'producto_id', 'user_id', 'lote', 'fecha', 'litros_usados',
        'cantidad_producida', 'observaciones',
    ];
    protected $casts = ['fecha' => 'date'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
