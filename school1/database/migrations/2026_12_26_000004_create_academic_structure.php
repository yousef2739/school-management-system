<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $missingClasses = DB::table('users')->where('role', 'student')->whereNotNull('classeID')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('classes')
                ->whereColumn('classes.classeID', 'users.classeID'))->count();
        if ($missingClasses) {
            throw new RuntimeException("Academic migration stopped: {$missingClasses} current student class references need review.");
        }

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id('academicYearID');
            $table->string('name', 80)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('academic_calendar', function (Blueprint $table) {
            $table->enum('slot', ['school'])->primary();
            $table->foreignId('activeAcademicYearID')->nullable()->constrained('academic_years', 'academicYearID')->restrictOnDelete();
        });
        DB::table('academic_calendar')->insert(['slot' => 'school']);

        Schema::create('academic_year_terms', function (Blueprint $table) {
            $table->foreignId('termID')->constrained('terms', 'termID')->restrictOnDelete();
            $table->primary('termID');
            $table->foreignId('academicYearID')->constrained('academic_years', 'academicYearID')->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id('enrollmentID');
            $table->foreignId('userID')->constrained('users', 'userID')->restrictOnDelete();
            $table->foreignId('classeID')->constrained('classes', 'classeID')->restrictOnDelete();
            $table->foreignId('academicYearID')->nullable()->constrained('academic_years', 'academicYearID')->restrictOnDelete();
            $table->enum('source', ['recorded', 'legacy_snapshot'])->default('recorded');
            $table->boolean('is_current')->default(true);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedTinyInteger('currentSlot')->nullable()
                ->virtualAs('CASE WHEN is_current = 1 THEN 1 ELSE NULL END');
            $table->unique(['userID', 'currentSlot'], 'uq_one_current_student_enrollment');
            $table->index(['academicYearID', 'classeID', 'is_current'], 'idx_enrollment_year_class_current');
        });

        Schema::create('grade_enrollments', function (Blueprint $table) {
            $table->foreignId('gradeID')->constrained('grades', 'gradeID')->restrictOnDelete();
            $table->primary('gradeID');
            $table->foreignId('enrollmentID')->constrained('student_enrollments', 'enrollmentID')->restrictOnDelete();
        });

        DB::table('users')->select(['userID', 'classeID'])->where('role', 'student')->whereNotNull('classeID')
            ->chunkById(500, function ($students) {
                DB::table('student_enrollments')->insert($students->map(fn ($student) => [
                    'userID' => $student->userID,
                    'classeID' => $student->classeID,
                    'source' => 'legacy_snapshot',
                ])->all());
            }, 'userID');
    }

    public function down(): void
    {
        if (DB::table('academic_years')->exists()
            || DB::table('academic_year_terms')->exists()
            || DB::table('grade_enrollments')->exists()
            || DB::table('student_enrollments')->where('source', '<>', 'legacy_snapshot')->exists()
            || DB::table('student_enrollments')->where(fn ($query) => $query->whereNotNull('ended_at')
                ->orWhereNotNull('started_at')->orWhereNotNull('academicYearID')->orWhere('is_current', false))->exists()) {
            throw new RuntimeException('Academic history exists. Restore a verified pre-upgrade backup or use a forward fix to retain it.');
        }

        Schema::dropIfExists('grade_enrollments');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('academic_year_terms');
        Schema::dropIfExists('academic_calendar');
        Schema::dropIfExists('academic_years');
    }
};
