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
    // ========================================
    // MENSAJES AUTORIZADOS
    // ========================================

    private function authorizedMessages(
        User $user,
        StudentAccessService $access,
        SchoolDataService $school,
        ?string $studentId = null
    ) {

        if ($studentId) {

            $students = collect([
                $access->find($user, $studentId)
            ]);

        } else {

            $students = $access->query($user)
                ->distinct()
                ->get();
        }

        return DB::table('messages as m')

            ->where(function ($q) use (
                $user,
                $students,
                $school
            ) {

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
    }

    // ========================================
    // CONSULTA CON ESTADO PERSONAL
    // ========================================

    private function messageDetails(
        $query,
        User $user
    ) {

        return $query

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
                    )->on(
                        'mr.institution_id',
                        '=',
                        'm.institution_id'
                    )->where(
                        'mr.user_id',
                        '=',
                        $user->id
                    );
                }
            )

            ->leftJoin(
                'message_archives as ma',
                function ($join) use ($user) {

                    $join->on(
                        'ma.message_id',
                        '=',
                        'm.id'
                    )->on(
                        'ma.institution_id',
                        '=',
                        'm.institution_id'
                    )->where(
                        'ma.user_id',
                        '=',
                        $user->id
                    );
                }
            );
    }

    // ========================================
    // CAMPOS DE RESPUESTA
    // ========================================

    private function messageColumns(): array
    {
        return [

            'm.id',
            'm.institution_id',
            'm.title',
            'm.content',
            'm.published_at',
            'u.name as sender_name',
            'u.last_name as sender_last_name',
            'mr.read_at',
            'ma.archived_at',

        ];
    }

    private function formatMessage($message): array
    {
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

            'is_archived' =>
                $message->archived_at !== null,

            'archived_at' =>
                $message->archived_at,

        ];
    }

    // ========================================
    // CONTADOR DE MENSAJES SIN LEER
    // ========================================

    private function unreadCount(
        User $user,
        StudentAccessService $access,
        SchoolDataService $school,
        ?string $studentId = null
    ): int {

        return $this->messageDetails(

            $this->authorizedMessages(
                $user,
                $access,
                $school,
                $studentId
            ),

            $user

        )

        ->whereNull('mr.read_at')

        ->whereNull('ma.archived_at')

        ->count();
    }

    // ========================================
    // LISTADO DE MENSAJES
    // ========================================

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

            'view' => [
                'nullable',
                'in:ACTIVE,ARCHIVED,ALL'
            ],

        ]);

        $user = $request->user();

        $studentId =
            $validated['student_id'] ?? null;

        $view =
            $validated['view'] ?? 'ACTIVE';

        $status =
            $validated['status'] ?? null;

        $base = $this->messageDetails(

            $this->authorizedMessages(
                $user,
                $access,
                $school,
                $studentId
            ),

            $user

        );

        // Contadores generales.

        $active = (clone $base)
            ->whereNull('ma.archived_at')
            ->count();

        $archived = (clone $base)
            ->whereNotNull('ma.archived_at')
            ->count();

        $unread = (clone $base)
            ->whereNull('ma.archived_at')
            ->whereNull('mr.read_at')
            ->count();

        $query = clone $base;

        // Filtro de archivado personal.

        if ($view === 'ACTIVE') {

            $query->whereNull(
                'ma.archived_at'
            );

        } elseif ($view === 'ARCHIVED') {

            $query->whereNotNull(
                'ma.archived_at'
            );
        }

        // Filtro de lectura.

        if ($status === 'READ') {

            $query->whereNotNull(
                'mr.read_at'
            );

        } elseif ($status === 'UNREAD') {

            $query->whereNull(
                'mr.read_at'
            );
        }

        $messages = $query

            ->select($this->messageColumns())

            ->orderByDesc('m.published_at')

            ->orderBy('m.id')

            ->get()

            ->map(function ($message) {

                return $this->formatMessage(
                    $message
                );
            });

        return response()->json([

            'success' => true,

            'student_id' => $studentId,

            'view' => $view,

            'total' => $messages->count(),

            'unread_messages' => $unread,

            'counters' => [

                'active' => $active,

                'archived' => $archived,

                'total' => $active + $archived,

                'unread' => $unread,

            ],

            'messages' => $messages,

        ]);
    }

    // ========================================
    // DETALLE DE MENSAJE
    // ========================================

    public function show(
        Request $request,
        string $message,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $user = $request->user();

        $record = $this->messageDetails(

            $this->authorizedMessages(
                $user,
                $access,
                $school
            ),

            $user

        )

        ->where('m.id', $message)

        ->select($this->messageColumns())

        ->first();

        abort_unless(
            $record,
            404,
            'Mensaje no encontrado.'
        );

        return response()->json([

            'success' => true,

            'message' =>
                $this->formatMessage($record),

        ]);
    }

    // ========================================
    // MARCAR MENSAJE COMO LEÍDO
    // ========================================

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

            return response()->json([

                'success' => true,

                'message' =>
                    'Mensaje marcado como leído.',

                'message_id' => $record->id,

                'is_read' => true,

                'unread_messages' =>
                    $this->unreadCount(
                        $user,
                        $access,
                        $school
                    ),

            ]);
        });
    }

    // ========================================
    // ARCHIVAR MENSAJE PERSONAL
    // ========================================

    public function archive(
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

            DB::table('message_archives')

                ->insertOrIgnore([

                    'message_id' => $record->id,

                    'institution_id' =>
                        $record->institution_id,

                    'user_id' => $user->id,

                    'archived_at' => now(),

                ]);

            return response()->json([

                'success' => true,

                'message' =>
                    'Mensaje archivado correctamente.',

                'message_id' => $record->id,

                'is_archived' => true,

                'unread_messages' =>
                    $this->unreadCount(
                        $user,
                        $access,
                        $school
                    ),

            ]);
        });
    }

    // ========================================
    // RESTAURAR MENSAJE PERSONAL
    // ========================================

    public function restore(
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

            DB::table('message_archives')

                ->where(
                    'message_id',
                    $record->id
                )

                ->where(
                    'institution_id',
                    $record->institution_id
                )

                ->where(
                    'user_id',
                    $user->id
                )

                ->delete();

            return response()->json([

                'success' => true,

                'message' =>
                    'Mensaje restaurado correctamente.',

                'message_id' => $record->id,

                'is_archived' => false,

                'unread_messages' =>
                    $this->unreadCount(
                        $user,
                        $access,
                        $school
                    ),

            ]);
        });
    }
}