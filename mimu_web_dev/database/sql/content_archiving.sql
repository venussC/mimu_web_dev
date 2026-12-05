BEGIN;

-- =============================================
-- MIMU - Gestión de archivado e historial
-- =============================================

-- 1. Archivado de avisos
ALTER TABLE mimu.announcements
ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ;

-- 2. Archivado de mensajes
ALTER TABLE mimu.messages
ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ;

-- 3. Archivado de eventos
ALTER TABLE mimu.events
ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ;

-- 4. Archivado de tareas
ALTER TABLE mimu.tasks
ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ;

-- 5. Limpieza individual de notificaciones
ALTER TABLE mimu.notifications
ADD COLUMN IF NOT EXISTS dismissed_at TIMESTAMPTZ;

-- 6. Archivado individual de mensajes
CREATE TABLE IF NOT EXISTS mimu.message_archives (
    message_id UUID NOT NULL,
    institution_id UUID NOT NULL,
    user_id UUID NOT NULL,
    archived_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    PRIMARY KEY (message_id, user_id),

    FOREIGN KEY (message_id, institution_id)
        REFERENCES mimu.messages (id, institution_id)
        ON DELETE CASCADE,

    FOREIGN KEY (institution_id, user_id)
        REFERENCES mimu.institution_memberships
        (institution_id, user_id)
        ON DELETE CASCADE
);

-- =============================================
-- Índices para optimizar las consultas
-- =============================================

CREATE INDEX IF NOT EXISTS ix_announcements_archive
ON mimu.announcements (institution_id, archived_at);

CREATE INDEX IF NOT EXISTS ix_messages_archive
ON mimu.messages (institution_id, archived_at);

CREATE INDEX IF NOT EXISTS ix_events_archive
ON mimu.events (institution_id, archived_at);

CREATE INDEX IF NOT EXISTS ix_tasks_archive
ON mimu.tasks (institution_id, archived_at);

CREATE INDEX IF NOT EXISTS ix_message_archives_user
ON mimu.message_archives (institution_id, user_id);

CREATE INDEX IF NOT EXISTS ix_notifications_visible
ON mimu.notifications (user_id, institution_id, created_at)
WHERE dismissed_at IS NULL;

CREATE INDEX IF NOT EXISTS ix_notifications_visible_unread
ON mimu.notifications (user_id, institution_id)
WHERE dismissed_at IS NULL AND read_at IS NULL;

-- =============================================
-- Documentación de las nuevas columnas
-- =============================================

COMMENT ON COLUMN mimu.announcements.archived_at
IS 'Fecha de archivado del aviso.';

COMMENT ON COLUMN mimu.messages.archived_at
IS 'Fecha de archivado administrativo del mensaje.';

COMMENT ON COLUMN mimu.events.archived_at
IS 'Fecha de archivado del evento.';

COMMENT ON COLUMN mimu.tasks.archived_at
IS 'Fecha de archivado de la tarea.';

COMMENT ON COLUMN mimu.notifications.dismissed_at
IS 'Fecha en que el usuario ocultó la notificación.';

COMMENT ON TABLE mimu.message_archives
IS 'Archivado individual de mensajes por usuario.';

COMMIT;