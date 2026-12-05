<style>

    .mimu-history-header {
        margin: 24px 0;
    }

    .mimu-history-header h2 {
        color: #14243E;
        font-size: 22px;
        margin-bottom: 8px;
    }

    .mimu-history-header p {
        color: #687386;
        font-size: 14px;
    }

    .mimu-history-grid {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(min(100%, 340px), 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }

    .mimu-history-card {
        background: #FFFFFF;
        border: 1px solid #E4E5E7;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 2px 5px rgba(0,0,0,.02);
    }

    .mimu-history-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .mimu-history-title {
        color: #14243E;
        font-size: 17px;
        font-weight: 700;
        margin: 15px 0;
    }

    .mimu-history-description {
        color: #354052;
        font-size: 14px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .mimu-history-badge {
        background: #EEF0F4;
        color: #64748B;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
    }

    .mimu-history-type {
        background: #FCE9DA;
        color: #98512E;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
    }

    .mimu-history-details {
        border-top: 1px solid #EEF0F2;
        margin-top: 18px;
        padding-top: 15px;
    }

    .mimu-history-details p {
        font-size: 13px;
        color: #687386;
        margin: 9px 0;
    }

    .mimu-history-details strong {
        color: #14243E;
    }

    .mimu-history-empty {
        background: #FFFFFF;
        border: 1px solid #E4E5E7;
        border-radius: 16px;
        padding: 55px 20px;
        text-align: center;
        color: #687386;
    }

</style>

@php

    $historyTypes = [
        'MEETING' => 'Reunión',
        'ACTIVITY' => 'Actividad',
        'REMINDER' => 'Recordatorio',
        'SUBMISSION' => 'Entrega'
    ];

    $historyStatuses = [
        'PUBLISHED' => 'Publicado',
        'DRAFT' => 'Borrador',
        'SCHEDULED' => 'Programado',
        'CLOSED' => 'Cerrado',
        'CANCELLED' => 'Cancelado'
    ];

@endphp

<div class="mimu-history-header">

    <h2>Eventos archivados</h2>

    <p>
        Consulta el historial de eventos archivados,
        independientemente de su fecha original.
    </p>

</div>

@if($archivedEvents->isEmpty())

    <div class="mimu-history-empty">

        <h3>No hay eventos archivados</h3>

        <p>
            Los eventos que archives aparecerán aquí,
            siempre que coincidan con los filtros seleccionados.
        </p>

    </div>

@else

    <div class="mimu-history-grid">

        @foreach($archivedEvents as $event)

            <article class="mimu-history-card">

                <div class="mimu-history-top">

                    <span class="mimu-history-type">

                        {{ $historyTypes[$event->event_type]
                            ?? $event->event_type }}

                    </span>

                    <span class="mimu-history-badge">
                        Archivado
                    </span>

                </div>

                <h3 class="mimu-history-title">
                    {{ $event->title }}
                </h3>

                <p class="mimu-history-description">{{ $event->description }}</p>

                <div class="mimu-history-details">

                    <p>
                        <strong>Fecha del evento:</strong>

                        {{ \Illuminate\Support\Carbon::parse(
                            $event->starts_at
                        )->setTimezone($timezone)
                         ->format('d/m/Y h:i A') }}
                    </p>

                    @if($event->ends_at)

                        <p>
                            <strong>Finalización:</strong>

                            {{ \Illuminate\Support\Carbon::parse(
                                $event->ends_at
                            )->setTimezone($timezone)
                             ->format('d/m/Y h:i A') }}
                        </p>

                    @endif

                    @if($event->location)

                        <p>
                            <strong>Lugar:</strong>
                            {{ $event->location }}
                        </p>

                    @endif

                    <p>
                        <strong>Estado original:</strong>

                        {{ $historyStatuses[$event->publication_status]
                            ?? $event->publication_status }}
                    </p>

                    @if($historyRole === 'admin')

                        <p>
                            <strong>Autor:</strong>

                            {{ $event->author_name ?? '' }}
                            {{ $event->author_last_name ?? '' }}
                        </p>

                    @endif

                    <p>
                        <strong>Archivado el:</strong>

                        {{ \Illuminate\Support\Carbon::parse(
                            $event->archived_at
                        )->setTimezone($timezone)
                         ->format('d/m/Y h:i A') }}
                    </p>

                </div>

                @if(
                    $historyRole === 'teacher' ||
                    $event->created_by === ($userId ?? null)
                )

                    <div class="mimu-archive-actions">

                        <form method="POST"
                              action="{{ route(
                                  $historyRole . '.communications.manage',
                                  [
                                      'module' => 'calendario',
                                      'id' => $event->id
                                  ]
                              ) }}"
                              onsubmit="return confirm('¿Deseas restaurar este evento?');">

                            @csrf
                            @method('PATCH')

                            <input type="hidden"
                                   name="action"
                                   value="restore">

                            <button type="submit"
                                    class="mimu-action restore">

                                Restaurar evento

                            </button>

                        </form>

                    </div>

                @else

                    <p style="font-size:12px;color:#687386;">

                        Publicación de otro autor.
                        Solo disponible para consulta.

                    </p>

                @endif

            </article>

        @endforeach

    </div>

    {{ $archivedEvents->links() }}

@endif