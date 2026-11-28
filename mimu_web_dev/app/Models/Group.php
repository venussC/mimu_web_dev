<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    //
     use HasUuids;

    public $timestamps = false;

    protected $fillable = ['institution_id', 'grade_id', 'academic_period_id', 'name', 'status'];

    public function grade(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'grade_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
