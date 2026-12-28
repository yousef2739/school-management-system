<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicYearTerm extends Model
{
    protected $table = 'academic_year_terms';

    protected $primaryKey = 'termID';

    public $incrementing = false;

    public $timestamps = false;

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academicYearID');
    }
}
