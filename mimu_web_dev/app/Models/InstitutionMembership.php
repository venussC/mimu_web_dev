<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class InstitutionMembership extends Model
{
    //
    use HasUuids;

    const UPDATED_AT = null;

    protected $fillable = ['institution_id', 'user_id', 'status', 'start_date', 'end_date'];
}
