<?php

// Solo las reglas que usan los formularios; las demás salen en inglés (fallback_locale).
return [
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'email' => 'El :attribute debe ser una dirección válida.',
    'max' => [
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'password' => [
        'letters' => 'La :attribute debe tener al menos una letra.',
        'mixed' => 'La :attribute debe tener al menos una mayúscula y una minúscula.',
        'numbers' => 'La :attribute debe tener al menos un número.',
        'symbols' => 'La :attribute debe tener al menos un símbolo.',
        'uncompromised' => 'Esa :attribute ha aparecido en una filtración de datos. Elige otra.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'unique' => 'Ese :attribute ya está en uso.',

    'custom' => [
        'nombre_usuario' => [
            'regex' => 'El nombre de usuario solo puede tener letras del alfabeto latino (con tilde o sin ella), números, guiones y guiones bajos.',
        ],
    ],

    'attributes' => [
        'apellidos' => 'apellidos',
        'email' => 'correo',
        'nombre' => 'nombre',
        'nombre_usuario' => 'nombre de usuario',
        'password' => 'contraseña',
    ],
];
