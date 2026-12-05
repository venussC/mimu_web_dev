<?php

use Illuminate\Support\Facades\Route;

<<<<<<< HEAD
//nuevos usos de controllers para llamar sus rutas ---- esto es de los controllers de admin

use App\Http\Controllers\Admin\GuardianController as AdminGuardianController;
use App\Http\Controllers\Admin\HomeController as AdminHomeController;
use App\Http\Controllers\Admin\LinkController as AdminLinkController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\TeacherController as AdminTeacherController;


Route::view('/', 'landing')->name('landing');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::prefix('docente')->name('teacher.')->group(function () {
    Route::get('/', [TeacherHomeController::class, 'index'])->name('home');
=======
// Controladores de autenticación

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ActivationController;

// Controlador compartido de archivado

use App\Http\Controllers\ContentArchiveController;

// Controladores del docente

use App\Http\Controllers\Teacher\HomeController as TeacherHomeController;
use App\Http\Controllers\Teacher\GroupController;
use App\Http\Controllers\Teacher\TrackingController;
use App\Http\Controllers\Teacher\AcademicController;
use App\Http\Controllers\Teacher\TaskController;
use App\Http\Controllers\Teacher\AssessmentController;
use App\Http\Controllers\Teacher\GradeController;
use App\Http\Controllers\Teacher\CommunicationController;

// Controladores del administrador

use App\Http\Controllers\Admin\TrackingController as AdminTrackingController;
use App\Http\Controllers\Admin\AcademicController as AdminAcademicController;
use App\Http\Controllers\Admin\HomeController as AdminHomeController;
use App\Http\Controllers\Admin\GuardianController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\LinkController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\CommunicationController as AdminCommunicationController;


// ========================================
// PÁGINAS PÚBLICAS
// ========================================

Route::view('/', 'landing')->name('landing');

Route::get('/login', [
    LoginController::class,
    'create'
])->name('login');
>>>>>>> origin/main

Route::post('/login', [
    LoginController::class,
    'store'
])->middleware('throttle:10,1')
  ->name('login.store');

<<<<<<< HEAD
    Route::get('seguimiento', [TrackingController::class, 'create'])->name('tracking.create');
    Route::post('seguimiento', [TrackingController::class, 'store'])->name('tracking.store');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminHomeController::class, 'index'])->name('home');

    Route::get('docentes', [AdminTeacherController::class, 'index'])->name('teachers.index');
    Route::post('docentes', [AdminTeacherController::class, 'store'])->name('teachers.store');

    Route::get('tutores', [AdminGuardianController::class, 'index'])->name('guardians.index');
    Route::post('tutores', [AdminGuardianController::class, 'store'])->name('guardians.store');

    Route::get('estudiantes', [AdminStudentController::class, 'index'])->name('students.index');
    Route::post('estudiantes', [AdminStudentController::class, 'store'])->name('students.store');

    Route::get('vinculaciones', [AdminLinkController::class, 'index'])->name('links.index');
    Route::post('vinculaciones', [AdminLinkController::class, 'store'])->name('links.store');
    Route::delete('vinculaciones/{link}', [AdminLinkController::class, 'destroy'])->name('links.destroy');
});
=======

// ========================================
// RECUPERACIÓN DE CONTRASEÑA WEB
// ========================================

Route::get('/recuperar-contrasena', function () {

    return response()
        ->view('auth.recuperar-contrasena')
        ->header('Cache-Control', 'no-store, private');

})->name('password.request');


Route::get('/restablecer-contrasena', function () {

    return response()
        ->view('auth.restablecer-contrasena')
        ->header('Cache-Control', 'no-store, private')
        ->header('Referrer-Policy', 'no-referrer');

})->name('password.reset');


Route::post('/logout', [
    LoginController::class,
    'destroy'
])->middleware('auth')
  ->name('logout');


// ========================================
// ACTIVACIÓN DE CUENTAS WEB
// ========================================

Route::prefix('activacion')
    ->name('activation.')
    ->middleware([
        'auth',
        'web.role:WEB,activation'
    ])
    ->group(function () {

        Route::get('/contrasena', [
            ActivationController::class,
            'showPassword'
        ])->name('password');

        Route::post('/contrasena', [
            ActivationController::class,
            'changePassword'
        ])->middleware('throttle:5,1')
          ->name('password.store');

        Route::get('/terminos', [
            ActivationController::class,
            'showTerms'
        ])->name('terms');

        Route::post('/terminos', [
            ActivationController::class,
            'acceptTerms'
        ])->middleware('throttle:10,1')
          ->name('terms.store');

    });


// ========================================
// PANEL DOCENTE
// ========================================

