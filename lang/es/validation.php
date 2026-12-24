<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'email' => 'Ingresa un correo válido.',
    'unique' => 'El valor de :attribute ya está registrado.',
    'string' => 'El campo :attribute debe ser texto.',
    'enum' => 'El valor de :attribute no está permitido.',
    'numeric' => 'El campo :attribute debe ser numérico.',
    'integer' => 'El campo :attribute debe ser un entero.',
    'decimal' => 'Revisa la cantidad de decimales de :attribute.',
    'between' => ['numeric' => 'El valor de :attribute debe estar entre :min y :max.'],
    'min' => ['numeric' => 'El mínimo para :attribute es :min.'],
    'max' => ['string' => 'El máximo para :attribute es de :max caracteres.'],
    'date_format' => 'Formato de fecha inválido para :attribute.',
    'before_or_equal' => 'La fecha no puede ser futura.',
    'after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
    'attributes' => [
        'internal_code' => 'código interno', 'current_hour_meter' => 'horómetro actual',
        'hour_meter' => 'horómetro', 'liters' => 'litros', 'status' => 'estado',
        'brand' => 'marca', 'model' => 'modelo', 'type' => 'tipo', 'license_plate' => 'patente',
        'description' => 'descripción', 'cost_clp' => 'costo', 'amount_clp' => 'monto',
        'maintenance_date' => 'fecha de mantención', 'loaded_at' => 'fecha de carga',
        'from' => 'fecha inicial', 'to' => 'fecha final', 'password' => 'contraseña',
    ],
];
