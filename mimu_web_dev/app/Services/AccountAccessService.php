<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class AccountAccessService
{
    public function activeInstitutionIds(User $user): Collection
    {
        return $this->activeInstitutionIdsByRoles(
            $user,
            ['PARENT_GUARDIAN']
        );
    }

    private function activeInstitutionIdsByRoles(
        User $user,
        array $roles
    ): Collection {

        if ($user->status !== 'ACTIVE') {
            return collect();
        }

        $today = now('America/Panama')->toDateString();

        return DB::table('institution_memberships as im')

            ->join(
                'institutions as i',
                'i.id',
                '=',
                'im.institution_id'
            )

            ->join('user_roles as ur', function ($join) {

                $join->on('ur.user_id', '=', 'im.user_id')
                    ->on(
                        'ur.institution_id',
                        '=',
                        'im.institution_id'
                    );
            })

            ->join(
                'roles as r',
                'r.id',
                '=',
                'ur.role_id'
            )

            ->where('im.user_id', $user->id)

            ->where('im.status', 'ACTIVE')

            ->where('i.status', 'ACTIVE')

            ->whereIn('r.code', $roles)

            ->whereNull('ur.revoked_at')

            ->where('im.start_date', '<=', $today)

            ->where(function ($query) use ($today) {

                $query->whereNull('im.end_date')
                    ->orWhere(
                        'im.end_date',
                        '>=',
                        $today
                    );
            })

            ->distinct()

            ->pluck('im.institution_id');
    }

    public function canAccessAndroid(User $user): bool
    {
        return $this->activeInstitutionIds($user)
            ->isNotEmpty();
    }

    public function canAccessWeb(User $user): bool
    {
        return $this->activeInstitutionIdsByRoles(
            $user,
            [
                'TEACHER',
                'SCHOOL_ADMIN',
            ]
        )->isNotEmpty();
    }

    public function canRecoverPassword(User $user): bool
    {
        return $this->canAccessAndroid($user)
            || $this->canAccessWeb($user);
    }

    public function passwordRecoveryPath(User $user): ?string
    {
        if ($this->canAccessWeb($user)) {

            return '/restablecer-contrasena';
        }

        if ($this->canAccessAndroid($user)) {

            return '/recuperar-app';
        }

        return null;
    }
}