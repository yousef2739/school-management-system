<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrollment extends Model
{
    protected $primaryKey = 'enrollmentID';

    public $timestamps = false;

    protected $fillable = ['userID', 'classeID', 'academicYearID', 'is_current', 'started_at', 'ended_at'];

    protected function casts(): array
    {
        return [
            'academicYearID' => 'integer',
            'is_current' => 'boolean',
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
        ];
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classeID');
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academicYearID');
    }
}
