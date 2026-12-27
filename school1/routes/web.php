<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\EnrollmentHistoryController;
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
    Route::get('/academic-years', [AcademicYearController::class, 'index'])->name('academic.years.index');
    Route::post('/academic-years', [AcademicYearController::class, 'store'])->name('academic.years.store');
    Route::get('/academic-years/{academicYear}', [AcademicYearController::class, 'show'])->name('academic.years.show');
    Route::post('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic.years.activate');
    Route::post('/academic-years/{academicYear}/terms', [AcademicYearController::class, 'storeTerm'])->name('academic.years.terms.store');
    Route::get('/enrollment-history', [EnrollmentHistoryController::class, 'index'])->name('academic.enrollments.index');
    Route::get('/students/{student}/enrollments', [EnrollmentHistoryController::class, 'show'])->name('academic.enrollments.show');
    Route::post('/students/{student}/enrollments', [EnrollmentHistoryController::class, 'store'])->name('academic.enrollments.store');
});

Route::middleware(['auth', 'role:teacher'])->group(function () {
    Route::get('/teacher', [TeacherPageController::class, 'teacher'])->name('teacher');
    Route::get('/classe/{classe}/{subject}', [TeacherPageController::class, 'classe']);
    Route::post('/addGrade/{student}/{classe}/{subject}', [TeacherPageController::class, 'addGrade'])->name('grades.store');
});

Route::get('/studentPage', [StudentPageController::class, 'index'])
    ->middleware(['auth', 'role:student'])->name('student.portal');
