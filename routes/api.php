<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas públicas de autenticación
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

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
});
