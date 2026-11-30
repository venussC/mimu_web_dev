<div class="mimu-archive-actions">

    @if($item->archived_at)

        <span class="mimu-archive-label">
            Archivado
        </span>

        <form method="POST"
              action="{{ route('teacher.communications.manage', [
                  'module' => $module,
                  'id' => $item->id
              ]) }}">

            @csrf
            @method('PATCH')

            <input type="hidden" name="action" value="restore">

            <button type="submit" class="mimu-action restore">
                Restaurar
            </button>

        </form>

    @elseif(in_array($item->publication_status, [
        'PUBLISHED', 'CLOSED', 'CANCELLED'
    ]))

        <form method="POST"
              action="{{ route('teacher.communications.manage', [
                  'module' => $module,
                  'id' => $item->id
              ]) }}"
              onsubmit="return confirm('¿Deseas archivar esta publicación?');">

            @csrf
            @method('PATCH')

            <input type="hidden" name="action" value="archive">

            <button type="submit" class="mimu-action archive">
                Archivar
            </button>

        </form>

    @endif


    @if(in_array($item->publication_status, [
        'PUBLISHED', 'SCHEDULED'
    ]))

        <form method="POST"
              action="{{ route('teacher.communications.manage', [
                  'module' => $module,
                  'id' => $item->id
              ]) }}"
              onsubmit="return confirm('¿Deseas retirar esta publicación? Dejará de estar disponible para las familias.');">

            @csrf
            @method('PATCH')

            <input type="hidden" name="action" value="cancel">

            <button type="submit" class="mimu-action danger">

                {{ $module === 'calendario'
                    ? 'Cancelar evento'
                    : 'Retirar publicación' }}

            </button>

        </form>

    @endif


    @if($item->publication_status === 'DRAFT')

        <form method="POST"
              action="{{ route('teacher.communications.manage', [
                  'module' => $module,
                  'id' => $item->id
              ]) }}"
              onsubmit="return confirm('¿Deseas eliminar este borrador definitivamente?');">

            @csrf
            @method('PATCH')

            <input type="hidden" name="action" value="delete">

            <button type="submit" class="mimu-action danger">
                Eliminar borrador
            </button>

        </form>

    @endif

</div>