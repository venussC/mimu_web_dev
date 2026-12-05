<style>

    .mimu-archive-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin: 24px 0;
    }

    .mimu-filter {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 11px 18px;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        background: #FFFFFF;
        color: #14243E;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        transition: .2s;
    }

    .mimu-filter:hover {
        background: #FCE9DA;
    }

    .mimu-filter.selected {
        background: #14243E;
        border-color: #14243E;
        color: #FFFFFF;
    }

    .mimu-filter-count {
        background: rgba(150,150,150,.15);
        padding: 3px 8px;
        border-radius: 8px;
        font-size: 12px;
    }

    .mimu-archive-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 18px;
        padding-top: 15px;
        border-top: 1px solid #EEF0F2;
    }

    .mimu-archive-actions form {
        margin: 0;
    }

    .mimu-action {
        border: none;
        border-radius: 9px;
        padding: 10px 15px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s;
    }

    .mimu-action:hover {
        filter: brightness(.95);
    }

    .mimu-action.archive {
        background: #FCE9DA;
        color: #98512E;
    }

    .mimu-action.restore {
        background: #E1F2E8;
        color: #286447;
    }

    .mimu-action.danger {
        background: #FCE8E8;
        color: #A83D3D;
    }

    .mimu-archive-label {
        background: #EEF0F4;
        color: #64748B;
        border-radius: 8px;
        padding: 7px 10px;
        font-size: 12px;
        font-weight: 700;
    }

    .mimu-archive-help {
        color: #687386;
        font-size: 13px;
        margin-bottom: 20px;
    }

</style>

<div class="mimu-archive-filters">

    @foreach([
        'active' => ['Activos', $activeCount ?? 0],
        'archived' => ['Archivados', $archivedCount ?? 0],
        'all' => ['Todos', $totalCount ?? 0]
    ] as $key => $filter)

        <a class="mimu-filter {{ ($archive ?? 'active') === $key ? 'selected' : '' }}"

           href="{{ route(
               'admin.communications.index',
               array_merge(
                   ['module' => $module],
                   request()->only(['month', 'day', 'date', 'search', 'origin', 'status']),
                   ['archive' => $key]
               )
           ) }}">

            {{ $filter[0] }}

            <span class="mimu-filter-count">
                {{ $filter[1] }}
            </span>

        </a>

    @endforeach

</div>

<p class="mimu-archive-help">

    @if(($archive ?? 'active') === 'archived')

        Consulta y restaura tus publicaciones archivadas.

    @elseif(($archive ?? 'active') === 'all')

        Consulta todas tus publicaciones y su historial.

    @else

        Gestiona tus publicaciones no archivadas.

    @endif

</p>