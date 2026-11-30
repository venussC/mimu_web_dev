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

        $user = $request->user();

        $record = $access->find(
            $user,
            $student
        );

        $announcements = $school

            ->communications(
                $user,
                $record,
                'announcements'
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
                'u.name as author_name',
                'u.last_name as author_last_name'
            )

            ->orderByDesc('c.published_at')

            ->get()

            ->map(function ($announcement) {

                return [

                    'id' => $announcement->id,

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

            'total' => $announcements->count(),

            'announcements' => $announcements,

        ]);
    }
}
