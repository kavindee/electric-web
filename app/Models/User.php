<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'is_active',
        'theme_preference',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Only Super Admin, or an Admin / Manager whose role allows it. */
    public function canCancelSales(): bool
    {
        return $this->hasRole('Super Admin')
            || ($this->hasRole('Admin / Manager') && $this->can('cancel sales'));
    }

    /** Only Super Admin, or an Admin / Manager whose role allows it. */
    public function canEditDayEnd(): bool
    {
        return $this->hasRole('Super Admin')
            || ($this->hasRole('Admin / Manager') && $this->can('edit day-end'));
    }

    public function deniedPermissions()
    {
        return $this->belongsToMany(\Spatie\Permission\Models\Permission::class, 'user_denied_permissions');
    }
}
