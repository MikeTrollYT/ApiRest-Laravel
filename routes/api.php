<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas públicas de autenticación
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Ruta pública: cursos de una academia (sin token)
Route::get('/academy/{academy}/courses', [AcademyController::class, 'courses']);

// Rutas protegidas (requieren token válido)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Academias: todas las rutas requieren autenticación
    // index y show son públicas en cuanto a autorización (cualquier usuario las ve)
    // store, update y destroy aplican autorización dentro del controlador
    Route::apiResource('academies', AcademyController::class);
    Route::apiResource('courses', CourseController::class);

    // Estudiantes de un curso
    Route::get('/course/{course}/students', [CourseController::class, 'students']);

    // Enrolar y desenrolar estudiantes (solo el dueño de la academia)
    Route::post('/courses/{course}/enroll/{student}',   [CourseController::class, 'enroll']);
    Route::delete('/courses/{course}/unenroll/{student}', [CourseController::class, 'unenroll']);
});
