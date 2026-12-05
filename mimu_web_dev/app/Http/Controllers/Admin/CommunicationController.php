<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WebAccessService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CommunicationController extends Controller
{
    private const MODULES = [
        'avisos' => [
            'table' => 'announcements',
            'recipients' => 'announcement_recipients',
            'foreign' => 'announcement_id',
            'body' => 'message_body',
            'title' => 'Avisos',
            'singular' => 'aviso',
        ],

        'calendario' => [
            'table' => 'events',
            'recipients' => 'event_recipients',
            'foreign' => 'event_id',
            'body' => 'description',
            'title' => 'Calendario',
            'singular' => 'evento',
        ],

        'mensajes' => [
            'table' => 'messages',
            'recipients' => 'message_recipients',
            'foreign' => 'message_id',
            'body' => 'content',
            'title' => 'Mensajes',
            'singular' => 'mensaje',
        ],
    ];

    private function context(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);

        $institutionId = $request->session()->get('institution_id');

        abort_unless($institutionId, 403);

        $config = self::MODULES[$module];

        $userId = $request->user()->id;

        $timezone = DB::table('institutions')
            ->where('id', $institutionId)
            ->value('time_zone') ?? 'America/Panama';

        $today = Carbon::now($timezone)->toDateString();

        $groups = DB::table('groups as g')

            ->join('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on('gl.institution_id', '=', 'g.institution_id');
            })

            ->join('academic_periods as ap', function ($join) {
                $join->on('ap.id', '=', 'g.academic_period_id')
                    ->on('ap.institution_id', '=', 'g.institution_id');
            })

            ->where('g.institution_id', $institutionId)
            ->where('g.status', 'ACTIVE')
            ->where('ap.status', 'ACTIVE')
            ->whereDate('ap.start_date', '<=', $today)
            ->whereDate('ap.end_date', '>=', $today)

            ->select(
                'g.id',
                'g.name',
                'gl.name as grade_name'
            )

            ->orderBy('gl.sort_order')
            ->orderBy('g.name')
            ->get();

        $students = DB::table('students as s')

            ->join('enrollments as e', function ($join) {
                $join->on('e.student_id', '=', 's.id')
                    ->on('e.institution_id', '=', 's.institution_id');
            })

            ->where('s.institution_id', $institutionId)
            ->where('s.status', 'ACTIVE')
            ->where('e.status', 'ACTIVE')
            ->whereIn('e.group_id', $groups->pluck('id'))
            ->whereDate('e.start_date', '<=', $today)

            ->where(function ($query) use ($today) {
                $query->whereNull('e.end_date')
                    ->orWhereDate('e.end_date', '>=', $today);
            })

            ->select(
                's.id',
                's.name',
                's.last_name',
                'e.group_id'
            )

            ->distinct()
            ->orderBy('s.name')
            ->get();

        return compact(
            'module',
            'config',
            'institutionId',
            'userId',
            'timezone',
            'today',
            'groups',
            'students'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Listado institucional
    |--------------------------------------------------------------------------
    */

    public function index(Request $request, string $module)
    {
        $c = $this->context($request, $module);

        $request->validate([
            'archive' => ['nullable', Rule::in(['active', 'archived', 'all'])],
            'search' => ['nullable', 'string', 'max:100'],
            'origin' => ['nullable', Rule::in(['own', 'others'])],
            'status' => [
                'nullable',
                Rule::in([
                    'DRAFT',
                    'PUBLISHED',
                    'SCHEDULED',
                    'CLOSED',
                    'CANCELLED'
                ])
            ],
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $config = $c['config'];

        $query = DB::table($config['table'] . ' as a')

            ->leftJoin('users as u', 'u.id', '=', 'a.created_by')

            ->where('a.institution_id', $c['institutionId'])

            ->select(
                'a.*',
                'u.name as author_name',
                'u.last_name as author_last_name'
            );

        $search = trim($request->input('search') ?? '');

        $origin = $request->input('origin');

        $status = $request->input('status');

        if ($search !== '') {
            $query->where(function ($q) use ($search, $config) {

                $q->where('a.title', 'ilike', '%' . $search . '%')

                    ->orWhere(
                        'a.' . $config['body'],
                        'ilike',
                        '%' . $search . '%'
                    );
            });
        }

        if ($origin === 'own') {
            $query->where('a.created_by', $c['userId']);
        }

        if ($origin === 'others') {
            $query->where('a.created_by', '!=', $c['userId']);
        }

        if ($status) {
            $query->where('a.publication_status', $status);
        }

        $archive = $request->input('archive') ?? 'active';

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

        $c += compact(
            'archive',
            'activeCount',
            'archivedCount',
            'totalCount'
        );

        $total = (clone $query)->count();

        $published = (clone $query)
            ->where('a.publication_status', 'PUBLISHED')
            ->count();

        $drafts = (clone $query)
            ->where('a.publication_status', 'DRAFT')
            ->count();

        $calendarDays = collect();
        $selectedEvents = collect();
        $month = null;
        $selectedDate = null;
        $previousMonth = null;
        $nextMonth = null;
        $monthTitle = null;

        /*
        |--------------------------------------------------------------------------
        | Calendario mensual
        |--------------------------------------------------------------------------
        */

        if ($module === 'calendario' && $archive === 'archived') {

            $archivedEvents = (clone $query)
                ->orderByDesc('a.archived_at')
                ->paginate(20)
                ->withQueryString();

            $c['archivedEvents'] = $archivedEvents;
        }

        if ($module === 'calendario') {

            $month = $request->input('month')
                ?: Carbon::now($c['timezone'])->format('Y-m');

            $monthStart = Carbon::parse(
                $month . '-01',
                $c['timezone']
            )->startOfMonth();

            $monthEnd = $monthStart->copy()->endOfMonth();

            $selectedDate = $request->input('date')
                ?: (
                    $month === substr($c['today'], 0, 7)
                    ? $c['today']
                    : $monthStart->toDateString()
                );

            if (substr($selectedDate, 0, 7) !== $month) {
                $selectedDate = $monthStart->toDateString();
            }

            $previousMonth = $monthStart
                ->copy()->subMonth()->format('Y-m');

            $nextMonth = $monthStart
                ->copy()->addMonth()->format('Y-m');

            $monthTitle = ucfirst(
                $monthStart->copy()
                    ->locale('es')
                    ->translatedFormat('F Y')
            );

            $items = $query

                ->where(
                    'a.starts_at',
                    '<=',
                    $monthEnd->copy()->utc()
                )

                ->where(function ($q) use ($monthStart) {

                    $q->where(
                        'a.ends_at',
                        '>=',
                        $monthStart->copy()->utc()
                    )

                    ->orWhere(function ($q) use ($monthStart) {

                        $q->whereNull('a.ends_at')

                            ->where(
                                'a.starts_at',
                                '>=',
                                $monthStart->copy()->utc()
                            );
                    });
                })

                ->orderBy('a.starts_at')
                ->get();

            $gridStart = $monthStart
                ->copy()->startOfWeek(Carbon::MONDAY);

            $gridEnd = $monthEnd
                ->copy()->endOfWeek(Carbon::SUNDAY);

            $cursor = $gridStart->copy();

            while ($cursor->lte($gridEnd)) {

                $day = $cursor->toDateString();

                $dayEvents = $items->filter(
                    function ($event) use ($day, $c) {

                        $start = Carbon::parse($event->starts_at)
                            ->setTimezone($c['timezone'])
                            ->toDateString();

                        $end = Carbon::parse(
                            $event->ends_at ?: $event->starts_at
                        )
                            ->setTimezone($c['timezone'])
                            ->toDateString();

                        return $day >= $start && $day <= $end;
                    }
                )->values();

                $calendarDays->push([
                    'date' => $day,
                    'number' => $cursor->day,
                    'current_month' => $cursor->format('Y-m') === $month,
                    'events' => $dayEvents,
                ]);

                if ($day === $selectedDate) {
                    $selectedEvents = $dayEvents;
                }

                $cursor->addDay();
            }

        } else {

            $items = $query
                ->orderByDesc('a.created_at')
                ->paginate(15)
                ->withQueryString();
        }

        /*
        |--------------------------------------------------------------------------
        | Destinatarios
        |--------------------------------------------------------------------------
        */

        $itemIds = $items->pluck('id');

        $audiences = DB::table($config['recipients'] . ' as r')

            ->leftJoin('groups as g', function ($join) {
                $join->on('g.id', '=', 'r.group_id')
                    ->on('g.institution_id', '=', 'r.institution_id');
            })

            ->leftJoin('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on('gl.institution_id', '=', 'g.institution_id');
            })

            ->leftJoin('students as s', function ($join) {
                $join->on('s.id', '=', 'r.student_id')
                    ->on('s.institution_id', '=', 'r.institution_id');
            })

            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')

            ->where('r.institution_id', $c['institutionId'])
            ->whereIn('r.' . $config['foreign'], $itemIds)

            ->select(
                'r.' . $config['foreign'] . ' as item_id',
                'r.recipient_type',
                'g.name as group_name',
                'gl.name as grade_name',
                's.name as student_name',
                's.last_name as student_last_name',
                'u.name as user_name',
                'u.last_name as user_last_name'
            )

            ->get()
            ->groupBy('item_id')

            ->map(function ($rows) {

                return $rows->map(function ($row) {

                    return match ($row->recipient_type) {

                        'INSTITUTION' => 'Toda la institución',

                        'GROUP' => trim(
                            $row->grade_name . ' ' . $row->group_name
                        ),

                        'STUDENT' => trim(
                            $row->student_name . ' ' . $row->student_last_name
                        ),

                        'USER' => trim(
                            $row->user_name . ' ' . $row->user_last_name
                        ),

                        default => 'Destinatario',
                    };

                })->unique()->implode(', ');
            });

        return view(
            'admin.communications.index',
            array_merge(
                $c,
                compact(
                    'items',
                    'audiences',
                    'total',
                    'published',
                    'drafts',
                    'search',
                    'origin',
                    'status',
                    'calendarDays',
                    'selectedEvents',
                    'month',
                    'selectedDate',
                    'previousMonth',
                    'nextMonth',
                    'monthTitle'
                )
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Crear comunicación
    |--------------------------------------------------------------------------
    */

    public function create(Request $request, string $module)
    {
        $c = $this->context($request, $module);

        $item = null;

        $selected = ['INSTITUTION'];

        return view(
            'admin.communications.form',
            array_merge($c, compact('item', 'selected'))
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Editar borradores propios
    |--------------------------------------------------------------------------
    */

    public function edit(
        Request $request,
        string $module,
        string $id
    ) {
        $c = $this->context($request, $module);

        $config = $c['config'];

        $item = DB::table($config['table'])
            ->where('institution_id', $c['institutionId'])
            ->where('created_by', $c['userId'])
            ->where('id', $id)
            ->where('publication_status', 'DRAFT')
            ->first();

        abort_unless($item, 404);

        $selected = DB::table($config['recipients'])

            ->where('institution_id', $c['institutionId'])
            ->where($config['foreign'], $id)

            ->get()

            ->map(function ($row) {

                return match ($row->recipient_type) {

                    'INSTITUTION' => 'INSTITUTION',

                    'GROUP' => 'GROUP:' . $row->group_id,

                    'STUDENT' => 'STUDENT:' . $row->student_id,

                    default => '',
                };
            })

            ->filter()
            ->values()
            ->all();

        return view(
            'admin.communications.form',
            array_merge($c, compact('item', 'selected'))
        );
    }

    public function store(Request $request, string $module)
    {
        return $this->save($request, $module);
    }

    public function update(
        Request $request,
        string $module,
        string $id
    ) {
        return $this->save($request, $module, $id);
    }

    /*
    |--------------------------------------------------------------------------
    | Destinatarios autorizados
    |--------------------------------------------------------------------------
    */

    private function allowedTargets(array $c): array
    {
        return collect(['INSTITUTION'])

            ->merge(
                $c['groups']->map(
                    fn ($group) => 'GROUP:' . $group->id
                )
            )

            ->merge(
                $c['students']->map(
                    fn ($student) => 'STUDENT:' . $student->id
                )
            )

            ->unique()
            ->values()
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Guardar y publicar
    |--------------------------------------------------------------------------
    */

    private function save(
        Request $request,
        string $module,
        ?string $id = null
    ) {
        $c = $this->context($request, $module);

        $config = $c['config'];

        $rules = [
            'title' => ['required', 'string', 'max:200'],

            'body' => ['required', 'string', 'max:10000'],

            'targets' => ['required', 'array', 'min:1'],

            'targets.*' => [
                'required',
                'distinct',
                Rule::in($this->allowedTargets($c))
            ],

            'action' => [
                'required',
                Rule::in(['draft', 'publish'])
            ],
        ];

        if ($module === 'calendario') {

            $rules['event_type'] = [
                'required',
                Rule::in([
                    'MEETING',
                    'ACTIVITY',
                    'REMINDER',
                    'SUBMISSION'
                ])
            ];

            $rules['starts_at'] = [
                'required',
                'date_format:Y-m-d\TH:i'
            ];

            $rules['ends_at'] = [
                'nullable',
                'date_format:Y-m-d\TH:i',
                'after_or_equal:starts_at'
            ];

            $rules['location'] = [
                'nullable',
                'string',
                'max:250'
            ];
        }

        $data = $request->validate($rules);

        $publish = $data['action'] === 'publish';

        DB::transaction(function () use (
            $request,
            $module,
            $id,
            $c,
            $config,
            $data,
            $publish
        ) {

            $user = User::query()
                ->whereKey($c['userId'])
                ->lockForUpdate()
                ->firstOrFail();

            $institutions = app(WebAccessService::class)
                ->institutions($user, 'SCHOOL_ADMIN');

            abort_unless(
                $institutions->contains('id', $c['institutionId']),
                403
            );

            $fresh = $this->context($request, $module);

            $targets = $data['targets'];

            foreach ($targets as $target) {

                abort_unless(
                    in_array(
                        $target,
                        $this->allowedTargets($fresh),
                        true
                    ),
                    403
                );
            }

            if (in_array('INSTITUTION', $targets, true)) {
                $targets = ['INSTITUTION'];
            }

            $itemId = $id ?: (string) Str::uuid();

            if ($id) {

                $existing = DB::table($config['table'])

                    ->where('institution_id', $c['institutionId'])
                    ->where('created_by', $c['userId'])
                    ->where('id', $id)
                    ->where('publication_status', 'DRAFT')
                    ->lockForUpdate()
                    ->first();

                abort_unless($existing, 404);
            }

            $values = [

                'title' => trim($data['title']),

                $config['body'] => trim($data['body']),

                'publication_status' => $publish
                    ? 'PUBLISHED'
                    : 'DRAFT',

                'publish_at' => null,

                'updated_at' => now(),
            ];

            if ($module === 'calendario') {

                $values['event_type'] = $data['event_type'];

                $values['starts_at'] = Carbon::parse(
                    $data['starts_at'],
                    $c['timezone']
                )->utc();

                $values['ends_at'] = !empty($data['ends_at'])

                    ? Carbon::parse(
                        $data['ends_at'],
                        $c['timezone']
                    )->utc()

                    : null;

                $values['location'] = $data['location'] ?? null;

            } else {

                $values['published_at'] = $publish
                    ? now()
                    : null;
            }

            if ($id) {

                DB::table($config['table'])

                    ->where('institution_id', $c['institutionId'])
                    ->where('id', $itemId)
                    ->update($values);

            } else {

                DB::table($config['table'])->insert(

                    array_merge($values, [

                        'id' => $itemId,

                        'institution_id' => $c['institutionId'],

                        'created_by' => $c['userId'],

                        'created_at' => now(),

                    ])
                );
            }

            DB::table($config['recipients'])

                ->where('institution_id', $c['institutionId'])
                ->where($config['foreign'], $itemId)
                ->delete();

            foreach ($targets as $target) {

                $parts = explode(':', $target, 2);

                $type = $parts[0];

                $targetId = $parts[1] ?? null;

                DB::table($config['recipients'])->insert([

                    'id' => (string) Str::uuid(),

                    'institution_id' => $c['institutionId'],

                    $config['foreign'] => $itemId,

                    'recipient_type' => $type,

                    'group_id' => $type === 'GROUP'
                        ? $targetId : null,

                    'student_id' => $type === 'STUDENT'
                        ? $targetId : null,

                    'user_id' => null,

                ]);
            }
            if ($publish) {
                app(NotificationService::class)->communication(
                    $c['institutionId'],
                    $module,
                    $itemId
                );
            }

        });

        return redirect()

            ->route('admin.communications.index', [
                'module' => $module
            ])

            ->with(
                'status',
                ucfirst($config['singular']) .
                ($publish
                    ? ' publicado correctamente.'
                    : ' guardado como borrador.')
            );
    }
}
