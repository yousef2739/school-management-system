<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Term extends Model
{
    use HasFactory ;
    protected $primaryKey = "termID";
    protected $fillable = [
        "termName" ,
        "active"
    ];

    public function yearAssignment(): HasOne
    {
        return $this->hasOne(AcademicYearTerm::class, 'termID');
    }

    public function closure(): HasOne
    {
        return $this->hasOne(AcademicTermClosure::class, 'termID');
    }
}
