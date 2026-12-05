<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LinkController extends Controller
{
    private function guardians(string $institutionId)
    {
        $today = now('America/Panama')->toDateString();

        return DB::table('users as u')
            ->join('institution_memberships as im',
                'im.user_id', '=', 'u.id')
            ->join('user_roles as ur', function ($join) {
                $join->on('ur.user_id', '=', 'u.id')
                    ->on('ur.institution_id', '=', 'im.institution_id');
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
            ->whereNull('ur.revoked_at')
            ->where('r.code', 'PARENT_GUARDIAN');
    }

    public function index(Request $request): View
    {
        $institutionId = $request->session()
            ->get('institution_id');

        $students = DB::table('students')
            ->where('institution_id', $institutionId)
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $guardians = $this->guardians($institutionId)
            ->select('u.id', 'u.name', 'u.last_name')
            ->distinct()
            ->orderBy('u.name')
            ->get();

        $links = DB::table('student_guardians as sg')
            ->join('students as s',
                's.id', '=', 'sg.student_id')
            ->join('users as u',
                'u.id', '=', 'sg.guardian_user_id')
            ->where('sg.institution_id', $institutionId)
            ->where('sg.status', 'ACTIVE')
            ->where('s.status', 'ACTIVE')
            ->whereNull('u.deleted_at')
            ->where('u.status', 'ACTIVE')
            ->select(
                'sg.id',
                'sg.relationship',
                'sg.is_primary'
            )
            ->selectRaw(
                "CONCAT(s.name, ' ', s.last_name) AS student_name"
            )
            ->selectRaw(
                "CONCAT(u.name, ' ', u.last_name) AS guardian_name"
            )
            ->orderBy('student_name')
            ->get();

        return view('admin.links.index', [
            'unlinkedStudents' => $students,
            'unlinkedGuardians' => $guardians,
            'links' => $links,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'uuid'],
            'guardian_id' => ['required', 'uuid'],
            'relationship' => [
                'required',
                'in:Madre,Padre,Tutor legal,Otro'
            ],
        ]);

        $institutionId = $request->session()
            ->get('institution_id');

        DB::transaction(function () use (
            $validated,
            $institutionId
        ) {
            $student = DB::table('students')
                ->where('id', $validated['student_id'])
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->lockForUpdate()
                ->first();

            if (!$student) {
                throw ValidationException::withMessages([
                    'student_id' => 'Estudiante no disponible.',
                ]);
            }

            DB::table('users')
                ->where('id', $validated['guardian_id'])
                ->lockForUpdate()
                ->first();

            $guardianExists = $this->guardians($institutionId)
                ->where('u.id', $validated['guardian_id'])
                ->exists();

            if (!$guardianExists) {
                throw ValidationException::withMessages([
                    'guardian_id' => 'Tutor no disponible.',
                ]);
            }

            $existing = DB::table('student_guardians')
                ->where('institution_id', $institutionId)
                ->where('student_id', $student->id)
                ->where(
                    'guardian_user_id',
                    $validated['guardian_id']
                )
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'ACTIVE') {
                throw ValidationException::withMessages([
                    'guardian_id' => 'Esta vinculación ya existe.',
                ]);
            }

            $hasPrimary = DB::table('student_guardians')
                ->where('institution_id', $institutionId)
                ->where('student_id', $student->id)
                ->where('status', 'ACTIVE')
                ->where('is_primary', true)
                ->exists();

            $data = [
                'relationship' => $validated['relationship'],
                'is_primary' => !$hasPrimary,
                'can_receive_notifications' => true,
                'status' => 'ACTIVE',
            ];

            if ($existing) {
                DB::table('student_guardians')
                    ->where('id', $existing->id)
                    ->update($data);
            } else {
                DB::table('student_guardians')->insert(
                    array_merge($data, [
                        'id' => (string) Str::uuid(),
                        'institution_id' => $institutionId,
                        'student_id' => $student->id,
                        'guardian_user_id' =>
                            $validated['guardian_id'],
                        'created_at' => now(),
                    ])
                );
            }
        });

        return redirect()
            ->route('admin.links.index')
            ->with('status', 'Vinculación realizada correctamente.');
    }

    public function destroy(
        Request $request,
        string $link
    ): RedirectResponse {

        abort_unless(Str::isUuid($link), 404);

        $institutionId = $request->session()
            ->get('institution_id');

        DB::transaction(function () use (
            $institutionId,
            $link
        ) {
            $record = DB::table('student_guardians')
                ->where('id', $link)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->first();

            abort_unless($record, 404);

            DB::table('students')
                ->where('id', $record->student_id)
                ->where('institution_id', $institutionId)
                ->lockForUpdate()
                ->first();

            $record = DB::table('student_guardians')
                ->where('id', $link)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            DB::table('student_guardians')
                ->where('id', $record->id)
                ->update([
                    'status' => 'SUSPENDED',
                    'is_primary' => false,
                    'can_receive_notifications' => false,
                ]);

            if ($record->is_primary) {
                $replacement = DB::table('student_guardians')
                    ->where('institution_id', $institutionId)
                    ->where('student_id', $record->student_id)
                    ->where('status', 'ACTIVE')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->first();

                if ($replacement) {
                    DB::table('student_guardians')
                        ->where('id', $replacement->id)
                        ->update(['is_primary' => true]);
                }
            }
        });

        return redirect()
            ->route('admin.links.index')
            ->with('status', 'Vinculación desactivada correctamente.');
    }
}