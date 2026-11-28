<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Credential extends Model
{
    //

    protected $table = 'credentials';
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'password_hash', 'algorithm', 'password_updated_at',
        'last_login_at', 'failed_attempts', 'locked_until', 'updated_at',
    ];

    protected $hidden = ['password_hash'];
}
