<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Normalizer;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        // Una «é» puede llegar como «e» más la tilde suelta. Se pasa a un solo carácter para
        // que cumpla la regla de abajo y se guarde siempre igual.
        if (isset($input['nombre_usuario'])) {
            $input['nombre_usuario'] = Normalizer::normalize($input['nombre_usuario']) ?: $input['nombre_usuario'];
        }

        // unique compara con la colación de la columna: «Ana» choca con «ana».
        Validator::make($input, [
            'nombre' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'nombre_usuario' => [
                'required',
                'string',
                // Letras latinas (ASCII y las que llevan tilde u otro signo en los idiomas
                // europeos, de U+00C0 a U+017F sin × ni ÷), números, guiones y guiones bajos.
                // No vale alpha_dash, que admite cualquier alfabeto: la «а» cirílica es igual
                // que la «a» a la vista, pero la colación las distingue, y con ella cualquiera
                // podría hacerse pasar por otro jugador.
                'regex:/\A[A-Za-z\x{C0}-\x{D6}\x{D8}-\x{F6}\x{F8}-\x{17F}0-9_-]+\z/u',
                'min:3',
                'max:30',
                Rule::unique(User::class),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        try {
            return User::create([
                'nombre' => $input['nombre'],
                'apellidos' => $input['apellidos'],
                'nombre_usuario' => $input['nombre_usuario'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // Dos registros a la vez con el mismo nombre de usuario o correo pasan los dos la
            // validación, y el índice único frena al segundo. Recibe el mismo aviso que si
            // hubiera llegado después.
            $field = in_array('email', $exception->columns, true) ? 'email' : 'nombre_usuario';

            throw ValidationException::withMessages([
                $field => __('validation.unique', ['attribute' => __('validation.attributes.'.$field)]),
            ]);
        }
    }
}
