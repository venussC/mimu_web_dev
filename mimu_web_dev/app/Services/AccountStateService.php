<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountStateService
{
    public function currentTerms(
        string $role = 'PARENT_GUARDIAN'
    ) {
        if (!in_array($role, [
            'TEACHER',
            'PARENT_GUARDIAN',
        ], true)) {
            throw new InvalidArgumentException(
                'Rol no válido para términos y condiciones.'
            );
        }

        return DB::table('terms_and_conditions')
            ->where('target_role', $role)
            ->where('is_current', true)
            ->where('language', 'es')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->first();
    }

    public function termsAccepted(
        User $user,
        string $role = 'PARENT_GUARDIAN'
    ): bool {

        if (!in_array($role, [
            'TEACHER',
            'PARENT_GUARDIAN',
        ], true)) {
            throw new InvalidArgumentException(
                'Rol no válido para términos y condiciones.'
            );
        }

        if (!$user->terms_accepted) {
            return false;
        }

        // Comprobar si el usuario ya aceptó alguna
        // versión de los términos correspondientes a su rol.

        return DB::table('terms_acceptances as ta')

            ->join(
                'terms_and_conditions as tc',
                'tc.id',
                '=',
                'ta.terms_id'
            )

            ->where('ta.user_id', $user->id)

            ->where('tc.target_role', $role)

            ->whereNotNull('ta.accepted_at')

            ->exists();
    }

    public function nextStep(
        User $user,
        string $role = 'PARENT_GUARDIAN'
    ): string {

        // El administrador ingresa directamente.

        if ($role === 'SCHOOL_ADMIN') {
            return 'HOME';
        }

        if (!in_array($role, [
            'TEACHER',
            'PARENT_GUARDIAN',
        ], true)) {
            throw new InvalidArgumentException(
                'Rol no válido para activación.'
            );
        }

        // Cambio obligatorio de contraseña temporal.

        if ($user->must_change_password) {
            return 'CHANGE_PASSWORD';
        }

        // Aceptación inicial de términos y condiciones.

        if (!$this->termsAccepted($user, $role)) {
            return 'ACCEPT_TERMS';
        }

        // Cuenta completamente activada.

        return 'HOME';
    }

    public function userData(User $user): array
    {
        return [
            'id' => $user->id,

            'name' => $user->name,

            'last_name' => $user->last_name,

            'full_name' => $user->fullName(),

            'email' => $user->email,

            'phone' => $user->phone,

            'role' => 'PARENT_GUARDIAN',

            'must_change_password' =>
                (bool) $user->must_change_password,

            'terms_accepted' =>
                $this->termsAccepted(
                    $user,
                    'PARENT_GUARDIAN'
                ),
        ];
    }
}