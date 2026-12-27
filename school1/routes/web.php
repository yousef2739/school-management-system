<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AcademicReportController;
use App\Http\Controllers\AnalyticsDashboardController;
use App\Http\Controllers\ClassCatalogController;
use App\Http\Controllers\EnrollmentHistoryController;
use App\Http\Controllers\GradeCorrectionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPageController;
use App\Http\Controllers\SubjectCatalogController;
use App\Http\Controllers\TeacherAssignmentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeacherPageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dachboard', AnalyticsDashboardController::class)->name('admin.dashboard');
    Route::get('/reports', [AcademicReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [AcademicReportController::class, 'school'])
        ->whereIn('report', ['enrollment', 'performance', 'assignments'])->name('reports.school');
    Route::get('/students/{student}/transcript', [AcademicReportController::class, 'transcript'])->name('reports.transcript');
    Route::resource('students', StudentController::class);
    Route::resource('teachers', TeacherController::class);
    Route::post('/classes', [StudentController::class, 'editClasse']);
    Route::get('/classes', [ClassCatalogController::class, 'index'])->name('classes.index');
    Route::post('/class-catalog', [ClassCatalogController::class, 'store'])->name('classes.store');
    Route::get('/classes/{classe}/edit', [ClassCatalogController::class, 'edit'])->name('classes.edit');
    Route::put('/classes/{classe}', [ClassCatalogController::class, 'update'])->name('classes.update');
    Route::delete('/classes/{classe}', [ClassCatalogController::class, 'destroy'])->name('classes.destroy');
    Route::resource('subjects', SubjectCatalogController::class)->except(['show', 'create']);
    Route::get('/terms', [StudentController::class, 'terms'])->name('academic.terms.index');
    Route::post('/terms', [StudentController::class, 'editTerm']);
    Route::get('/academic-years', [AcademicYearController::class, 'index'])->name('academic.years.index');
    Route::post('/academic-years', [AcademicYearController::class, 'store'])->name('academic.years.store');
    Route::get('/academic-years/{academicYear}', [AcademicYearController::class, 'show'])->name('academic.years.show');
    Route::put('/academic-years/{academicYear}', [AcademicYearController::class, 'update'])->name('academic.years.update');
    Route::delete('/academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])->name('academic.years.destroy');
    Route::post('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic.years.activate');
    Route::post('/academic-years/{academicYear}/terms', [AcademicYearController::class, 'storeTerm'])->name('academic.years.terms.store');
    Route::get('/academic-years/{academicYear}/terms/{term}/edit', [AcademicYearController::class, 'editTerm'])->name('academic.years.terms.edit');
    Route::put('/academic-years/{academicYear}/terms/{term}', [AcademicYearController::class, 'updateTerm'])->name('academic.years.terms.update');
    Route::delete('/academic-years/{academicYear}/terms/{term}', [AcademicYearController::class, 'destroyTerm'])->name('academic.years.terms.destroy');
    Route::post('/academic-years/{academicYear}/terms/{term}/close', [AcademicYearController::class, 'closeTerm'])->name('academic.years.terms.close');
    Route::get('/enrollment-history', [EnrollmentHistoryController::class, 'index'])->name('academic.enrollments.index');
    Route::get('/students/{student}/enrollments', [EnrollmentHistoryController::class, 'show'])->name('academic.enrollments.show');
    Route::post('/students/{student}/enrollments', [EnrollmentHistoryController::class, 'store'])->name('academic.enrollments.store');
    Route::delete('/students/{student}/enrollments', [EnrollmentHistoryController::class, 'destroy'])->name('academic.enrollments.destroy');
    Route::get('/students/{student}/grades', [GradeCorrectionController::class, 'index'])->name('academic.grades.index');
    Route::patch('/students/{student}/grades/{grade}', [GradeCorrectionController::class, 'update'])->name('academic.grades.update');
    Route::get('/teachers/{teacher}/assignments', [TeacherAssignmentController::class, 'index'])->name('academic.assignments.index');
    Route::post('/teachers/{teacher}/assignments', [TeacherAssignmentController::class, 'store'])->name('academic.assignments.store');
    Route::delete('/teachers/{teacher}/assignments', [TeacherAssignmentController::class, 'destroy'])->name('academic.assignments.destroy');
    foreach (['student', 'teacher'] as $role) {
        Route::post('/'.$role.'s/{account}/archive', [AccountStatusController::class, 'archive'])
            ->defaults('role', $role)->name($role.'s.archive');
        Route::post('/'.$role.'s/{account}/reactivate', [AccountStatusController::class, 'reactivate'])
            ->defaults('role', $role)->name($role.'s.reactivate');
    }
});

Route::middleware(['auth', 'role:teacher'])->group(function () {
    Route::get('/teacher', [TeacherPageController::class, 'teacher'])->name('teacher');
    Route::get('/teacher/report', [AcademicReportController::class, 'teacher'])->name('teacher.report');
    Route::get('/classe/{classe}/{subject}', [TeacherPageController::class, 'classe'])->name('teacher.classe');
    Route::post('/addGrade/{student}/{classe}/{subject}', [TeacherPageController::class, 'addGrade'])->name('grades.store');
});

Route::get('/studentPage', [StudentPageController::class, 'index'])
    ->middleware(['auth', 'role:student'])->name('student.portal');
Route::get('/student/transcript', [AcademicReportController::class, 'student'])
    ->middleware(['auth', 'role:student'])->name('student.transcript');
