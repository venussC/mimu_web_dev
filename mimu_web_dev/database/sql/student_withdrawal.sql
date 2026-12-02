BEGIN;

ALTER TABLE mimu.students
ADD COLUMN IF NOT EXISTS withdrawn_at TIMESTAMPTZ;

ALTER TABLE mimu.students
ADD COLUMN IF NOT EXISTS withdrawal_reason TEXT;

COMMENT ON COLUMN mimu.students.withdrawn_at
IS 'Fecha del ultimo retiro del estudiante';

COMMENT ON COLUMN mimu.students.withdrawal_reason
IS 'Motivo del ultimo retiro del estudiante';

COMMIT;