<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcademicIntegrityCheck
{
    public function blockingIssues(): array
    {
        $activeTerms = DB::table('terms')->where('active', 'yes')->count();

        return [
            'Duplicate student grade groups' => $this->duplicateGroups(
                DB::table('grade_user_classe_subject_terms')->where('role', 'student'),
                ['userID', 'classeID', 'subjectID', 'termID'],
            ),
            'Duplicate teacher/class/subject groups' => $this->duplicateGroups(
                DB::table('subject_teacher_classes'), ['userID', 'classeID', 'subjectID'],
            ),
            'Duplicate teacher/class groups' => $this->duplicateGroups(
                DB::table('classe_teachers'), ['userID', 'classeID'],
            ),
            'Duplicate teacher/subject groups' => $this->duplicateGroups(
                DB::table('subject_teachers'), ['userID', 'subjectID'],
            ),
            'Active terms when more than one is active' => $activeTerms > 1 ? $activeTerms : 0,
        ];
    }

    public function enrollmentIssues(): array
    {
        $counts = DB::table('users')->selectRaw('classeID, COUNT(*) AS enrollment')
            ->where('role', 'student')->whereNotNull('classeID')->groupBy('classeID');
        $classes = DB::table('classes')->leftJoinSub($counts, 'student_counts', 'student_counts.classeID', '=', 'classes.classeID');

        return [
            'Classes with a stale enrollment count' => (clone $classes)
                ->whereRaw('classes.nbrStud <> COALESCE(student_counts.enrollment, 0)')->count(),
            'Classes whose enrollment exceeds capacity' => (clone $classes)
                ->whereRaw('classes.maxNbrStud < COALESCE(student_counts.enrollment, 0)')->count(),
            'Students without a class' => DB::table('users')->where('role', 'student')->whereNull('classeID')->count(),
        ];
    }

    public function ensureCanMigrate(): void
    {
        $issues = array_filter($this->blockingIssues());
        if ($issues === []) {
            return;
        }

        $details = [];
        foreach ($issues as $label => $count) {
            $details[] = "{$label}: {$count}";
        }

        throw new RuntimeException('Academic integrity migration stopped. Review conflicts with school:check-integrity before retrying. '.implode('. ', $details).'.');
    }

    private function duplicateGroups(Builder $query, array $columns): int
    {
        $groups = $query->select($columns)->groupBy($columns)->havingRaw('COUNT(*) > 1');

        return DB::query()->fromSub($groups, 'duplicate_groups')->count();
    }
}
