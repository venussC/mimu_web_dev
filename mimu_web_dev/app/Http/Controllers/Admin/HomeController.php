<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $institutionId = $request->session()
            ->get('institution_id');

        $today = now('America/Panama')->toDateString();

        $studentsCount = DB::table('students')
            ->where('institution_id', $institutionId)
            ->where('status', 'ACTIVE')
            ->count();

        $accounts = DB::table('users as u')
            ->join(
                'institution_memberships as im',
                'im.user_id',
                '=',
                'u.id'
            )
            ->join('user_roles as ur', function ($join) {
                $join->on('ur.user_id', '=', 'u.id')
                    ->on(
                        'ur.institution_id',
                        '=',
                        'im.institution_id'
                    );
            })
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('im.institution_id', $institutionId)
            ->where('im.status', 'ACTIVE')
            ->where('im.start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('im.end_date')
                    ->orWhere('im.end_date', '>=', $today);
            })
            ->where('u.status', 'ACTIVE')
            ->whereNull('u.deleted_at')
            ->whereNull('ur.revoked_at');

        $teachersCount = (clone $accounts)
            ->where('r.code', 'TEACHER')
            ->distinct()
            ->count('u.id');

        $guardiansCount = (clone $accounts)
            ->where('r.code', 'PARENT_GUARDIAN')
            ->distinct()
            ->count('u.id');

        $pendingLinksCount = DB::table('students as s')
            ->where('s.institution_id', $institutionId)
            ->where('s.status', 'ACTIVE')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('student_guardians as sg')
                    ->whereColumn('sg.student_id', 's.id')
                    ->whereColumn(
                        'sg.institution_id',
                        's.institution_id'
                    )
                    ->where('sg.status', 'ACTIVE');
            })
            ->count();

        return view('admin.home', [
            'adminName' => $request->user()->name,
            'studentsCount' => $studentsCount,
            'teachersCount' => $teachersCount,
            'guardiansCount' => $guardiansCount,
            'pendingLinksCount' => $pendingLinksCount,
        ]);
    }
}