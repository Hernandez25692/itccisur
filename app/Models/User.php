<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (User $usuario) => $usuario->foto_perfil && Storage::disk('local')->delete($usuario->foto_perfil));
    }

    /** La ruta cambia con cada foto nueva para que el navegador no muestre la anterior. */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto_perfil
            ? route('profile.foto', ['user' => $this->id, 'v' => substr(md5($this->foto_perfil), 0, 8)])
            : null;
    }
}
