<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WebAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContentArchiveController extends Controller
{
    private const MODULES = [
        'avisos' => [
            'announcements',
            'announcement_recipients',
            'announcement_id'
        ],

        'mensajes' => [
            'messages',
            'message_recipients',
            'message_id'
        ],

        'calendario' => [
            'events',
            'event_recipients',
            'event_id'
        ]
    ];

    public function teacher(
        Request $request,
        string $module,
        string $id
    ) {
        return $this->manage(
            $request,
            $module,
            $id,
            'TEACHER',
            'teacher'
        );
    }

    public function admin(
        Request $request,
        string $module,
        string $id
    ) {
        return $this->manage(
            $request,
            $module,
            $id,
            'SCHOOL_ADMIN',
            'admin'
        );
    }

    private function manage(
        Request $request,
        string $module,
        string $id,
        string $role,
        string $panel
    ) {
        abort_unless(
            isset(self::MODULES[$module]),
            404
        );

        abort_unless(Str::isUuid($id), 404);

        $validated = $request->validate([
            'action' => 'required|in:archive,restore,cancel,delete'
        ]);

        $action = $validated['action'];

        $institution = $request->session()
            ->get('institution_id');

        abort_unless($institution, 403);

        [$table, $recipients, $foreign] =
            self::MODULES[$module];

        DB::transaction(function () use (
            $request,
            $institution,
            $role,
            $table,
            $recipients,
            $foreign,
            $id,
            $action
        ) {

            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                app(WebAccessService::class)
                    ->institutions($user, $role)
                    ->contains('id', $institution),
                403
            );

            $query = DB::table($table)
                ->where('institution_id', $institution)
                ->where('id', $id);

            // El docente solo gestiona publicaciones propias.
            if ($role === 'TEACHER') {
                $query->where('created_by', $user->id);
            }

            $item = (clone $query)
                ->lockForUpdate()
                ->first();

            abort_unless($item, 404);

            switch ($action) {

                case 'archive':

                    abort_unless(
                        in_array(
                            $item->publication_status,
                            ['PUBLISHED', 'CLOSED', 'CANCELLED'],
                            true
                        ),
                        409,
                        'Esta publicación no puede archivarse.'
                    );

                    if (!$item->archived_at) {

                        $query->update([
                            'archived_at' => now(),
                            'updated_at' => now()
                        ]);
                    }

                    break;

                case 'restore':

                    $query->update([
                        'archived_at' => null,
                        'updated_at' => now()
                    ]);

                    break;

                case 'cancel':

                    abort_unless(
                        in_array(
                            $item->publication_status,
                            ['PUBLISHED', 'SCHEDULED'],
                            true
                        ),
                        409,
                        'Esta publicación no puede retirarse.'
                    );

                    $query->update([
                        'publication_status' => 'CANCELLED',
                        'updated_at' => now()
                    ]);

                    break;

                case 'delete':

                    abort_unless(
                        $item->publication_status === 'DRAFT'
                        && empty($item->published_at),
                        409,
                        'Solo se pueden eliminar borradores.'
                    );

                    DB::table($recipients)
                        ->where('institution_id', $institution)
                        ->where($foreign, $id)
                        ->delete();

                    $query->delete();

                    break;
            }
        });

        $message = match ($action) {
            'archive' => 'Publicación archivada correctamente.',
            'restore' => 'Publicación restaurada correctamente.',
            'cancel' => 'Publicación retirada correctamente.',
            'delete' => 'Borrador eliminado correctamente.'
        };

        return redirect()
            ->route(
                $panel . '.communications.index',
                ['module' => $module]
            )
            ->with('status', $message);
    }
}