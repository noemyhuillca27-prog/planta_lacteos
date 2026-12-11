<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecepcionLeche extends Model
{
    protected $table = 'recepciones_leche';
    protected $fillable = [
        'proveedor_id', 'user_id', 'fecha', 'litros', 'grasa', 'acidez',
        'temperatura', 'precio_litro', 'total', 'estado', 'motivo_rechazo',
    ];
    protected $casts = ['fecha' => 'datetime'];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
