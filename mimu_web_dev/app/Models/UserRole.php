<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class UserRole extends Model
{
    //
      use HasUuids;

    protected $table = 'user_roles';
    public $timestamps = false;

    protected $fillable = ['user_id', 'role_id', 'institution_id', 'assigned_by', 'assigned_at', 'revoked_at'];
}
