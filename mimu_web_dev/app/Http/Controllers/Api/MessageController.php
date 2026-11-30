<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudentAccessService;
use App\Services\SchoolDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    private function authorizedMessages(
        User $user,
        StudentAccessService $access,
        SchoolDataService $school,
        ?string $studentId = null
    ) {

        if ($studentId) {

            $students = collect([

                $access->find(
                    $user,
                    $studentId
                )

            ]);

        } else {

            $students = $access->query($user)

                ->distinct()

                ->get();
        }

        $query = DB::table('messages as m')

            ->where(function ($q) use (
                $user,
                $students,
                $school
            ) {

                // Impedir resultados si no hay
                // estudiantes vinculados.

                $q->whereRaw('1 = 0');

                foreach ($students as $student) {

                    $authorized = $school

                        ->communications(
                            $user,
                            $student,
                            'messages'
                        )

                        ->select('c.id');

                    $q->orWhereIn(
                        'm.id',
                        $authorized
                    );
                }
            });

        return $query;
    }

    private function unreadCount(
        User $user,
        StudentAccessService $access,
        SchoolDataService $school,
        ?string $studentId = null
    ): int {

        return $this->authorizedMessages(
            $user,
            $access,
            $school,
            $studentId
        )

        ->whereNotExists(
            function ($query) use ($user) {

                $query->selectRaw('1')

                    ->from('message_reads as mr')

                    ->whereColumn(
                        'mr.message_id',
                        'm.id'
                    )

                    ->whereColumn(
                        'mr.institution_id',
                        'm.institution_id'
                    )

                    ->where(
                        'mr.user_id',
                        $user->id
                    );
            }
        )

        ->count();
    }

    public function index(
        Request $request,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $validated = $request->validate([

            'student_id' => [
                'nullable',
                'uuid'
            ],

            'status' => [
                'nullable',
                'in:READ,UNREAD'
            ],

        ]);

        $user = $request->user();

        $studentId =
            $validated['student_id'] ?? null;

        $query = $this->authorizedMessages(
            $user,
            $access,
            $school,
            $studentId
        )

        ->leftJoin(
            'users as u',
            'u.id',
            '=',
            'm.created_by'
        )

        ->leftJoin(
            'message_reads as mr',
            function ($join) use ($user) {

                $join->on(
                    'mr.message_id',
                    '=',
                    'm.id'
                )

                ->on(
                    'mr.institution_id',
                    '=',
                    'm.institution_id'
                )

                ->where(
                    'mr.user_id',
                    '=',
                    $user->id
                );
            }
        );

        $status = $validated['status'] ?? null;

        if ($status === 'READ') {

            $query->whereNotNull('mr.read_at');

        } elseif ($status === 'UNREAD') {

            $query->whereNull('mr.read_at');
        }

        $messages = $query

            ->select(
                'm.id',
                'm.institution_id',
                'm.title',
                'm.content',
                'm.published_at',
                'u.name as sender_name',
                'u.last_name as sender_last_name',
                'mr.read_at'
            )

            ->orderByDesc('m.published_at')

            ->get()

            ->map(function ($message) {

                return [

                    'id' => $message->id,

                    'institution_id' =>
                        $message->institution_id,

                    'title' => $message->title,

                    'content' => $message->content,

                    'sender_name' => trim(
                        $message->sender_name . ' ' .
                        $message->sender_last_name
                    ),

                    'published_at' =>
                        $message->published_at,

                    'is_read' =>
                        $message->read_at !== null,

                    'read_at' => $message->read_at,

                ];
            });

        $unread = $this->unreadCount(
            $user,
            $access,
            $school,
            $studentId
        );

        return response()->json([

            'success' => true,

            'student_id' => $studentId,

            'total' => $messages->count(),

            'unread_messages' => $unread,

            'messages' => $messages,

        ]);
    }

    public function show(
        Request $request,
        string $message,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $user = $request->user();

        $record = $this->authorizedMessages(
            $user,
            $access,
            $school
        )

        ->where('m.id', $message)

        ->leftJoin(
            'users as u',
            'u.id',
            '=',
            'm.created_by'
        )

        ->leftJoin(
            'message_reads as mr',
            function ($join) use ($user) {

                $join->on(
                    'mr.message_id',
                    '=',
                    'm.id'
                )

                ->on(
                    'mr.institution_id',
                    '=',
                    'm.institution_id'
                )

                ->where(
                    'mr.user_id',
                    '=',
                    $user->id
                );
            }
        )

        ->select(
            'm.id',
            'm.title',
            'm.content',
            'm.published_at',
            'u.name as sender_name',
            'u.last_name as sender_last_name',
            'mr.read_at'
        )

        ->first();

        abort_unless(
            $record,
            404,
            'Mensaje no encontrado.'
        );

        return response()->json([

            'success' => true,

            'message' => [

                'id' => $record->id,

                'title' => $record->title,

                'content' => $record->content,

                'published_at' =>
                    $record->published_at,

                'sender_name' => trim(
                    $record->sender_name . ' ' .
                    $record->sender_last_name
                ),

                'is_read' =>
                    $record->read_at !== null,

                'read_at' => $record->read_at,

            ],

        ]);
    }

    public function markRead(
        Request $request,
        string $message,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $user = $request->user();

        return DB::transaction(function () use (
            $user,
            $message,
            $access,
            $school
        ) {

            $record = $this->authorizedMessages(
                $user,
                $access,
                $school
            )

            ->where('m.id', $message)

            ->select(
                'm.id',
                'm.institution_id'
            )

            ->first();

            abort_unless(
                $record,
                404,
                'Mensaje no encontrado.'
            );

            DB::table('message_reads')

                ->insertOrIgnore([

                    'message_id' => $record->id,

                    'institution_id' =>
                        $record->institution_id,

                    'user_id' => $user->id,

                    'read_at' => now(),

                ]);

            $remaining = $this->unreadCount(
                $user,
                $access,
                $school
            );

            return response()->json([

                'success' => true,

                'message' =>
                    'Mensaje marcado como leído.',

                'message_id' => $record->id,

                'is_read' => true,

                'unread_messages' => $remaining,

            ]);
        });
    }
}
