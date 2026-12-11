<?php

return [
    'required'  => 'El campo :attribute es obligatorio.',
    'numeric'   => 'El campo :attribute debe ser un número.',
    'string'    => 'El campo :attribute debe ser texto.',
    'email'     => 'El campo :attribute debe ser un correo válido.',
    'date'      => 'El campo :attribute debe ser una fecha válida.',
    'array'     => 'El campo :attribute debe ser una lista.',
    'exists'    => 'El :attribute seleccionado no es válido.',
    'unique'    => 'El :attribute ya está registrado.',
    'in'        => 'El :attribute seleccionado no es válido.',
    'distinct'  => 'El campo :attribute tiene un valor repetido.',
    'gt'        => ['numeric' => 'El campo :attribute debe ser mayor que :value.'],
    'min'       => ['numeric' => 'El campo :attribute debe ser al menos :min.', 'string' => 'El campo :attribute debe tener al menos :min caracteres.', 'array' => 'Debes agregar al menos :min elemento(s).'],
    'max'       => ['numeric' => 'El campo :attribute no puede ser mayor que :max.', 'string' => 'El campo :attribute no puede tener más de :max caracteres.'],
    'between'   => ['numeric' => 'El campo :attribute debe estar entre :min y :max.'],
    'before_or_equal'  => 'El campo :attribute no puede ser una fecha futura.',
    'after_or_equal'   => 'El campo :attribute debe ser igual o posterior a :date.',
    'attributes' => [
        'proveedor_id' => 'proveedor', 'cliente_id' => 'cliente', 'producto_id' => 'producto',
        'litros' => 'litros', 'grasa' => 'grasa', 'acidez' => 'acidez', 'temperatura' => 'temperatura',
        'precio_litro' => 'precio por litro', 'cantidad_producida' => 'cantidad a producir',
        'litros_por_unidad' => 'litros por unidad', 'precio_venta' => 'precio de venta',
        'stock_minimo' => 'stock mínimo', 'items' => 'productos', 'items.*.producto_id' => 'producto',
        'items.*.cantidad' => 'cantidad', 'password' => 'contraseña', 'nombre' => 'nombre',
        'documento' => 'documento', 'fecha' => 'fecha', 'desde' => 'fecha inicial', 'hasta' => 'fecha final',
    ],
];
