<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountAccessService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    // ========================================
    // LISTADO DE NOTIFICACIONES
    // ========================================

    public function index(
        Request $request,
        AccountAccessService $access,
        NotificationService $notifications
    ) {

        $validated = $request->validate([

            'status' => [
                'nullable',
                'in:READ,UNREAD'
            ],

            'institution_id' => [
                'nullable',
                'uuid'
            ],

        ]);

        $user = $request->user();

        $query = $notifications
            ->authorizedNotifications($user);

        $institutionId =
            $validated['institution_id'] ?? null;

        if ($institutionId) {

            abort_unless(
                $access->activeInstitutionIds($user)
                    ->contains($institutionId),
                404,
                'Institución no autorizada.'
            );

            $query->where(function ($q) use (
                $institutionId
            ) {

                $q->where(
                    'institution_id',
                    $institutionId
                )

                ->orWhereNull('institution_id');
            });
        }

        $unread = (clone $query)

            ->whereNull('read_at')

            ->count();

        $status = $validated['status'] ?? null;

        if ($status === 'READ') {

            $query->whereNotNull('read_at');

        } elseif ($status === 'UNREAD') {

            $query->whereNull('read_at');
        }

        $records = $query

            ->select(
                'id',
                'institution_id',
                'notification_type',
                'title',
                'body',
                'entity_type',
                'entity_id',
                'created_at',
                'read_at'
            )

            ->orderByDesc('created_at')

            ->orderByDesc('id')

            ->get()

            ->map(function ($notification) {

                return [

                    'id' => $notification->id,

                    'institution_id' =>
                        $notification->institution_id,

                    'type' =>
                        $notification->notification_type,

                    'title' => $notification->title,

                    'body' => $notification->body,

                    'entity_type' =>
                        $notification->entity_type,

                    'entity_id' =>
                        $notification->entity_id,

                    'created_at' =>
                        $notification->created_at,

                    'is_read' =>
                        $notification->read_at !== null,

                    'read_at' =>
                        $notification->read_at,

                ];
            });

        return response()->json([

            'success' => true,

            'total' => $records->count(),

            'unread_notifications' => $unread,

            'notifications' => $records,

        ]);
    }

    // ========================================
    // MARCAR UNA NOTIFICACION COMO LEIDA
    // ========================================

    public function markRead(
        Request $request,
        string $notification,
        NotificationService $notifications
    ) {

        $user = $request->user();

        return DB::transaction(function () use (
            $user,
            $notification,
            $notifications
        ) {

            $record = $notifications

                ->authorizedNotifications($user)

                ->where('id', $notification)

                ->lockForUpdate()

                ->first();

            abort_unless(
                $record,
                404,
                'Notificación no encontrada.'
            );

            if ($record->read_at === null) {

                $updated = $notifications

                    ->authorizedNotifications($user)

                    ->where('id', $record->id)

                    ->whereNull('read_at')

                    ->update([

                        'read_at' => now(),

                    ]);

                abort_unless(
                    $updated === 1,
                    404,
                    'Notificación no disponible.'
                );
            }

            return response()->json([

                'success' => true,

                'message' =>
                    'Notificación marcada como leída.',

                'notification_id' => $record->id,

                'is_read' => true,

                'unread_notifications' =>
                    $notifications->unreadCount($user),

            ]);
        });
    }

    // ========================================
    // MARCAR TODAS COMO LEIDAS
    // ========================================

    public function markAllRead(
        Request $request,
        NotificationService $notifications
    ) {

        $user = $request->user();

        $updated = $notifications

            ->authorizedNotifications($user)

            ->whereNull('read_at')

            ->update([

                'read_at' => now(),

            ]);

        return response()->json([

            'success' => true,

            'message' =>
                'Notificaciones marcadas como leídas.',

            'updated' => $updated,

            'unread_notifications' =>
                $notifications->unreadCount($user),

        ]);
    }

    // RETIRAR UNA NOTIFICACION PERSONAL

    public function dismiss(
        Request $request,
        string $notification,
        NotificationService $notifications
    ) {

        $user = $request->user();

        return DB::transaction(function () use (
            $user,
            $notification,
            $notifications
        ) {

            $record = $notifications
                ->authorizedNotifications($user)
                ->where('id', $notification)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $record,
                404,
                'Notificacion no encontrada.'
            );

            $notifications
                ->authorizedNotifications($user)
                ->where('id', $notification)
                ->update([
                    'dismissed_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Notificacion retirada.',
                'notification_id' => $record->id,
                'is_dismissed' => true,
                'unread_notifications' =>
                    $notifications->unreadCount($user),
            ]);
        });
    }

    // LIMPIAR TODAS LAS NOTIFICACIONES PERSONALES

    public function dismissAll(
        Request $request,
        NotificationService $notifications
    ) {

        $user = $request->user();

        $updated = $notifications
            ->authorizedNotifications($user)
            ->update([
                'dismissed_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Bandeja de notificaciones limpiada.',
            'updated' => $updated,
            'unread_notifications' =>
                $notifications->unreadCount($user),
        ]);
    }

}