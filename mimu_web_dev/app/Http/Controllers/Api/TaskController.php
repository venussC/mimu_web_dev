<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use App\Services\SchoolDataService;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(
        Request $request,
        string $student,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $validated = $request->validate([
            'status' => [
                'nullable',
                'in:PENDING,SUBMITTED'
            ],
            'view' => [
                'nullable',
                'in:ACTIVE,ARCHIVED,ALL'
            ],
        ]);

        $record = $access->find(
            $request->user(),
            $student
        );

        $view = $validated['view'] ?? 'ALL';

        $base = $school->tasks($record);

        $pending = (clone $base)
            ->where('ta.status', 'PENDING')
            ->count();

        $submitted = (clone $base)
            ->where('ta.status', 'SUBMITTED')
            ->count();

        $active = (clone $base)
            ->whereNull('t.archived_at')
            ->count();

        $archived = (clone $base)
            ->whereNotNull('t.archived_at')
            ->count();

        $query = (clone $base)

            ->join(
                'teaching_assignments as tea',
                function ($join) {

                    $join->on(
                        'tea.id',
                        '=',
                        't.teaching_assignment_id'
                    )->on(
                        'tea.institution_id',
                        '=',
                        't.institution_id'
                    );
                }
            )

            ->join('subjects as su', function ($join) {

                $join->on(
                    'su.id',
                    '=',
                    'tea.subject_id'
                )->on(
                    'su.institution_id',
                    '=',
                    'tea.institution_id'
                );
            })

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                't.created_by'
            );

        if ($view === 'ACTIVE') {

            $query->where(function ($q) {

                $q->whereNull('t.archived_at')

                    ->orWhere(
                        'ta.status',
                        'PENDING'
                    );
            });

        } elseif ($view === 'ARCHIVED') {

            $query->whereNotNull('t.archived_at');
        }

        if (!empty($validated['status'])) {

            $query->where(
                'ta.status',
                $validated['status']
            );
        }

        $tasks = $query

            ->select(
                't.id',
                't.title',
                't.description',
                't.due_at',
                't.published_at',
                't.archived_at',
                'ta.status',
                'ta.submitted_at',
                'su.id as subject_id',
                'su.name as subject_name',
                'u.name as teacher_name',
                'u.last_name as teacher_last_name'
            )

            ->orderByRaw(
                "CASE WHEN ta.status = 'PENDING'
                THEN 0 ELSE 1 END"
            )

            ->orderBy('t.due_at')

            ->orderBy('t.id')

            ->get()

            ->map(function ($task) {

                return [

                    'id' => $task->id,

                    'title' => $task->title,

                    'description' => $task->description,

                    'subject_id' => $task->subject_id,

                    'subject_name' => $task->subject_name,

                    'teacher_name' => trim(
                        $task->teacher_name . ' ' .
                        $task->teacher_last_name
                    ),

                    'due_at' => $task->due_at,

                    'published_at' => $task->published_at,

                    'is_archived' =>
                        $task->archived_at !== null,

                    'archived_at' => $task->archived_at,

                    'status' => $task->status,

                    'status_label' =>
                        $task->status === 'PENDING'
                            ? 'Pendiente'
                            : 'Entregada',

                    'submitted_at' => $task->submitted_at,

                    'is_overdue' =>
                        $task->status === 'PENDING'
                        && $task->due_at !== null
                        && \Carbon\Carbon::parse(
                            $task->due_at
                        )->isPast(),

                ];
            });

        return response()->json([

            'success' => true,

            'student_id' => $record->id,

            'view' => $view,

            'counters' => [

                'total' => $pending + $submitted,

                'pending' => $pending,

                'submitted' => $submitted,

                'active' => $active,

                'archived' => $archived,

            ],

            'total_results' => $tasks->count(),

            'tasks' => $tasks,

        ]);
    }
}