<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Teacher\GroupController;
use App\Http\Controllers\Teacher\HomeController as TeacherHomeController;
use App\Http\Controllers\Teacher\TrackingController;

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

    Route::get('grupo', [GroupController::class, 'index'])->name('group.index');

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
