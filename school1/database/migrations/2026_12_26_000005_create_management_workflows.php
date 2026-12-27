<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_year_assignments', function (Blueprint $table) {
            $table->id('assignmentID');
            $table->foreignId('academicYearID')->constrained('academic_years', 'academicYearID')->restrictOnDelete();
            $table->foreignId('userID')->constrained('users', 'userID')->restrictOnDelete();
            $table->foreignId('classeID')->constrained('classes', 'classeID')->restrictOnDelete();
            $table->foreignId('subjectID')->constrained('subjects', 'subjectID')->restrictOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->unsignedTinyInteger('currentSlot')->nullable()->virtualAs('CASE WHEN removed_at IS NULL THEN 1 ELSE NULL END');
            $table->unique(['academicYearID', 'userID', 'classeID', 'subjectID', 'currentSlot'], 'uq_current_teacher_year_assignment');
            $table->timestamps();
        });

        Schema::create('account_archives', function (Blueprint $table) {
            $table->foreignId('userID')->constrained('users', 'userID')->restrictOnDelete();
            $table->primary('userID');
            $table->enum('previous_role', ['student', 'teacher']);
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('reactivated_at')->nullable();
            $table->uuid('session_version')->nullable();
        });

        Schema::create('academic_term_closures', function (Blueprint $table) {
            $table->foreignId('termID')->constrained('terms', 'termID')->restrictOnDelete();
            $table->primary('termID');
            $table->timestamp('closed_at');
        });

        Schema::create('grade_corrections', function (Blueprint $table) {
            $table->id('correctionID');
            $table->foreignId('gradeID')->constrained('grades', 'gradeID')->restrictOnDelete();
            $table->foreignId('actorID')->constrained('users', 'userID')->restrictOnDelete();
            $table->unsignedTinyInteger('previous_grade');
            $table->unsignedTinyInteger('new_grade');
            $table->string('reason', 500);
            $table->timestamp('corrected_at');
        });

        $year = DB::table('academic_calendar')->where('slot', 'school')->value('activeAcademicYearID');
        if ($year !== null) {
            // Capture current permissions only. Legacy assignments do not establish historical year membership.
            DB::table('teacher_year_assignments')->insertUsing(
                ['academicYearID', 'userID', 'classeID', 'subjectID'],
                DB::table('subject_teacher_classes as assignment')
                    ->join('users', 'users.userID', '=', 'assignment.userID')->where('users.role', 'teacher')
                    ->selectRaw('? as academicYearID', [$year])
                    ->addSelect('assignment.userID', 'assignment.classeID', 'assignment.subjectID'),
            );
        }
    }

    public function down(): void
    {
        if (DB::table('teacher_year_assignments')->exists() || DB::table('account_archives')->exists()
            || DB::table('academic_term_closures')->exists() || DB::table('grade_corrections')->exists()) {
            throw new RuntimeException('Management records exist. Use a forward fix or a verified pre-upgrade backup.');
        }

        Schema::drop('grade_corrections');
        Schema::drop('academic_term_closures');
        Schema::drop('account_archives');
        Schema::drop('teacher_year_assignments');
    }
};
