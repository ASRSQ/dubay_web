<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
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
            'dashboard_access' => 'array',
        ];
    }

    public function isDashboardAdmin(): bool
    {
        $email = config(app()->environment('production') ? 'dubay.production_admin_email' : 'dubay.homologation_admin_email');

        return ($email && $this->email === $email)
            || ($this->dashboard_access['role'] ?? null) === 'admin';
    }

    public function dashboardRoute(): ?string
    {
        if ($this->isDashboardAdmin()) {
            return 'admin.dashboard';
        }

        $access = $this->dashboard_access;
        $units = $access['units'] ?? [];
        if (! is_array($units) || ! $units || array_diff($units, ['santa_quiteria', 'sobral'])) {
            return null;
        }

        return match ($access['role'] ?? '') {
            'manager' => 'panel',
            'barber' => count($units) === 1 && str_starts_with($access['professional'] ?? '', $units[0].':') ? 'panel' : null,
            default => null,
        };
    }
}
