BEGIN;

ALTER TABLE mimu.students
ADD COLUMN gender TEXT;

ALTER TABLE mimu.students
ADD CONSTRAINT students_gender_check
CHECK (gender IN ('MALE', 'FEMALE'));

COMMENT ON COLUMN mimu.students.gender IS
'Sexo registrado del estudiante para la selección de avatares en MIMU.';

COMMIT;