<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
   
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'name', 'last_name', 'email', 'phone', 'status',
        'must_change_password', 'terms_accepted', 'preferred_language',
    ];

    protected function casts(): array
    {
        return [
            'must_change_password' => 'boolean',
            'terms_accepted'       => 'boolean',
        ];
    }

    /** La contraseña no está en users: vive en la tabla credentials. */
    public function credential(): HasOne
    {
        return $this->hasOne(Credential::class, 'user_id');
    }

    public function getAuthPassword(): string
    {
        return $this->credential?->password_hash ?? '';
    }

    /** Esta base no tiene columna remember_token. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /** Roles vigentes (no revocados). */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['institution_id', 'assigned_at', 'revoked_at'])
            ->wherePivotNull('revoked_at');
    }

    public function hasRole(string $code): bool
    {
        return $this->roles->contains('code', $code);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(InstitutionMembership::class);
    }

    public function fullName(): string
    {
        return trim($this->name.' '.$this->last_name);
    }
}
