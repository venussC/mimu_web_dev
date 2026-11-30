<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use App\Services\WebAccessService;
use App\Services\NotificationService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommunicationController extends Controller
{
    private const MODULES = [
        'avisos' => [
            'announcements',
            'announcement_recipients',
            'announcement_id',
            'message_body',
            'Avisos'
        ],

        'calendario' => [
            'events',
            'event_recipients',
            'event_id',
            'description',
            'Calendario'
        ],

        'mensajes' => [
            'messages',
            'message_recipients',
            'message_id',
            'content',
            'Mensajes'
        ],
    ];

    private function context(
        Request $request,
        TeacherDataService $data,
        string $module
    ): array {

        abort_unless(isset(self::MODULES[$module]), 404);

        $institution = $request->session()->get('institution_id');

        abort_unless($institution, 403);

        $teacher = $request->user()->id;

        [
            $table,
            $recipients,
            $foreign,
            $body,
            $label
        ] = self::MODULES[$module];

        $groups = $data->groups($teacher, $institution);

        $students = $data->students($teacher, $institution)
            ->unique('id')
            ->values();

        $timezone = DB::table('institutions')
            ->where('id', $institution)
            ->value('time_zone') ?: 'America/Panama';

        return compact(
            'module',
            'institution',
            'teacher',
            'table',
            'recipients',
            'foreign',
            'body',
            'label',
            'groups',
            'students',
            'timezone'
        );
    }

    private function own(array $c)
    {
        return DB::table($c['table'])
            ->where('institution_id', $c['institution'])
            ->where('created_by', $c['teacher']);
    }

   public function index(
    Request $request,
    TeacherDataService $data,
    string $module
) {
    $c = $this->context($request, $data, $module);

        $validatedArchive = $request->validate([
            'archive' => 'nullable|in:active,archived,all'
        ]);

        $archive = $validatedArchive['archive'] ?? 'active';

        $query = $this->own($c);

        $activeCount = (clone $query)
            ->whereNull('archived_at')->count();

        $archivedCount = (clone $query)
            ->whereNotNull('archived_at')->count();

        $totalCount = $activeCount + $archivedCount;

        if ($archive === 'active') {
            $query->whereNull('archived_at');
        } elseif ($archive === 'archived') {
            $query->whereNotNull('archived_at');
        }

        $c += compact(
            'archive',
            'activeCount',
            'archivedCount',
            'totalCount'
        );

    // Calendario mensual
    if ($module === 'calendario' && $archive === 'archived') {

            $archivedEvents = (clone $query)
                ->orderByDesc('archived_at')
                ->paginate(20)
                ->withQueryString();

            $c['archivedEvents'] = $archivedEvents;
        }

        if ($module === 'calendario') {

        $today = Carbon::now($c['timezone']);

        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'day' => 'nullable|date_format:Y-m-d'
        ]);

        $month = $validated['month']
            ?? $today->format('Y-m');

        $calendarDate = Carbon::createFromFormat(
            '!Y-m',
            $month,
            $c['timezone']
        )->startOfMonth();

        $monthStart = $calendarDate->copy();

        $nextMonthStart = $calendarDate
            ->copy()
            ->addMonth();

        $selectedDate = $validated['day']
            ?? (
                $month === $today->format('Y-m')
                    ? $today->format('Y-m-d')
                    : $monthStart->format('Y-m-d')
            );

        if (substr($selectedDate, 0, 7) !== $month) {
            $selectedDate = $monthStart->format('Y-m-d');
        }

        // Consultar eventos que coincidan con el mes,
        // incluyendo actividades de varios dÃ­as.

        $items = $query

            ->where(
                'starts_at',
                '<',
                $nextMonthStart->copy()->utc()
            )

            ->where(function ($query) use ($monthStart) {

                $query->where(
                    'starts_at',
                    '>=',
                    $monthStart->copy()->utc()
                )

                ->orWhere(
                    'ends_at',
                    '>=',
                    $monthStart->copy()->utc()
                );

            })

            ->orderBy('starts_at')
            ->get();

        // Organizar los eventos por fecha.

        $eventsByDate = [];

        foreach ($items as $event) {

            $start = Carbon::parse($event->starts_at)
                ->setTimezone($c['timezone'])
                ->startOfDay();

            $end = $event->ends_at

                ? Carbon::parse($event->ends_at)
                    ->setTimezone($c['timezone'])
                    ->startOfDay()

                : $start->copy();

            $current = $start->lt($monthStart)
                ? $monthStart->copy()
                : $start->copy();

            while (
                $current->lte($end) &&
                $current->lt($nextMonthStart)
            ) {

                $dateKey = $current->format('Y-m-d');

                $eventsByDate[$dateKey][] = $event;

                $current->addDay();

            }

        }

        return view(
            'teacher.communications.index',

            $c + compact(
                'items',
                'today',
                'calendarDate',
                'selectedDate',
                'eventsByDate'
            )
        );

    }

    // Avisos y mensajes conservan su funcionamiento.

    $items = $query
        ->orderByDesc('created_at')
        ->paginate(20)->withQueryString();

    return view(
        'teacher.communications.index',
        $c + compact('items')
    );
}

    public function create(
        Request $request,
        TeacherDataService $data,
        string $module
    ) {
        return view(
            'teacher.communications.form',
            $this->context($request, $data, $module) + [
                'item' => null,
                'selected' => []
            ]
        );
    }

    public function edit(
        Request $request,
        TeacherDataService $data,
        string $module,
        string $id
    ) {
        $c = $this->context($request, $data, $module);

        $item = $this->own($c)
            ->where('id', $id)
            ->first();

        abort_unless($item, 404);

        abort_unless(
            $item->publication_status === 'DRAFT',
            403
        );

        $selected = DB::table($c['recipients'])
            ->where('institution_id', $c['institution'])
            ->where($c['foreign'], $id)
            ->get()
            ->map(fn ($r) =>
                $r->recipient_type . ':' .
                ($r->group_id ?? $r->student_id)
            )
            ->all();

        return view(
            'teacher.communications.form',
            $c + compact('item', 'selected')
        );
    }

    public function store(
        Request $request,
        TeacherDataService $data,
        string $module
    ) {
        return $this->save(
            $request,
            $data,
            $module,
            null
        );
    }

    public function update(
        Request $request,
        TeacherDataService $data,
        string $module,
        string $id
    ) {
        return $this->save(
            $request,
            $data,
            $module,
            $id
        );
    }

    private function save(
        Request $request,
        TeacherDataService $data,
        string $module,
        ?string $id
    ) {
        $c = $this->context($request, $data, $module);

        $allowed = $c['groups']
            ->map(fn ($g) => 'GROUP:' . $g->id)
            ->merge(
                $c['students']
                    ->map(fn ($s) => 'STUDENT:' . $s->id)
            )
            ->all();

        $rules = [
            'title' => 'required|string|max:200',

            'body' => 'required|string|max:10000',

            'targets' => 'required|array|min:1',

            'targets.*' => [
                'required',
                'distinct',
                Rule::in($allowed)
            ],

            'action' => 'required|in:draft,publish'
        ];

        if ($module === 'calendario') {

            $rules += [
                'event_type' =>
                    'required|in:MEETING,ACTIVITY,REMINDER,SUBMISSION',

                'starts_at' =>
                    'required|date_format:Y-m-d\TH:i',

                'ends_at' =>
                    'nullable|date_format:Y-m-d\TH:i|after_or_equal:starts_at',

                'location' =>
                    'nullable|string|max:250'
            ];
        }

        $v = $request->validate($rules);

        DB::transaction(function () use (
            $c,
            $v,
            $id,
            $module,
            $request,
            $data
        ) {

            $user = User::where('id', $c['teacher'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                app(WebAccessService::class)
                    ->institutions($user, 'TEACHER')
                    ->contains('id', $c['institution']),
                403
            );

            $fresh = $this->context(
                $request,
                $data,
                $module
            );

            $allowed = $fresh['groups']
                ->map(fn ($g) => 'GROUP:' . $g->id)
                ->merge(
                    $fresh['students']
                        ->map(fn ($s) => 'STUDENT:' . $s->id)
                )
                ->all();

            if (array_diff($v['targets'], $allowed)) {

                throw ValidationException::withMessages([
                    'targets' =>
                        'Los destinatarios ya no estÃ¡n asignados.'
                ]);
            }

            $key = $id ?? (string) Str::uuid();

            if ($id) {

                $old = $this->own($c)
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                abort_unless($old, 404);

                abort_unless(
                    $old->publication_status === 'DRAFT',
                    403
                );
            }

            $publish = $v['action'] === 'publish';

            $values = [
                'title' => $v['title'],

                $c['body'] => $v['body'],

                'publication_status' =>
                    $publish ? 'PUBLISHED' : 'DRAFT',

                'publish_at' => null,

                'updated_at' => now()
            ];

            if ($module === 'calendario') {

                $values += [

                    'event_type' => $v['event_type'],

                    'starts_at' => Carbon::parse(
                        $v['starts_at'],
                        $c['timezone']
                    )->utc(),

                    'ends_at' => empty($v['ends_at'])
                        ? null
                        : Carbon::parse(
                            $v['ends_at'],
                            $c['timezone']
                        )->utc(),

                    'location' => $v['location'] ?? null
                ];

            } else {

                $values['published_at'] =
                    $publish ? now() : null;
            }

            if ($id) {

                $this->own($c)
                    ->where('id', $id)
                    ->update($values);

            } else {

                DB::table($c['table'])->insert(
                    $values + [
                        'id' => $key,
                        'institution_id' => $c['institution'],
                        'created_by' => $c['teacher'],
                        'created_at' => now()
                    ]
                );
            }

            DB::table($c['recipients'])
                ->where('institution_id', $c['institution'])
                ->where($c['foreign'], $key)
                ->delete();

            foreach ($v['targets'] as $target) {

                [$type, $targetId] = explode(
                    ':',
                    $target,
                    2
                );

                DB::table($c['recipients'])->insert([

                    'id' => (string) Str::uuid(),

                    'institution_id' => $c['institution'],

                    $c['foreign'] => $key,

                    'recipient_type' => $type,

                    'group_id' => $type === 'GROUP'
                        ? $targetId
                        : null,

                    'student_id' => $type === 'STUDENT'
                        ? $targetId
                        : null,

                    'user_id' => null
                ]);
            }
            if ($publish) {
                app(NotificationService::class)->communication(
                    $c['institution'],
                    $module,
                    $key
                );
            }

        });

        return redirect()
            ->route(
                'teacher.communications.index',
                ['module' => $module]
            )
            ->with(
                'status',
                $v['action'] === 'publish'
                    ? 'Publicado correctamente.'
                    : 'Borrador guardado correctamente.'
            );
    }
}