<?php

namespace Modules\UserManager\App\Models;

use Modules\UserManager\App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Model korisnika: auth, uloge (Spatie), soft delete, profil (ime, email, adresa, avatar), podešavanja (notifikacije, privatnost), 2FA.
 */
class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    /** Polja koja se mogu masovno dodeliti. */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'backup_email',
        'status',
        'password',
        'activity_log_read_at',
        'address',
        'city',
        'zip_code',
        'country',
        'contact_1',
        'contact_2',
        'website',
        'jmbg',
        'avatar',
        'notify_on_login',
        'notify_on_failed_login',
        'notify_on_password_change',
        'visibility_name',
        'hide_email',
        'analytics_cookies_consent',
        'two_factor_confirmed_at',
    ];

    public function getFullNameAttribute(): string
    {
        if ($this->first_name || $this->last_name) {
            return trim($this->first_name . ' ' . $this->last_name) ?: $this->name;
        }
        return $this->name ?? '';
    }

    public function getInitialsAttribute(): string
    {
        if ($this->first_name || $this->last_name) {
            $a = mb_substr(trim($this->first_name ?? ''), 0, 1);
            $b = mb_substr(trim($this->last_name ?? ''), 0, 1);
            $initials = $a . $b;
            if ($initials !== '') {
                return mb_strtoupper($initials);
            }
        }
        $name = trim($this->name ?? '');
        if ($name === '') {
            return '?';
        }
        return mb_strtoupper(mb_substr($name, 0, 2));
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activity_log_read_at' => 'datetime',
        'notify_on_login' => 'boolean',
        'notify_on_failed_login' => 'boolean',
        'notify_on_password_change' => 'boolean',
        'hide_email' => 'boolean',
        'analytics_cookies_consent' => 'boolean',
        'two_factor_confirmed_at' => 'datetime',
        'status' => UserStatus::class,
    ];

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \Illuminate\Auth\Notifications\VerifyEmail);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function routeNotificationForMail(): string
    {
        if (app()->bound('password_reset.send_to')) {
            return app('password_reset.send_to');
        }
        return $this->email;
    }

    protected static function newFactory()
    {
        return \Modules\UserManager\Database\Factories\UserFactory::new();
    }

    public function sessions()
    {
        return $this->hasMany(UserSession::class);
    }

    public function latestSession()
    {
        return $this->hasOne(UserSession::class)->latestOfMany('last_activity');
    }

    /**
     * Route model binding: uključi i soft-obrisane korisnike da admin može da otvori pregled/aktivnost obrisanog.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? $this->getRouteKeyName();

        return static::withTrashed()->where($field, $value)->firstOrFail();
    }
}
