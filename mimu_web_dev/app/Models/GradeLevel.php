<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class GradeLevel extends Model
{
    //
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['institution_id', 'name', 'sort_order'];
}
