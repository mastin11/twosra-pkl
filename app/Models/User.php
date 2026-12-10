<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'no_hp',
        'avatar',
        'is_active',
        'must_change_password',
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
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    public function pembimbingDudi(): HasOne
    {
        return $this->hasOne(PembimbingDudi::class);
    }

    public function dashboardRoute(): string
    {
        return match (true) {
            $this->hasRole('admin') => 'admin.overview',
            $this->hasRole('koordinator') => 'koordinator.dashboard',
            $this->hasRole('guru') => 'guru.dashboard',
            $this->hasRole('dudi') => 'dudi.monitoring',
            $this->hasRole('siswa') => 'siswa.dashboard',
            default => 'dashboard',
        };
    }

    public function koordinatorJurusanId(): ?int
    {
        $guruId = $this->guru?->id;
        if (! $guruId) {
            return null;
        }

        return KoordinatorJurusan::where('guru_id', $guruId)
            ->whereHas('periode', fn ($q) => $q->where('status', 'aktif'))
            ->value('jurusan_id');
    }
}
