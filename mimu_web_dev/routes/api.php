<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\TermsController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\NotificationController;

// ========================================
// ESTADO DE LA API
// ========================================

Route::get('/health', function () {

    try {

        DB::select('SELECT 1');

        return response()->json([

            'success' => true,

            'message' =>
                'API de MIMU funcionando correctamente',

            'database' => 'connected',

            'version' => '1.0.0',

        ]);

    } catch (\Throwable $e) {

        return response()->json([

            'success' => false,

            'message' =>
                'Error de conexión con la base de datos',

        ], 503);
    }
});

// ========================================
// ENDPOINTS PUBLICOS
// ========================================

Route::post('/login', [
    AuthController::class,
    'login'
])->middleware('throttle:10,1');

Route::post('/refresh', [
    SessionController::class,
    'refresh'
])->middleware('throttle:30,1');

Route::post('/forgot-password', [
    PasswordResetController::class,
    'forgot'
])->middleware('throttle:3,10');

Route::post('/reset-password', [
    PasswordResetController::class,
    'reset'
])->middleware('throttle:5,10');

// ========================================
// ENDPOINTS AUTENTICADOS
// ========================================

Route::middleware('api.auth')->group(function () {

    Route::get('/me', [
        AuthController::class,
        'me'
    ]);

    Route::post('/logout', [
        SessionController::class,
        'logout'
    ]);

    Route::post('/change-password', [
        PasswordController::class,
        'change'
    ])->middleware('throttle:5,1');

    Route::get('/terms', [
        TermsController::class,
        'show'
    ]);

    Route::post('/terms/accept', [
        TermsController::class,
        'accept'
    ]);

});

// ========================================
// MODULOS ESCOLARES PROTEGIDOS
// ========================================

Route::middleware([
    'api.auth',
    'api.ready'
])->group(function () {

    // ESTUDIANTES VINCULADOS

    Route::get('/students', [
        StudentController::class,
        'index'
    ]);

    Route::get('/students/{student}', [
        StudentController::class,
        'show'
    ])->whereUuid('student');

    // HOME DEL ESTUDIANTE

    Route::get('/students/{student}/home', [
        HomeController::class,
        'show'
    ])->whereUuid('student');

    // TAREAS

    Route::get('/students/{student}/tasks', [
        TaskController::class,
        'index'
    ])->whereUuid('student');

    // NOTAS Y CALIFICACIONES

    Route::get('/students/{student}/grades', [
        GradeController::class,
        'index'
    ])->whereUuid('student');

    Route::post(
        '/students/{student}/grades/{grade}/read',
        [
            GradeController::class,
            'markRead'
        ]
    )->whereUuid(['student', 'grade']);

    // ASISTENCIA

    Route::get('/students/{student}/attendance', [
        AttendanceController::class,
        'index'
    ])->whereUuid('student');

    // SEGUIMIENTO DIARIO

    Route::get('/students/{student}/tracking', [
        TrackingController::class,
        'index'
    ])->whereUuid('student');

    // AVISOS

    Route::get('/students/{student}/announcements', [
        AnnouncementController::class,
        'index'
    ])->whereUuid('student');

    // CALENDARIO

    Route::get('/students/{student}/events', [
        EventController::class,
        'index'
    ])->whereUuid('student');

        // MENSAJES

    Route::get('/messages', [
        MessageController::class,
        'index'
    ]);

    Route::get('/messages/{message}', [
        MessageController::class,
        'show'
    ])->whereUuid('message');

    Route::post('/messages/{message}/read', [
        MessageController::class,
        'markRead'
    ])->whereUuid('message');

    // ARCHIVAR MENSAJE PERSONAL

    Route::post('/messages/{message}/archive', [
        MessageController::class,
        'archive'
    ])->whereUuid('message');

    // RESTAURAR MENSAJE PERSONAL

    Route::post('/messages/{message}/restore', [
        MessageController::class,
        'restore'
    ])->whereUuid('message');

    // PERFIL

    Route::get('/profile', [
        ProfileController::class,
        'show'
    ]);

    Route::patch('/profile', [
        ProfileController::class,
        'update'
    ])->middleware('throttle:10,1');

        // NOTIFICACIONES

    Route::post('/notifications/dismiss-all', [
        NotificationController::class,
        'dismissAll'
    ]);

    Route::post('/notifications/{notification}/dismiss', [
        NotificationController::class,
        'dismiss'
    ])->whereUuid('notification');


    Route::get('/notifications', [
        NotificationController::class,
        'index'
    ]);

    Route::post('/notifications/read-all', [
        NotificationController::class,
        'markAllRead'
    ]);

    Route::post(
        '/notifications/{notification}/read',
        [
            NotificationController::class,
            'markRead'
        ]
    )->whereUuid('notification');

});


Route::post(
    '/contact',
    [\App\Http\Controllers\Api\ContactController::class, 'send']
)->middleware(['api.auth', 'api.ready', 'throttle:10,1']);
