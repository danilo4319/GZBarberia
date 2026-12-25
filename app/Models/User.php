<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'rol', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROL_ADMIN = 'admin';
    public const ROL_BARBERO = 'barbero';
    public const ROL_CLIENTE = 'cliente';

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
            'activo' => 'boolean',
        ];
    }

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class);
    }

    public function cortesRegistrados(): HasMany
    {
        return $this->hasMany(HistorialCorte::class, 'registrado_por');
    }

    public function tarjetasCanjeadas(): HasMany
    {
        return $this->hasMany(Tarjeta::class, 'canjeada_por');
    }

    public function esAdminOBarbero(): bool
    {
        return $this->activo && in_array($this->rol, [self::ROL_ADMIN, self::ROL_BARBERO], true);
    }

    public function esAdmin(): bool
    {
        return $this->activo && $this->rol === self::ROL_ADMIN;
    }
}
