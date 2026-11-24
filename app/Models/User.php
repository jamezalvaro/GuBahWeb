<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // INI BARIS YANG HILANG: Mendaftarkan kolom yang diizinkan untuk diisi
    protected $fillable = [
        'name', 
        'email', 
        'password', 
        'role'
    ];

    // Menyembunyikan data sensitif agar tidak bocor ke Vue/Inertia
    protected $hidden = [
        'password',
        'role',
        'remember_token'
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
        ];
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }
}