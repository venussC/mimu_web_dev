<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AcademicPeriod extends Model
{
    //
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['institution_id', 'name', 'start_date', 'end_date', 'status'];
}
