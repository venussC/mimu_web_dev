<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Institution extends Model
{
    //
    use HasUuids;

    protected $fillable = ['name', 'code', 'status', 'time_zone', 'contact_email', 'contact_phone'];
}