Route::prefix('docente')
    ->name('teacher.')
    ->middleware(['auth', 'web.role:TEACHER'])
    ->group(function () {

        // ========================================
        // INICIO
        // ========================================

        Route::get('/', [
            TeacherHomeController::class,
            'index'
        ])->name('home');


        // ========================================
        // MI GRUPO
        // ========================================

        Route::get('/grupo', [
            GroupController::class,
            'index'
        ])->name('group.index');


        // ========================================
        // SEGUIMIENTO DIARIO
        // ========================================

        Route::get('/seguimiento', [
            TrackingController::class,
            'create'
        ])->name('tracking.create');

        Route::post('/seguimiento', [
            TrackingController::class,
            'store'
        ])->name('tracking.store');


        // ========================================
        // MÓDULO ACADÉMICO
        // ========================================

        Route::get('/academico', [
            AcademicController::class,
            'index'
        ])->name('academic.index');


        // ========================================
        // TAREAS
        // ========================================

        Route::prefix('academico/tareas')
            ->name('tasks.')
            ->group(function () {

                // Listado de tareas

                Route::get('/', [
                    TaskController::class,
                    'index'
                ])->name('index');


                // Formulario de creación

                Route::get('/crear', [
                    TaskController::class,
                    'create'
                ])->name('create');


                // Guardar nueva tarea

                Route::post('/', [
                    TaskController::class,
                    'store'
                ])->name('store');


                // Detalles de la tarea

                Route::get('/{task}', [
                    TaskController::class,
                    'show'
                ])->whereUuid('task')
                  ->name('show');


// Archivar, restaurar y eliminar borrador

                Route::patch('/{task}/gestionar', [
                    TaskController::class,
                    'manageArchive'
                ])->whereUuid('task')
                  ->name('manage');


                // Formulario de edición

                Route::get('/{task}/editar', [
                    TaskController::class,
                    'edit'
                ])->whereUuid('task')
                  ->name('edit');


                // Actualizar tarea

                Route::put('/{task}', [
                    TaskController::class,
                    'update'
                ])->whereUuid('task')
                  ->name('update');


                // Publicar borrador

                Route::post('/{task}/publicar', [
                    TaskController::class,
                    'publish'
                ])->whereUuid('task')
                  ->name('publish');


                // Actualizar cumplimiento

                Route::patch('/{task}/entregas/{delivery}', [
                    TaskController::class,
                    'updateDelivery'
                ])->whereUuid('task')
                  ->whereUuid('delivery')
                  ->name('delivery');

            });


        // ========================================
        // EVALUACIONES
        // ========================================

        Route::prefix('academico/evaluaciones')
            ->name('assessments.')
            ->group(function () {

                Route::get('/', [
                    AssessmentController::class,
                    'index'
                ])->name('index');

                Route::get('/crear', [
                    AssessmentController::class,
                    'create'
                ])->name('create');

                Route::post('/', [
                    AssessmentController::class,
                    'store'
                ])->name('store');

                Route::get('/{assessment}/editar', [
                    AssessmentController::class,
                    'edit'
                ])->whereUuid('assessment')
                  ->name('edit');

                Route::put('/{assessment}', [
                    AssessmentController::class,
                    'update'
                ])->whereUuid('assessment')
                  ->name('update');

            });


        // ========================================
        // CALIFICACIONES
        // ========================================

        Route::prefix('academico/calificaciones')
            ->name('grades.')
            ->group(function () {

                Route::get('/', [
                    GradeController::class,
                    'index'
                ])->name('index');

                Route::get('/{assessment}', [
                    GradeController::class,
                    'show'
                ])->whereUuid('assessment')
                  ->name('show');

                Route::post('/{assessment}', [
                    GradeController::class,
                    'store'
                ])->whereUuid('assessment')
                  ->name('store');

            });


        // ========================================
        // AVISOS, CALENDARIO Y MENSAJES
        // ========================================

        // Listado de comunicaciones

        Route::get('/{module}', [
            CommunicationController::class,
            'index'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->name('communications.index');


        // Formulario de creación

        Route::get('/{module}/crear', [
            CommunicationController::class,
            'create'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->name('communications.create');


        // Guardar comunicación

        Route::post('/{module}', [
            CommunicationController::class,
            'store'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->name('communications.store');


        // Editar borrador

        Route::get('/{module}/{id}/editar', [
            CommunicationController::class,
            'edit'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->whereUuid('id')
          ->name('communications.edit');


        // Actualizar o publicar

        Route::put('/{module}/{id}', [
            CommunicationController::class,
            'update'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->whereUuid('id')
          ->name('communications.update');


        // ========================================
        // NUEVO: GESTIÓN DE PUBLICACIONES
        // Archivar, restaurar, retirar y eliminar
        // ========================================

        Route::patch('/{module}/{id}/gestionar', [
            ContentArchiveController::class,
            'teacher'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->whereUuid('id')
          ->name('communications.manage');

    });


// ========================================
// PANEL ADMINISTRATIVO
// ========================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'web.role:SCHOOL_ADMIN'])
    ->group(function () {

        // ========================================
        // INICIO
        // ========================================

        Route::get('/', [
            AdminHomeController::class,
            'index'
        ])->name('home');


        // ========================================
        // PADRES Y TUTORES
        // ========================================

        Route::get('/tutores', [
            GuardianController::class,
            'index'
        ])->name('guardians.index');

        Route::post('/tutores', [
            GuardianController::class,
            'store'
        ])->name('guardians.store');

        Route::delete('/tutores/{guardian}', [
            GuardianController::class,
            'destroy'
        ])->whereUuid('guardian')
          ->name('guardians.destroy');


        // ========================================
        // ESTUDIANTES
        // ========================================

        Route::get('/estudiantes', [
            StudentController::class,
            'index'
        ])->name('students.index');

        Route::post('/estudiantes', [
            StudentController::class,
            'store'
        ])->name('students.store');

        Route::patch('/estudiantes/{student}/retirar', [
            StudentController::class,
            'withdraw'
        ])->whereUuid('student')
          ->name('students.withdraw');

        Route::patch('/estudiantes/{student}/reincorporar', [
            StudentController::class,
            'reinstate'
        ])->whereUuid('student')
          ->name('students.reinstate');


        // ========================================
        // VINCULACIONES
        // ========================================

        Route::get('/vinculaciones', [
            LinkController::class,
            'index'
        ])->name('links.index');

        Route::post('/vinculaciones', [
            LinkController::class,
            'store'
        ])->name('links.store');

        Route::delete('/vinculaciones/{link}', [
            LinkController::class,
            'destroy'
        ])->name('links.destroy');


        // ========================================
        // DOCENTES
        // ========================================

        Route::get('/docentes', [
            TeacherController::class,
            'index'
        ])->name('teachers.index');

        Route::post('/docentes', [
            TeacherController::class,
            'store'
        ])->name('teachers.store');


        // ========================================
        // SUPERVISIÓN ACADÉMICA
        // ========================================

        Route::prefix('academico')
            ->name('academic.')
            ->group(function () {

                Route::get('/', [
                    AdminAcademicController::class,
                    'index'
                ])->name('index');

                Route::get('/tareas', [
                    AdminAcademicController::class,
                    'tasks'
                ])->name('tasks');

                Route::get('/evaluaciones', [
                    AdminAcademicController::class,
                    'assessments'
                ])->name('assessments');

                Route::get('/calificaciones', [
                    AdminAcademicController::class,
                    'grades'
                ])->name('grades');

            });


        // ========================================
        // SEGUIMIENTO DIARIO DEL ADMINISTRADOR
        // ========================================

        Route::get('/seguimiento', [
            AdminTrackingController::class,
            'index'
        ])->name('tracking.index');


        // ========================================
        // AVISOS, CALENDARIO Y MENSAJES
        // ========================================

        // Listado de comunicaciones

        Route::get('/{module}', [
            AdminCommunicationController::class,
            'index'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->name('communications.index');


        // Formulario de creación

        Route::get('/{module}/crear', [
            AdminCommunicationController::class,
            'create'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->name('communications.create');


        // Guardar comunicación

        Route::post('/{module}', [
            AdminCommunicationController::class,
            'store'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->name('communications.store');


        // Editar borrador

        Route::get('/{module}/{id}/editar', [
            AdminCommunicationController::class,
            'edit'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->whereUuid('id')
          ->name('communications.edit');


        // Actualizar o publicar

        Route::put('/{module}/{id}', [
            AdminCommunicationController::class,
            'update'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->whereUuid('id')
          ->name('communications.update');


        // ========================================
        // NUEVO: GESTIÓN DE PUBLICACIONES
        // Archivar, restaurar, retirar y eliminar
        // ========================================

        Route::patch('/{module}/{id}/gestionar', [
            ContentArchiveController::class,
            'admin'
        ])->whereIn('module', [
            'avisos',
            'calendario',
            'mensajes'
        ])->whereUuid('id')
          ->name('communications.manage');

    });

Route::get('/recuperar-app', function (\Illuminate\Http\Request $request) {

    $token = $request->query('token', '');

    abort_unless(
        is_string($token) &&
        preg_match('/^[a-f0-9]{64}$/D', $token),
        400,
        'El enlace de recuperacion no es valido.'
    );

    return response()
        ->view('auth.recuperar-app', [
            'deepLink' => 'mimu://recuperar?token=' . $token,
        ])
        ->header('Cache-Control', 'no-store, private')
        ->header('Referrer-Policy', 'no-referrer');

})->name('password.reset.app');
>>>>>>> origin/main
