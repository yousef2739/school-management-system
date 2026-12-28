<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Classe;
use App\Models\Grade;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DemoSchool
{
    public function create(): array
    {
        return DB::transaction(function () {
            $credentials = [];
            foreach (['admin' => 'Administrator', 'teacher' => 'Teacher', 'student' => 'Student'] as $role => $label) {
                $credentials[$role] = ['role' => $label, 'email' => $role.'@'.DemoAccess::DOMAIN, 'password' => bin2hex(random_bytes(16))];
            }

            $this->referenceData();
            [$previous, $current, $terms] = $this->calendar();
            $rooms = [];
            foreach (['Cedar Studio' => 12, 'Atlas Room' => 8, 'Harbor Lab' => 14, 'Summit Room' => 10, 'Willow Studio' => 12, 'Orchard Lab' => 16] as $name => $capacity) {
                $rooms[] = Classe::create([
                    'roomNbr' => $name, 'maxNbrStud' => $capacity, 'nbrStud' => 0, 'languageID' => 1,
                    'sectionID' => 1, 'certificateDepartmentID' => 1, 'schoolarYear' => '2026',
                ]);
            }
            $subjects = [];
            foreach (['Mathematics', 'World Literature', 'Earth Science', 'Digital Media', 'Modern History'] as $name) {
                $subject = Subject::create(['subjectName' => $name]);
                $subject->certificateDepartments()->attach(1);
                $subjects[] = $subject;
            }
            $this->account('Rowan', 'Ellis', 'admin', 'admin', 0, $credentials['admin']['password']);
            $teachers = [];
            foreach ([['Jordan', 'Hayes'], ['Noor', 'Reyes'], ['Morgan', 'Chen'], ['Sage', 'Blake']] as $index => [$first, $last]) {
                $teachers[] = $this->account($first, $last, 'teacher', $index === 0 ? 'teacher' : 'teacher-'.$index, 1 + $index, $index === 0 ? $credentials['teacher']['password'] : null);
            }
            $this->assign($current, $teachers[0], $rooms[1], $subjects[3]);
            $firstNames = ['Avery', 'Samira', 'Elliot', 'Milo', 'Taylor', 'Harper', 'Jules', 'Drew', 'Riley', 'Amara', 'Kai', 'Lena', 'Remy', 'Devon', 'Parker', 'Nico', 'Alex', 'Logan', 'Jaime', 'Mika', 'Zoe', 'Will', 'Bri', 'Casey'];
            $lastNames = ['Morgan', 'Bell', 'Reed', 'Scott', 'Fox', 'Shaw', 'Hale', 'Lee'];

            foreach ([7, 6, 8, 5, 4, 3] as $roomIndex => $count) {
                $room = $rooms[$roomIndex];
                $primary = $teachers[$roomIndex % count($teachers)];
                $secondary = $teachers[($roomIndex + 1) % count($teachers)];
                $mainSubject = $subjects[$roomIndex % count($subjects)];
                $secondSubject = $subjects[($roomIndex + 1) % count($subjects)];
                foreach ([$previous, $current] as $year) {
                    $this->assign($year, $primary, $room, $mainSubject);
                    $this->assign($year, $secondary, $room, $secondSubject);
                }
                $room->update(['nbrStud' => $count]);

                for ($index = 0; $index < $count; $index++) {
                    $number = $roomIndex * 8 + $index;
                    $student = $this->account(
                        $firstNames[$number % count($firstNames)], $lastNames[$number % count($lastNames)], 'student',
                        $number === 0 ? 'student' : 'student-'.$number, 10 + $number,
                        $number === 0 ? $credentials['student']['password'] : null, $room,
                    );
                    $past = $student->enrollments()->create([
                        'academicYearID' => $previous->getKey(), 'classeID' => $room->getKey(),
                        'is_current' => false, 'started_at' => '2025-09-03 09:00:00', 'ended_at' => '2026-06-30 16:00:00',
                    ]);
                    $month = $roomIndex === 5 ? '11' : ($roomIndex % 2 ? '10' : '09');
                    $enrollment = $student->enrollments()->create([
                        'academicYearID' => $current->getKey(), 'classeID' => $room->getKey(), 'started_at' => "2026-{$month}-03 09:00:00",
                    ]);
                    $this->recordGrade($past, $primary, $mainSubject, $terms[0], 63 + ($number * 3) % 27);
                    $this->recordGrade($past, $secondary, $secondSubject, $terms[1], 76 + ($number * 2) % 19);
                    if ($index !== $count - 1) {
                        $this->recordGrade($enrollment, $primary, $mainSubject, $terms[2], $number === 1 ? 0 : 81 + $number % 14);
                    }
                    if ($index % 2 === 0) {
                        $this->recordGrade($enrollment, $secondary, $secondSubject, $terms[2], 89 + $number % 8);
                    }
                }
            }

            return array_values($credentials);
        });
    }

    private function referenceData(): void
    {
        DB::table('genders')->insert([['genderID' => 1, 'genderName' => 'Female'], ['genderID' => 2, 'genderName' => 'Male']]);
        DB::table('nationalities')->insert(['nationalityID' => 1, 'nationalityName' => 'Demo']);
        DB::table('languages')->insert(['languageID' => 1, 'languageName' => 'English']);
        DB::table('sections')->insert(['sectionID' => 1, 'sectionName' => 'A']);
        DB::table('certificates')->insert(['certificateID' => 1, 'certificateName' => 'Secondary']);
        DB::table('departments')->insert(['departmentID' => 1, 'departmentName' => 'General Studies', 'code' => 'GS']);
        DB::table('certificate_departments')->insert(['certificateDepartmentID' => 1, 'certificateID' => 1, 'departmentID' => 1]);
    }

    private function calendar(): array
    {
        $previous = AcademicYear::create(['name' => '2025–2026', 'starts_on' => '2025-09-01', 'ends_on' => '2026-06-30']);
        $previous->forceFill(['closed_at' => '2026-07-01 09:00:00'])->save();
        $current = AcademicYear::create(['name' => '2026–2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        DB::table('academic_calendar')->where('slot', 'school')->update(['activeAcademicYearID' => $current->getKey()]);

        $terms = [];
        foreach ([
            [$previous, 'Autumn Term', '2025-09-01', '2025-12-31', 'no'],
            [$previous, 'Spring Term', '2026-01-01', '2026-06-30', 'no'],
            [$current, 'Autumn Term', '2026-09-01', '2026-12-31', 'yes'],
            [$current, 'Spring Term', '2027-01-01', '2027-06-30', 'no'],
        ] as [$year, $name, $start, $end, $active]) {
            $term = Term::create(['termName' => $name, 'active' => $active]);
            $year->terms()->attach($term, ['starts_on' => $start, 'ends_on' => $end]);
            $terms[] = $term;
        }

        return [$previous, $current, $terms];
    }

    private function account(string $first, string $last, string $role, string $login, int $number, ?string $password, ?Classe $room = null): User
    {
        return User::create([
            'fName' => $first, 'lName' => $last, 'role' => $role,
            'email' => $login.'@'.DemoAccess::DOMAIN, 'password' => $password ?? bin2hex(random_bytes(16)),
            'father' => 'Demo', 'mother' => 'Demo', 'address' => 'Synthetic school address',
            'phone' => (string) (71000000 + $number), 'birthdate' => '2000-01-01',
            'genderID' => 1 + $number % 2, 'nationalityID' => 1, 'classeID' => $room?->getKey(),
        ]);
    }

    private function assign(AcademicYear $year, User $teacher, Classe $room, Subject $subject): void
    {
        DB::table('teacher_year_assignments')->insert([
            'academicYearID' => $year->getKey(), 'userID' => $teacher->getKey(),
            'classeID' => $room->getKey(), 'subjectID' => $subject->getKey(), 'created_at' => $year->starts_on,
        ]);
    }

    private function recordGrade(StudentEnrollment $enrollment, User $teacher, Subject $subject, Term $term, int $score): void
    {
        $grade = Grade::create(['grade' => $score]);
        $link = [
            'gradeID' => $grade->getKey(), 'classeID' => $enrollment->classeID,
            'subjectID' => $subject->getKey(), 'termID' => $term->getKey(),
        ];
        DB::table('grade_user_classe_subject_terms')->insert([
            $link + ['userID' => $enrollment->userID, 'role' => 'student'],
            $link + ['userID' => $teacher->getKey(), 'role' => 'teacher'],
        ]);
        DB::table('grade_enrollments')->insert(['gradeID' => $grade->getKey(), 'enrollmentID' => $enrollment->getKey()]);
    }
}
