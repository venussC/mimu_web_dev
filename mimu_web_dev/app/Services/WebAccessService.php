<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class WebAccessService
{
    public function institutions(
        User $user,
        string $role
    ): Collection {

        if ($user->status !== 'ACTIVE') {
            return collect();
        }

        if (!in_array($role, ['SCHOOL_ADMIN', 'TEACHER'], true)) {
            return collect();
        }

        $today = now('America/Panama')->toDateString();

        return DB::table('institution_memberships as im')
            ->join('institutions as i', 'i.id', '=', 'im.institution_id')
            ->join('user_roles as ur', function ($join) {
                $join->on('ur.user_id', '=', 'im.user_id')
                    ->on('ur.institution_id', '=', 'im.institution_id');
            })
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('im.user_id', $user->id)
            ->where('im.status', 'ACTIVE')
            ->where('i.status', 'ACTIVE')
            ->where('r.code', $role)
            ->whereNull('ur.revoked_at')
            ->where('im.start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('im.end_date')
                    ->orWhere('im.end_date', '>=', $today);
            })
            ->select('i.id', 'i.name')
            ->distinct()
            ->orderBy('i.name')
            ->get();
    }
}