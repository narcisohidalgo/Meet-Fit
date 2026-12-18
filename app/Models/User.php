<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'apellidos',
        'tipo',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'es_administrador',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'es_administrador' => 'boolean',
    ];

    public function cambiarContrasena(string $password): void
    {
        $this->getConnection()->transaction(function () use ($password) {
            $this->password = Hash::make($password);
            $this->setRememberToken(Str::random(60));
            $this->save();
            $this->tokens()->delete();
        });
    }

    public function demandadas()
    {
        // Relacion de muchos a uno
        return $this->hasMany(Demandada::class, 'id_users', 'id');
    }

    public function participantes()
    {
        // Relacion de muchos a uno
        return $this->hasMany(Participante::class, 'id_users', 'id');
    }
}
