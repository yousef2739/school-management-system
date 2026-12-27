<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AcademicYear extends Model
{
    protected $primaryKey = 'academicYearID';

    protected $fillable = ['name', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'closed_at' => 'immutable_datetime'];
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class, 'academic_year_terms', 'academicYearID', 'termID')
            ->withPivot('starts_on', 'ends_on');
    }
}
