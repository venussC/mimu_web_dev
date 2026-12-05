BEGIN;

-- TERMINOS Y CONDICIONES PARA DOCENTES

INSERT INTO mimu.terms_and_conditions (
    id,
    version,
    title,
    content,
    language,
    target_role,
    published_at,
    is_current,
    created_at
)
VALUES (
    gen_random_uuid(),
    '1.0-docentes-es',
    'Términos y condiciones de uso de MIMU - Docentes',
    $docentes$
1. USO DE LA PLATAFORMA

MIMU es una plataforma de gestión y comunicación escolar que permite a los docentes registrar, administrar y compartir información académica de los estudiantes asignados por la institución educativa.

2. RESPONSABILIDAD DE LA INFORMACIÓN

El docente se compromete a registrar información verídica, precisa y actualizada sobre las tareas, evaluaciones, calificaciones, asistencia, alimentación, estado de ánimo, observaciones y demás actividades escolares.

3. SUPERVISIÓN ADMINISTRATIVA

El docente reconoce y acepta que las actividades, evaluaciones, calificaciones, tareas, registros de asistencia, seguimientos diarios, observaciones y demás información registrada dentro de MIMU podrán ser consultados, revisados y supervisados por el personal administrativo autorizado de la institución educativa.

Esta supervisión tiene como finalidad garantizar la calidad de la información, el cumplimiento de las responsabilidades académicas y el adecuado seguimiento de los estudiantes.

4. COMUNICACIÓN CON PADRES Y TUTORES

La información académica publicada y los registros de seguimiento autorizados podrán ser visualizados por los padres o tutores vinculados al estudiante mediante la aplicación móvil MIMU.

El docente deberá mantener una comunicación respetuosa, profesional y apropiada.

5. CONFIDENCIALIDAD Y PROTECCIÓN DE DATOS

El docente deberá proteger la información personal y académica de los estudiantes. No podrá divulgar, reproducir ni utilizar dicha información para fines ajenos a las actividades institucionales autorizadas.

6. SEGURIDAD DE LA CUENTA

Las credenciales de acceso son personales e intransferibles. El docente deberá cambiar su contraseña temporal durante el primer inicio de sesión y mantener la confidencialidad de su nueva contraseña.

7. USO RESPONSABLE

No está permitido registrar información falsa, contenido ofensivo, realizar modificaciones no autorizadas ni utilizar la plataforma para actividades que afecten la privacidad, integridad o bienestar de los estudiantes y demás usuarios.

8. CONTROL INSTITUCIONAL

La administración de la institución podrá revisar los registros y restringir o suspender el acceso del docente cuando exista un incumplimiento de las normas institucionales o de las condiciones de uso de la plataforma.

9. ACEPTACIÓN DE LAS CONDICIONES

Al aceptar estos términos y condiciones, el docente declara haber leído y comprendido sus responsabilidades y se compromete a utilizar MIMU de manera ética, segura y profesional.
$docentes$,
    'es',
    'TEACHER',
    NOW(),
    TRUE,
    NOW()
);


-- TERMINOS Y CONDICIONES PARA PADRES Y TUTORES

INSERT INTO mimu.terms_and_conditions (
    id,
    version,
    title,
    content,
    language,
    target_role,
    published_at,
    is_current,
    created_at
)
VALUES (
    gen_random_uuid(),
    '1.0-tutores-es',
    'Términos y condiciones de uso de MIMU - Padres y tutores',
    $tutores$
1. FINALIDAD DE LA APLICACIÓN

MIMU es una aplicación móvil destinada a facilitar la comunicación entre las instituciones educativas y los padres o tutores, permitiendo el seguimiento académico y escolar de los estudiantes.

2. ACCESO A LA INFORMACIÓN

El padre o tutor podrá consultar únicamente la información de los estudiantes que hayan sido vinculados a su cuenta por la administración de la institución educativa.

3. INFORMACIÓN ACADÉMICA

La aplicación permitirá consultar las tareas, calificaciones publicadas, asistencia, seguimiento diario, mensajes, avisos y eventos escolares disponibles.

La información será registrada y actualizada por el personal autorizado de la institución educativa.

4. SEGURIDAD DE LA CUENTA

La cuenta de acceso será proporcionada por la administración de la institución educativa mediante una contraseña temporal.

El padre o tutor deberá cambiar esta contraseña durante el primer inicio de sesión y mantener sus credenciales de acceso bajo estricta confidencialidad.

5. PRIVACIDAD Y PROTECCIÓN DE DATOS

El padre o tutor se compromete a proteger la información personal y académica disponible en la aplicación, evitando compartirla con personas no autorizadas o utilizarla de manera indebida.

6. COMUNICACIÓN RESPONSABLE

El usuario deberá mantener una comunicación respetuosa con los docentes y el personal administrativo de la institución educativa.

7. LIMITACIONES DE ACCESO

El padre o tutor no podrá modificar calificaciones, registros de asistencia, tareas ni información académica administrada por la institución educativa.

8. CONTROL DE LA CUENTA

La institución educativa podrá actualizar las vinculaciones de estudiantes, restringir o suspender el acceso cuando corresponda, de acuerdo con sus normas institucionales.

9. ACEPTACIÓN DE LAS CONDICIONES

Al aceptar estos términos y condiciones, el padre o tutor declara haber leído y comprendido las condiciones de uso y se compromete a utilizar MIMU de manera responsable y segura.
$tutores$,
    'es',
    'PARENT_GUARDIAN',
    NOW(),
    TRUE,
    NOW()
);

COMMIT;