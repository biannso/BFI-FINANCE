<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'company_name', 'username', 'email', 'password', 'role', 'status', 'password_reset_required'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLES = ['admin', 'support_staff', 'operational_staff', 'operation_manager', 'vendor'];

    public const STATUSES = ['pending', 'active', 'inactive', 'suspended'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (! in_array($user->role, self::ROLES, true)) {
                throw ValidationException::withMessages(['role' => 'The selected role is invalid.']);
            }

            if (! in_array($user->status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => 'The selected account status is invalid.']);
            }
        });
    }

    public function vendorProfile(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function accountActivities(): HasMany
    {
        return $this->hasMany(AccountActivity::class, 'target_user_id');
    }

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
            'password_reset_required' => 'boolean',
        ];
    }
}
