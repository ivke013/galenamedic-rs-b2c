<?php

namespace Modules\Customer\App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Modules\UserManager\App\Models\User;

/**
 * Customer Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Customer može biti registrovan korisnik (user_id) ili gost (null)
 * - Translatable content ready (JSON strukture po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Relationship sa User modelom za registrovan korisnike
 * - Address management (billing/shipping addresses)
 * 
 * @package Modules\Customer\App\Models
 */
class Customer extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id', // Nullable - null za guest customers
        'first_name', // JSON structure for translations (optional)
        'last_name', // JSON structure for translations (optional)
        'email',
        'phone',
        'company', // Optional company name
        'tax_id', // Optional tax ID
        'billing_address', // JSON structure for billing address
        'shipping_address', // JSON structure for shipping address
        'notes', // Internal notes about customer
        'status', // active, inactive, blocked
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'first_name' => 'array',
        'last_name' => 'array',
        'billing_address' => 'array',
        'shipping_address' => 'array',
        'user_id' => 'integer',
    ];

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['email', 'phone', 'status', 'billing_address', 'shipping_address'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CUSTOMER);
    }

    /**
     * Get user relationship (for registered customers)
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if customer is guest
     * 
     * @return bool
     */
    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Check if customer is registered
     * 
     * @return bool
     */
    public function isRegistered(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * Get full name (translatable)
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string
     */
    public function getFullName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $firstName = $this->first_name[$locale] ?? $this->first_name[config('app.fallback_locale', 'en')] ?? '';
        $lastName = $this->last_name[$locale] ?? $this->last_name[config('app.fallback_locale', 'en')] ?? '';
        
        return trim($firstName . ' ' . $lastName);
    }

    /**
     * Get billing address
     * 
     * @return array|null
     */
    public function getBillingAddress(): ?array
    {
        return $this->billing_address;
    }

    /**
     * Get shipping address
     * 
     * @return array|null
     */
    public function getShippingAddress(): ?array
    {
        return $this->shipping_address ?? $this->billing_address;
    }

    /**
     * Create customer from user
     * 
     * @param User $user
     * @return self
     */
    public static function fromUser(User $user): self
    {
        return self::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'first_name' => ['en' => $user->name], // Default to English
            'last_name' => ['en' => ''],
            'status' => 'active',
        ]);
    }

    /**
     * Create guest customer
     * 
     * @param array $data Customer data
     * @return self
     */
    public static function createGuest(array $data): self
    {
        return self::create([
            'user_id' => null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'first_name' => $data['first_name'] ?? ['en' => $data['name'] ?? ''],
            'last_name' => $data['last_name'] ?? ['en' => ''],
            'billing_address' => $data['billing_address'] ?? null,
            'shipping_address' => $data['shipping_address'] ?? null,
            'status' => 'active',
        ]);
    }
}
