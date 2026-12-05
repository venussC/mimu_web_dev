<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GradeController extends Controller
{
    private function institution(Request $request): string
    {
        $id = $request->session()->get('institution_id');

        abort_unless($id, 403);

        return $id;
    }

    private function assessmentQuery(
        Request $request,
        TeacherDataService $data
    ) {
        $institutionId = $this->institution($request);

        $assignmentIds = $data->assignments(
            $request->user()->id,
            $institutionId
        )->pluck('ta.id');

        return DB::table('assessments')
            ->where('institution_id', $institutionId)
            ->whereIn(
                'teaching_assignment_id',
                $assignmentIds
            );
    }

    public function index(
        Request $request,
        TeacherDataService $data
    ) {
        $institutionId = $this->institution($request);

        $assignments = $data->academicAssignments(
            $request->user()->id,
            $institutionId
        )->keyBy('id');

        $assessments = $this->assessmentQuery(
            $request,
            $data
        )->get()->keyBy('id');

        $grades = DB::table('grade_records as gr')
            ->join('students as s', function ($join) {
                $join->on('s.id', '=', 'gr.student_id')
                    ->on(
                        's.institution_id',
                        '=',
                        'gr.institution_id'
                    );
            })
            ->where('gr.institution_id', $institutionId)
            ->whereIn(
                'gr.assessment_id',
                $assessments->keys()
            )
            ->select(
                'gr.*',
                's.name',
                's.last_name'
            )
            ->orderByDesc('gr.updated_at')
            ->get();

        foreach ($grades as $grade) {

            $assessment = $assessments->get(
                $grade->assessment_id
            );

            $assignment = $assignments->get(
                $assessment->teaching_assignment_id
            );

            $grade->assessment_title =
                $assessment->title;

            $grade->max_score =
                $assessment->max_score;

            $grade->assignment_label =
                $assignment?->label ?? 'Sin asignación';
        }

        $publishedCount = $grades->filter(
            fn ($grade) =>
                $grade->published_at &&
                \Carbon\Carbon::parse(
                    $grade->published_at
                )->lte(now())
        )->count();

        return view('teacher.grades.index', [
            'grades' => $grades,
            'gradesCount' => $grades->count(),
            'publishedCount' => $publishedCount,
            'draftCount' => $grades
                ->whereNull('published_at')
                ->count(),
        ]);
    }

    public function show(
        Request $request,
        TeacherDataService $data,
        string $assessment
    ) {
        $institutionId = $this->institution($request);

        $record = $this->assessmentQuery(
            $request,
            $data
        )->where('id', $assessment)->first();

        abort_unless($record, 404);

        $assignment = $data->academicAssignments(
            $request->user()->id,
            $institutionId
        )->firstWhere(
            'id',
            $record->teaching_assignment_id
        );

        abort_unless($assignment, 403);

        $students = $data->students(
            $request->user()->id,
            $institutionId
        )
            ->where('group_id', $assignment->group_id)
            ->unique('id')
            ->values();

        $grades = DB::table('grade_records')
            ->where('institution_id', $institutionId)
            ->where('assessment_id', $record->id)
            ->get()
            ->keyBy('student_id');

        return view('teacher.grades.show', [
            'assessment' => $record,
            'assignment' => $assignment,
            'students' => $students,
            'grades' => $grades,
        ]);
    }

    public function store(
        Request $request,
        TeacherDataService $data,
        string $assessment
    ) {
        $validated = $request->validate([
            'grades' => 'required|array|min:1',
            'grades.*.score' =>
                'nullable|numeric|min:0|max:100|decimal:0,2',
            'grades.*.comment' =>
                'nullable|string|max:1000',
            'action' => [
                'required',
                Rule::in(['SAVE', 'PUBLISH']),
            ],
        ]);

        $institutionId = $this->institution($request);

        $saved = DB::transaction(function () use (
            $request,
            $data,
            $assessment,
            $validated,
            $institutionId
        ) {
            $record = $this->assessmentQuery(
                $request,
                $data
            )
                ->where('id', $assessment)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $assignment = $data->academicAssignments(
                $request->user()->id,
                $institutionId
            )->firstWhere(
                'id',
                $record->teaching_assignment_id
            );

            abort_unless($assignment, 403);

            $students = $data->students(
                $request->user()->id,
                $institutionId
            )
                ->where('group_id', $assignment->group_id)
                ->keyBy('id');

            $savedCount = 0;

            foreach (
                $validated['grades'] as
                $studentId => $input
            ) {
                abort_unless(
                    Str::isUuid($studentId) &&
                    $students->has($studentId),
                    403,
                    'Estudiante no autorizado.'
                );

                $score = $input['score'] ?? null;

                if ($score === null || $score === '') {
                    continue;
                }

                if (
                    (float) $score >
                    (float) $record->max_score
                ) {
                    throw ValidationException::withMessages([
                        "grades.$studentId.score" =>
                            'La calificación supera el puntaje máximo.',
                    ]);
                }

                $existing = DB::table('grade_records')
                    ->where('institution_id', $institutionId)
                    ->where('assessment_id', $record->id)
                    ->where('student_id', $studentId)
                    ->lockForUpdate()
                    ->first();

                $publishedAt = $existing?->published_at;

                if (
                    $validated['action'] === 'PUBLISH' &&
                    !$publishedAt
                ) {
                    $publishedAt = now();
                }

                $values = [
                    'score' => $score,
                    'comment' => $input['comment'] ?? null,
                    'published_at' => $publishedAt,
                    'recorded_by' => $request->user()->id,
                    'updated_at' => now(),
                ];

               
                $gradeId = $existing?->id
                    ?? (string) Str::uuid();

                $firstPublication =
                    $validated['action'] === 'PUBLISH'
                    && !$existing?->published_at;

                if ($existing) {

                    DB::table('grade_records')
                        ->where('id', $gradeId)
                        ->where(
                            'institution_id',
                            $institutionId
                        )
                        ->update($values);

                } else {

                    DB::table('grade_records')->insert(
                        array_merge($values, [
                            'id' => $gradeId,
                            'institution_id' => $institutionId,
                            'assessment_id' => $record->id,
                            'student_id' => $studentId,
                            'created_at' => now(),
                        ])
                    );
                }

                if ($firstPublication) {

                    app(NotificationService::class)
                        ->grade(
                            $institutionId,
                            $gradeId
                        );
                }

                $savedCount++;

            }

            if ($savedCount === 0) {
                throw ValidationException::withMessages([
                    'grades' =>
                        'Ingresa al menos una calificación.',
                ]);
            }

            return $savedCount;
        });

        return redirect()
            ->route('teacher.grades.show', $assessment)
            ->with(
                'status',
                $validated['action'] === 'PUBLISH'
                    ? "$saved calificaciones publicadas o actualizadas correctamente."
                    : "$saved calificaciones guardadas correctamente."
            );
    }
}