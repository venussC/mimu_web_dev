<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssessmentController extends Controller
{
    private function institution(Request $request): string
    {
        $id = $request->session()->get('institution_id');

        abort_unless($id, 403);

        return $id;
    }

    private function query(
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

        $assessments = $this->query($request, $data)
            ->orderByDesc('assessment_date')
            ->orderByDesc('created_at')
            ->get();

        $grades = DB::table('grade_records')
            ->where('institution_id', $institutionId)
            ->whereIn(
                'assessment_id',
                $assessments->pluck('id')
            )
            ->get()
            ->groupBy('assessment_id');

        foreach ($assessments as $assessment) {

            $assignment = $assignments->get(
                $assessment->teaching_assignment_id
            );

            $records = $grades->get(
                $assessment->id,
                collect()
            );

            $assessment->assignment_label =
                $assignment?->label ?? 'Sin asignación';

            $assessment->grades_count =
                $records->count();

            $assessment->published_count =
                $records->filter(
                    fn ($grade) =>
                        $grade->published_at &&
                        \Carbon\Carbon::parse(
                            $grade->published_at
                        )->lte(now())
                )->count();
        }

        return view('teacher.assessments.index', [
            'assessments' => $assessments,
            'assessmentsCount' => $assessments->count(),
            'gradesCount' => $assessments->sum('grades_count'),
            'publishedCount' =>
                $assessments->sum('published_count'),
        ]);
    }

    public function create(
        Request $request,
        TeacherDataService $data
    ) {
        return view('teacher.assessments.create', [
            'assignments' => $data->academicAssignments(
                $request->user()->id,
                $this->institution($request)
            ),
        ]);
    }

    public function store(
        Request $request,
        TeacherDataService $data
    ) {
        $validated = $request->validate([
            'teaching_assignment_id' => 'required|uuid',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'max_score' => 'required|numeric|min:0.01|max:100|decimal:0,2',
            'assessment_date' => 'required|date_format:Y-m-d',
        ]);

        $institutionId = $this->institution($request);

        $assignment = $data->academicAssignments(
            $request->user()->id,
            $institutionId
        )->firstWhere(
            'id',
            $validated['teaching_assignment_id']
        );

        abort_unless($assignment, 403);

        $assessmentId = (string) Str::uuid();

        DB::table('assessments')->insert([
            'id' => $assessmentId,
            'institution_id' => $institutionId,
            'teaching_assignment_id' => $assignment->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'max_score' => $validated['max_score'],
            'assessment_date' => $validated['assessment_date'],
            'created_by' => $request->user()->id,
            'created_at' => now(),
        ]);

        return redirect()
            ->route('teacher.grades.show', $assessmentId)
            ->with(
                'status',
                'Evaluación creada correctamente.'
            );
    }

    public function edit(
        Request $request,
        TeacherDataService $data,
        string $assessment
    ) {
        $record = $this->query($request, $data)
            ->where('id', $assessment)
            ->first();

        abort_unless($record, 404);

        return view('teacher.assessments.edit', [
            'assessment' => $record,
        ]);
    }

    public function update(
        Request $request,
        TeacherDataService $data,
        string $assessment
    ) {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'max_score' => 'required|numeric|min:0.01|max:100|decimal:0,2',
            'assessment_date' => 'required|date_format:Y-m-d',
        ]);

        DB::transaction(function () use (
            $request,
            $data,
            $assessment,
            $validated
        ) {
            $record = $this->query($request, $data)
                ->where('id', $assessment)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $grades = DB::table('grade_records')
                ->where(
                    'institution_id',
                    $record->institution_id
                )
                ->where('assessment_id', $record->id);

            if (
                $grades->exists() &&
                (float) $record->max_score !==
                (float) $validated['max_score']
            ) {
                throw ValidationException::withMessages([
                    'max_score' =>
                        'No puedes cambiar el puntaje máximo de una evaluación que ya tiene calificaciones.',
                ]);
            }

            DB::table('assessments')
                ->where('id', $record->id)
                ->where(
                    'institution_id',
                    $record->institution_id
                )
                ->update([
                    'title' => $validated['title'],
                    'description' =>
                        $validated['description'] ?? null,
                    'max_score' => $validated['max_score'],
                    'assessment_date' =>
                        $validated['assessment_date'],
                ]);
        });

        return redirect()
            ->route('teacher.assessments.index')
            ->with(
                'status',
                'Evaluación actualizada correctamente.'
            );
    }
}