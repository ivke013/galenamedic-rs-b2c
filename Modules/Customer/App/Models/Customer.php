<?php

namespace Modules\Customer\App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Modules\UserManager\App\Models\User;
use Spatie\Activitylog\LogOptions;

/**
 * Customer Model
 *
 * ARHITEKTONSKI PRINCIPI:
 * - Customer može biti registrovan korisnik (user_id) ili gost (null)
 * - Translatable content ready (JSON strukture po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Relationship sa User modelom za registrovan korisnike
 * - Address management (billing/shipping addresses)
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
        'store_id',
        'customer_group_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'company',
        'tax_id',
        'zip',
        'country',
        'state',
        'website',
        'email_verified_at',
        'date_of_birth',
        'gender',
        'billing_address',
        'shipping_address',
        'notes',
        'status',
        'store_credit_balance',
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
        'customer_group_id' => 'integer',
        'email_verified_at' => 'datetime',
        'date_of_birth' => 'date',
        'store_credit_balance' => 'integer',
    ];

    /**
     * Configure activity log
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
     * Get the store that owns the customer.
     */
    public function store()
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class);
    }

    /**
     * Get the customer group.
     */
    public function customerGroup()
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    /**
     * Get the country (customers.country stores country code, references countries.code).
     */
    public function countryRelation()
    {
        return $this->belongsTo(\Modules\Core\App\Entities\Country::class, 'country', 'code');
    }

    /**
     * Get orders for this customer.
     */
    public function orders()
    {
        return $this->hasMany(\Modules\Orders\App\Models\Order::class, 'customer_id');
    }

    /**
     * Get wishlist items for this customer.
     */
    public function wishlistItems()
    {
        return $this->hasMany(WishlistItem::class);
    }

    /**
     * Check if customer is guest
     */
    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Check if customer is registered
     */
    public function isRegistered(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * Get full name (translatable)
     *
     * @param  string|null  $locale  Locale code (default: current locale)
     */
    public function getFullName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $firstName = $this->first_name[$locale] ?? $this->first_name[config('app.fallback_locale', 'en')] ?? '';
        $lastName = $this->last_name[$locale] ?? $this->last_name[config('app.fallback_locale', 'en')] ?? '';

        return trim($firstName.' '.$lastName);
    }

    /**
     * Get billing address
     */
    public function getBillingAddress(): ?array
    {
        return $this->billing_address;
    }

    /**
     * Get shipping address
     */
    public function getShippingAddress(): ?array
    {
        return $this->shipping_address ?? $this->billing_address;
    }

    /**
     * Create customer from user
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
     * @param  array  $data  Customer data
     */
    public static function createGuest(array $data): self
    {
        $locale = config('app.fallback_locale', 'en');
        $firstName = $data['first_name'] ?? null;
        if (is_string($firstName)) {
            $firstName = $firstName ? [$locale => $firstName] : null;
        } elseif (! is_array($firstName)) {
            $firstName = $data['name'] ?? null ? [$locale => $data['name']] : null;
        }
        $lastName = $data['last_name'] ?? null;
        if (is_string($lastName)) {
            $lastName = $lastName ? [$locale => $lastName] : null;
        } elseif (! is_array($lastName)) {
            $lastName = null;
        }

        return self::create([
            'store_id' => $data['store_id'] ?? null,
            'user_id' => null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'billing_address' => $data['billing_address'] ?? null,
            'shipping_address' => $data['shipping_address'] ?? null,
            'status' => 'active',
        ]);
    }
}
