<?php

use App\Support\AcademicIntegrityCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONSTRAINTS = [
        'classe_teachers' => ['uq_teacher_class', ['userID', 'classeID']],
        'subject_teachers' => ['uq_teacher_subject', ['userID', 'subjectID']],
        'subject_teacher_classes' => ['uq_teacher_class_subject', ['userID', 'classeID', 'subjectID']],
        'grade_user_classe_subject_terms' => ['uq_student_grade_context', ['userID', 'classeID', 'subjectID', 'termID', 'studentGradeSlot']],
        'terms' => ['uq_single_active_term', ['activeTermSlot']],
    ];

    public function up(): void
    {
        (new AcademicIntegrityCheck)->ensureCanMigrate();

        if (! in_array(DB::connection()->getDriverName(), ['sqlite', 'mysql', 'mariadb'], true)) {
            throw new RuntimeException('Academic uniqueness requires SQLite, MySQL, or MariaDB.');
        }

        if (! Schema::hasColumn('grade_user_classe_subject_terms', 'studentGradeSlot')) {
            Schema::table('grade_user_classe_subject_terms', function (Blueprint $table) {
                $table->unsignedTinyInteger('studentGradeSlot')->nullable()
                    ->virtualAs("CASE WHEN role = 'student' THEN 1 ELSE NULL END");
            });
        }

        if (! Schema::hasColumn('terms', 'activeTermSlot')) {
            Schema::table('terms', function (Blueprint $table) {
                $table->unsignedTinyInteger('activeTermSlot')->nullable()
                    ->virtualAs("CASE WHEN active = 'yes' THEN 1 ELSE NULL END");
            });
        }

        foreach (self::CONSTRAINTS as $name => [$index, $columns]) {
            if (! Schema::hasIndex($name, $index, 'unique')) {
                Schema::table($name, fn (Blueprint $table) => $table->unique($columns, $index));
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::CONSTRAINTS, true) as $name => [$index, $columns]) {
            if (Schema::hasIndex($name, $index, 'unique')) {
                if ($columns[0] === 'userID' && DB::connection()->getDriverName() !== 'sqlite') {
                    // InnoDB may have replaced the implicit foreign-key index with this unique index.
                    $hasSupportingIndex = collect(Schema::getIndexes($name))->contains(
                        fn (array $existing) => $existing['name'] !== $index && ($existing['columns'][0] ?? null) === 'userID',
                    );
                    if (! $hasSupportingIndex) {
                        Schema::table($name, fn (Blueprint $table) => $table->index('userID', 'idx_academic_user_fk'));
                    }
                }

                Schema::table($name, fn (Blueprint $table) => $table->dropUnique($index));
            }
        }

        if (Schema::hasColumn('terms', 'activeTermSlot')) {
            Schema::table('terms', fn (Blueprint $table) => $table->dropColumn('activeTermSlot'));
        }
        if (Schema::hasColumn('grade_user_classe_subject_terms', 'studentGradeSlot')) {
            Schema::table('grade_user_classe_subject_terms', fn (Blueprint $table) => $table->dropColumn('studentGradeSlot'));
        }
    }
};
