<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Request;

class UpdateProfileRequest extends Request
{
    public function __construct(
        public readonly string $usuario,
        public readonly string $correo
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            self::str($data, 'usuario'),
            self::str($data, 'correo')
        );
    }

    public function validate(): array
    {
        $errors = [];

        if ($this->usuario === '') {
            $errors['usuario'] = 'El usuario es obligatorio.';
        }
        if ($this->correo === '') {
            $errors['correo'] = 'El correo es obligatorio.';
        } elseif (!filter_var($this->correo, FILTER_VALIDATE_EMAIL)) {
            $errors['correo'] = 'Debe ingresar un correo válido.';
        }

        return $errors;
    }
}
