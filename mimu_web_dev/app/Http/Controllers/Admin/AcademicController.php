<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicController extends Controller
{
    private function institution(Request $request)
    {
        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        return $institutionId;
    }

    public function index(Request $request)
    {
        $institutionId = $this->institution($request);

        $tasksCount = DB::table('tasks')
            ->where('institution_id', $institutionId)
            ->count();

        $assessmentsCount = DB::table('assessments')
            ->where('institution_id', $institutionId)
            ->count();

        $gradesCount = DB::table('grade_records')
            ->where('institution_id', $institutionId)
            ->count();

        return view('admin.academic.index', compact(
            'tasksCount',
            'assessmentsCount',
            'gradesCount'
        ));
    }

    private function academicQuery(
        string $table,
        string $institutionId
    ) {
        return DB::table($table . ' as a')

            ->join('teaching_assignments as ta', function ($join) {
                $join->on(
                    'ta.id',
                    '=',
                    'a.teaching_assignment_id'
                )->on(
                    'ta.institution_id',
                    '=',
                    'a.institution_id'
                );
            })

            ->join('groups as g', function ($join) {
                $join->on('g.id', '=', 'ta.group_id')
                    ->on(
                        'g.institution_id',
                        '=',
                        'ta.institution_id'
                    );
            })

            ->join('grade_levels as gl', function ($join) {
    $join->on('gl.id', '=', 'g.grade_id')
        ->on(
            'gl.institution_id',
            '=',
            'g.institution_id'
        );
})

            ->join('subjects as su', function ($join) {
                $join->on('su.id', '=', 'ta.subject_id')
                    ->on(
                        'su.institution_id',
                        '=',
                        'ta.institution_id'
                    );
            })

            ->join('users as u', 'u.id', '=', 'a.created_by')

            ->where('a.institution_id', $institutionId);
    }

    public function tasks(Request $request)
{
    $institutionId = $this->institution($request);

    $archive = $request->query('archive', 'active');

    if (!in_array($archive, ['active', 'archived', 'all'], true)) {
        $archive = 'active';
    }

    $query = $this->academicQuery(
        'tasks',
        $institutionId
    );

    $activeCount = (clone $query)
        ->whereNull('a.archived_at')
        ->count();

    $archivedCount = (clone $query)
        ->whereNotNull('a.archived_at')
        ->count();

    $totalCount = $activeCount + $archivedCount;

    if ($archive === 'active') {
        $query->whereNull('a.archived_at');
    } elseif ($archive === 'archived') {
        $query->whereNotNull('a.archived_at');
    }

    $items = $query
        ->select(
            'a.*',
            'g.name as group_name',
            'gl.name as grade_name',
            'su.name as subject_name',
            'u.name as teacher_name',
            'u.last_name as teacher_last_name'
        )
        ->selectSub(function ($q) {
            $q->from('task_assignments as d')
                ->selectRaw('COUNT(*)')
                ->whereColumn('d.task_id', 'a.id')
                ->whereColumn(
                    'd.institution_id',
                    'a.institution_id'
                );
        }, 'total_deliveries')
        ->selectSub(function ($q) {
            $q->from('task_assignments as d')
                ->selectRaw('COUNT(*)')
                ->whereColumn('d.task_id', 'a.id')
                ->whereColumn(
                    'd.institution_id',
                    'a.institution_id'
                )
                ->where('d.status', 'SUBMITTED');
        }, 'submitted_deliveries')
        ->selectSub(function ($q) {
            $q->from('task_assignments as d')
                ->selectRaw('COUNT(*)')
                ->whereColumn('d.task_id', 'a.id')
                ->whereColumn(
                    'd.institution_id',
                    'a.institution_id'
                )
                ->where('d.status', 'PENDING');
        }, 'pending_deliveries')
        ->orderByDesc('a.created_at')
        ->paginate(20)
        ->withQueryString();

    $module = 'tareas';
    $title = 'Supervisión de tareas';

    return view('admin.academic.list', compact(
        'items',
        'module',
        'title',
        'archive',
        'activeCount',
        'archivedCount',
        'totalCount'
    ));
}

    public function assessments(Request $request)
    {
        $institutionId = $this->institution($request);

        $items = $this->academicQuery(
            'assessments',
            $institutionId
        )
            ->select(
                'a.*',
                'g.name as group_name',
                'gl.name as grade_name',
                'su.name as subject_name',
                'u.name as teacher_name',
                'u.last_name as teacher_last_name'
            )
            ->orderByDesc('a.assessment_date')
            ->paginate(20);

        $module = 'evaluaciones';
        $title = 'Supervisión de evaluaciones';

        return view('admin.academic.list', compact(
            'items',
            'module',
            'title'
        ));
    }

    public function grades(Request $request)
    {
        $institutionId = $this->institution($request);

        $items = $this->academicQuery(
            'assessments',
            $institutionId
        )

            ->join('grade_records as gr', function ($join) {
                $join->on(
                    'gr.assessment_id',
                    '=',
                    'a.id'
                )->on(
                    'gr.institution_id',
                    '=',
                    'a.institution_id'
                );
            })

            ->join('students as st', function ($join) {
                $join->on(
                    'st.id',
                    '=',
                    'gr.student_id'
                )->on(
                    'st.institution_id',
                    '=',
                    'gr.institution_id'
                );
            })

            ->select(
                'gr.*',
                'a.title',
                'a.max_score',
                'a.assessment_date',
                'st.name as student_name',
                'st.last_name as student_last_name',
                'g.name as group_name',
                'gl.name as grade_name',
                'su.name as subject_name',
                'u.name as teacher_name',
                'u.last_name as teacher_last_name'
            )

            ->orderByDesc('gr.created_at')
            ->paginate(20);

        $module = 'calificaciones';
        $title = 'Supervisión de calificaciones';

        return view('admin.academic.list', compact(
            'items',
            'module',
            'title'
        ));
    }
}