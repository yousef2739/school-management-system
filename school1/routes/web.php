<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPageController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeacherPageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::view('/dachboard', 'admin.dachboard')->name('admin.dashboard');
    Route::resource('students', StudentController::class);
    Route::resource('teachers', TeacherController::class);
    Route::get('/classes', [StudentController::class, 'classe']);
    Route::post('/classes', [StudentController::class, 'editClasse']);
    Route::get('/terms', [StudentController::class, 'terms']);
    Route::post('/terms', [StudentController::class, 'editTerm']);
});

Route::middleware(['auth', 'role:teacher'])->group(function () {
    Route::get('/teacher', [TeacherPageController::class, 'teacher'])->name('teacher');
    Route::get('/classe/{classe}/{subject}', [TeacherPageController::class, 'classe']);
    Route::post('/addGrade/{student}/{classe}/{subject}', [TeacherPageController::class, 'addGrade'])->name('grades.store');
});

Route::get('/studentPage', [StudentPageController::class, 'index'])
    ->middleware(['auth', 'role:student'])->name('student.portal');
