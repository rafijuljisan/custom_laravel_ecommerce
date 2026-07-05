<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class SearchLog extends Model
{
    protected $fillable = [
        'query',
        'query_normalized',
        'user_id',
        'session_id',
        'results_count',
    ];

    /**
     * Record a search event. Keeps the raw query for display and a
     * normalized version for grouping/popularity aggregation.
     */
    public static function record(string $query, int $resultsCount, ?int $userId, ?string $sessionId): void
    {
        $query = trim($query);

        if ($query === '') {
            return;
        }

        static::create([
            'query'            => $query,
            'query_normalized' => mb_strtolower($query),
            'user_id'          => $userId,
            'session_id'       => $userId ? null : $sessionId,
            'results_count'    => $resultsCount,
        ]);
    }

    /**
     * Most recent distinct searches for a given user (logged-in) or
     * session (guest), newest first.
     */
    public static function recentFor(?int $userId, ?string $sessionId, int $limit = 6): \Illuminate\Support\Collection
    {
        $query = static::query()
            ->select('query', 'query_normalized')
            ->selectRaw('MAX(created_at) as last_searched_at')
            ->when($userId, fn (Builder $q) => $q->where('user_id', $userId))
            ->when(! $userId, fn (Builder $q) => $q->where('session_id', $sessionId))
            ->groupBy('query', 'query_normalized')
            ->orderByDesc('last_searched_at')
            ->limit($limit)
            ->get();

        return $query->pluck('query');
    }

    /**
     * Clear history for a given user or session.
     */
    public static function clearFor(?int $userId, ?string $sessionId): void
    {
        static::query()
            ->when($userId, fn (Builder $q) => $q->where('user_id', $userId))
            ->when(! $userId, fn (Builder $q) => $q->where('session_id', $sessionId))
            ->delete();
    }

    /**
     * Top searched terms across all users in the last N days,
     * excluding zero-result dead-end queries.
     */
    public static function popular(int $days = 30, int $limit = 8): \Illuminate\Support\Collection
    {
        return static::query()
            ->select('query_normalized')
            ->selectRaw('MAX(query) as query') // keep a representative original casing
            ->selectRaw('COUNT(*) as search_count')
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->where('results_count', '>', 0)
            ->groupBy('query_normalized')
            ->orderByDesc('search_count')
            ->limit($limit)
            ->get()
            ->pluck('query');
    }
}
