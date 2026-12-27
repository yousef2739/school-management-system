<?php

namespace App\Support;

use App\Models\Term;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AcademicCalendar
{
    public static function activeYearId(): ?int
    {
        $id = DB::table('academic_calendar')->where('slot', 'school')->value('activeAcademicYearID');

        return $id === null ? null : (int) $id;
    }

    public static function lock(bool $exclusive = false): ?int
    {
        $row = DB::table('academic_calendar')->where('slot', 'school')
            ->lock($exclusive)->firstOrFail();

        return $row->activeAcademicYearID === null ? null : (int) $row->activeAcademicYearID;
    }

    public static function termsFor(?int $yearId): Builder
    {
        return $yearId === null
            ? Term::whereDoesntHave('yearAssignment')
            : Term::whereHas('yearAssignment', fn (Builder $query) => $query->where('academicYearID', $yearId));
    }
}
