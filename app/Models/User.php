<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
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
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    /**
     * Ime i prezime (first_name + last_name, ili name ako nisu popunjeni).
     */
    public function getFullNameAttribute(): string
    {
        if ($this->first_name || $this->last_name) {
            return trim($this->first_name . ' ' . $this->last_name) ?: $this->name;
        }
        return $this->name ?? '';
    }

    /**
     * Inicijali za prikaz kada korisnik nema avatar (prvo slovo imena + prezimenа, ili prva dva slova name).
     */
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

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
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

    /**
     * @return array<int, string>
     */
    public function getRecoveryCodes(): array
    {
        if (empty($this->two_factor_recovery_codes)) {
            return [];
        }
        try {
            $decrypted = \Illuminate\Support\Facades\Crypt::decryptString($this->two_factor_recovery_codes);
            return json_decode($decrypted, true) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function setRecoveryCodes(array $codes): void
    {
        $this->two_factor_recovery_codes = \Illuminate\Support\Facades\Crypt::encryptString(json_encode($codes));
        $this->save();
    }
}
