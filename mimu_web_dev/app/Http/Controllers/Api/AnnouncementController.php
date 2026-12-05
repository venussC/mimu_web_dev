<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use App\Services\SchoolDataService;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(
        Request $request,
        string $student,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $validated = $request->validate([
            'view' => [
                'nullable',
                'in:ACTIVE,ARCHIVED,ALL'
            ],
        ]);

        $view = $validated['view'] ?? 'ACTIVE';

        $user = $request->user();

        $record = $access->find(
            $user,
            $student
        );

        $base = $school
            ->communications(
                $user,
                $record,
                'announcements'
            );

        $active = (clone $base)
            ->whereNull('c.archived_at')
            ->count();

        $archived = (clone $base)
            ->whereNotNull('c.archived_at')
            ->count();

        $announcements = (clone $base)

            ->when(
                $view === 'ACTIVE',
                fn ($q) => $q->whereNull('c.archived_at')
            )

            ->when(
                $view === 'ARCHIVED',
                fn ($q) => $q->whereNotNull('c.archived_at')
            )

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'c.created_by'
            )

            ->select(
                'c.id',
                'c.title',
                'c.message_body',
                'c.published_at',
                'c.updated_at',
                'c.archived_at',
                'u.name as author_name',
                'u.last_name as author_last_name'
            )

            ->orderByDesc('c.published_at')

            ->get()

            ->map(function ($announcement) {

                return [

                    'id' => $announcement->id,

                    'is_archived' =>
                        $announcement->archived_at !== null,

                    'archived_at' =>
                        $announcement->archived_at,

                    'title' => $announcement->title,

                    'description' =>
                        $announcement->message_body,

                    'published_at' =>
                        $announcement->published_at,

                    'updated_at' =>
                        $announcement->updated_at,

                    'author_name' => trim(
                        $announcement->author_name . ' ' .
                        $announcement->author_last_name
                    ),

                ];
            });

        return response()->json([

            'success' => true,

            'student_id' => $record->id,

            'view' => $view,

            'counters' => [
                'active' => $active,
                'archived' => $archived,
                'total' => $active + $archived,
            ],

            'total' => $announcements->count(),

            'announcements' => $announcements,

        ]);
    }
}
