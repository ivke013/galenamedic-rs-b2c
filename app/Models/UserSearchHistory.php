<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSearchHistory extends Model
{
    protected $table = 'user_search_history';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'query',
        'searched_at',
        'deleted_at',
        'store_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'store_id' => 'integer',
        'searched_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'user_id');
    }

    /**
     * Get recent search queries for a user (unique, most recent first), limited to N.
     */
    public static function recentForUser(int $userId, int $limit = 10): array
    {
        return static::query()
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderByDesc('searched_at')
            ->get()
            ->unique('query')
            ->take($limit)
            ->pluck('query')
            ->values()
            ->all();
    }

    /**
     * Record a search for the user and keep only the last N entries per user.
     */
    /** Minimum seconds between recording the same query for the same user (avoids duplicates on refresh). */
    private const RECORD_DEBOUNCE_SECONDS = 60;

    public static function record(int $userId, string $query, ?int $storeId = null, int $keepLast = 20): void
    {
        $query = trim($query);
        if ($query === '' || mb_strlen($query) > 200) {
            return;
        }

        $recentSame = static::query()
            ->where('user_id', $userId)
            ->where('query', $query)
            ->whereNull('deleted_at')
            ->where('searched_at', '>=', now()->subSeconds(self::RECORD_DEBOUNCE_SECONDS))
            ->exists();
        if ($recentSame) {
            return;
        }

        static::create([
            'user_id' => $userId,
            'query' => $query,
            'store_id' => $storeId,
        ]);

        $ids = static::query()
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderByDesc('searched_at')
            ->get()
            ->unique('query')
            ->take($keepLast)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            static::query()
                ->where('user_id', $userId)
                ->whereNull('deleted_at')
                ->whereNotIn('id', $ids)
                ->delete();
        }
    }
}
