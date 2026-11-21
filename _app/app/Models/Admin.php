<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'user_name',
        'email',
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
        'is_super_admin' => 'boolean',
        'is_active' => 'boolean',
        'permissions' => 'array',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
    public function canAccess(string $permission): bool
    {
        return $this->is_active && ($this->is_super_admin || in_array($permission, $this->permissions ?? [], true));
    }
}
