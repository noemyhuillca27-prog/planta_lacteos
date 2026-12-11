<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';
    protected $fillable = ['nombre', 'documento', 'telefono', 'zona', 'direccion', 'precio_litro', 'activo'];
    protected $casts = ['activo' => 'boolean', 'precio_litro' => 'decimal:2'];

    public function recepciones()
    {
        return $this->hasMany(RecepcionLeche::class);
    }
}
