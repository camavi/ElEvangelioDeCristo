<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'email' => 'Escribe un correo electrónico válido.',
    'unique' => 'Ya existe una cuenta con ese :attribute.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'different' => 'La nueva contraseña debe ser diferente de la actual.',
    'current_password' => 'La contraseña actual no es correcta.',
    'max' => ['string' => 'El campo :attribute no puede superar los :max caracteres.'],
    'min' => ['string' => 'El campo :attribute debe tener al menos :min caracteres.'],
    'password' => ['letters' => 'La contraseña debe incluir letras.', 'numbers' => 'La contraseña debe incluir números.', 'min' => 'La contraseña debe tener al menos :min caracteres.'],
    'attributes' => ['name' => 'nombre', 'email' => 'correo electrónico', 'password' => 'contraseña', 'current_password' => 'contraseña actual', 'token' => 'enlace de recuperación'],
];
