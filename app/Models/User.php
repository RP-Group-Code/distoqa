<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Jetstream\HasTeams;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use HasTeams;
    use Notifiable;
    use TwoFactorAuthenticatable;

    public const APP_ROLES = [
        'Power Admin',
        'Finance',
        'Operations',
        'Warehouse',
        'Admin',
        'HC',
        'Salesman',
        'Driver',
        'User',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'role_id',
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
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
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
            'role_id' => 'integer',
        ];
    }

    public function appRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function officeBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'cabang_id')->withTrashed();
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function salesman(): HasOne
    {
        return $this->hasOne(Salesman::class, 'user_id');
    }

    public function isPowerAdmin(): bool
    {
        return in_array($this->appRoleName(), ['power admin', 'power_admin'], true);
    }

    public function usesMobileWorkspace(): bool
    {
        return $this->hasAppRole(['salesman', 'driver']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->appRoleName(), ['power admin', 'power_admin', 'admin'], true);
    }

    public function hasAppRole(string|array $roles): bool
    {
        $roleName = $this->appRoleName();
        $roles = collect((array) $roles)
            ->map(fn ($role) => strtolower(trim((string) $role)))
            ->all();

        return in_array($roleName, $roles, true);
    }

    private function appRoleName(): string
    {
        if (empty($this->role_id)) {
            return '';
        }

        $roleName = strtolower(trim((string) $this->appRole?->name));

        if ($roleName === '') {
            $roleName = strtolower(trim((string) Role::query()->whereKey($this->role_id)->value('name')));
        }

        return $roleName;
    }
}
