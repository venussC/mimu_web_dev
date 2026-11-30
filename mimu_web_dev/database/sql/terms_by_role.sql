BEGIN;

-- Agregar el rol destinatario de los términos.
ALTER TABLE mimu.terms_and_conditions
ADD COLUMN target_role TEXT;

-- Validar los roles permitidos.
ALTER TABLE mimu.terms_and_conditions
ADD CONSTRAINT terms_target_role_check
CHECK (
    target_role IN ('TEACHER', 'PARENT_GUARDIAN')
);

-- Retirar de vigencia los términos generales anteriores.
-- Se conservan para mantener el historial de aceptación.
UPDATE mimu.terms_and_conditions
SET is_current = FALSE
WHERE target_role IS NULL;

-- Exigir un rol para todos los términos vigentes.
ALTER TABLE mimu.terms_and_conditions
ADD CONSTRAINT current_terms_require_role
CHECK (
    NOT is_current OR target_role IS NOT NULL
);

-- Eliminar únicamente el índice anterior.
DROP INDEX mimu.ux_current_terms_language;

-- Permitir una versión vigente por idioma y rol.
CREATE UNIQUE INDEX ux_current_terms_language_role
ON mimu.terms_and_conditions (language, target_role)
WHERE is_current = TRUE;

COMMIT;