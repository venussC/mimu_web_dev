<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(
        Request $request,
        TeacherDataService $data
    ): View {

        $teacher = $request->user();

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $validated = $request->validate([
            'group_id' => ['nullable', 'uuid'],
        ]);

        $selectedGroup = $validated['group_id'] ?? null;

        $groups = $data->groups(
            $teacher->id,
            $institutionId
        );

        $students = $data->students(
            $teacher->id,
            $institutionId
        );

        if ($selectedGroup) {

            abort_unless(
                $groups->contains('id', $selectedGroup),
                403,
                'No tienes acceso a este grupo.'
            );

            $students = $students
                ->where('group_id', $selectedGroup)
                ->values();
        }

        $pendingStudents = $data->pendingStudents(
            $students,
            $institutionId
        );

        $pendingKeys = $pendingStudents->map(
            fn ($student) =>
                $student->id . ':' . $student->group_id
        );

        return view('teacher.group.index', [
            'groups' => $groups,
            'selectedGroup' => $selectedGroup,
            'students' => $students,
            'pendingKeys' => $pendingKeys,
        ]);
    }
}