BEGIN;

UPDATE mimu.students
SET gender = 'FEMALE',
    updated_at = NOW()
WHERE institution_id = '01a14706-9667-7294-b4e5-e9485d428dc9'
AND internal_code = 'LUC-001'
AND gender IS NULL;

UPDATE mimu.students
SET gender = 'MALE',
    updated_at = NOW()
WHERE institution_id = '01a14706-9667-7294-b4e5-e9485d428dc9'
AND internal_code = 'MAT-002'
AND gender IS NULL;

UPDATE mimu.students
SET gender = 'FEMALE',
    updated_at = NOW()
WHERE institution_id = '01a14706-9667-7294-b4e5-e9485d428dc9'
AND internal_code = 'SOF-003'
AND gender IS NULL;

COMMIT;