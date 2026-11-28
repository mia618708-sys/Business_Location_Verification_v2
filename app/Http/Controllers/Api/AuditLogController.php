<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    /**
     * Paginated immutable activity logs with customizable row count and search.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(5, (int) $request->input('per_page', 25)));

        $query = AuditLog::with('user:id,name,email')
            ->orderByDesc('id');

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($entityType = $request->input('entity_type')) {
            $query->where('entity_type', $entityType);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('entity_type', 'like', "%{$search}%")
                    ->orWhere('entity_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $logs = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    /**
     * User Performance, Gamified Leaderboard & Versus Battle Matrix.
     * Optimized with direct SQL aggregation and short-term cache for instant millisecond load.
     */
    public function userPerformance(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);
        $cacheKey = "leaderboard_stats_{$days}";

        $data = Cache::remember($cacheKey, 15, function () use ($days) {
            $since = $days > 0 ? now()->subDays($days)->startOfDay() : null;

            $users = User::orderBy('name')->get(['id', 'name', 'email', 'role']);

            // 1. Fast SQL Aggregation for User Action Counts
            $userStatsQuery = DB::table('audit_logs')
                ->select([
                    'user_id',
                    'action',
                    DB::raw('COUNT(id) as total_count'),
                    DB::raw('MAX(created_at) as last_active_at'),
                ])
                ->whereNotNull('user_id');

            if ($since) {
                $userStatsQuery->where('created_at', '>=', $since);
            }

            $userStats = $userStatsQuery->groupBy('user_id', 'action')->get();
            $groupedByUser = $userStats->groupBy('user_id');

            // 2. Fast SQL Aggregation for 14-Day Timeline per User
            $timelineSince = now()->subDays(14)->startOfDay();
            $dailyStats = DB::table('audit_logs')
                ->select([
                    'user_id',
                    DB::raw('DATE(created_at) as log_date'),
                    DB::raw('COUNT(id) as daily_count'),
                ])
                ->whereNotNull('user_id')
                ->where('created_at', '>=', $timelineSince)
                ->groupBy('user_id', DB::raw('DATE(created_at)'))
                ->get()
                ->groupBy('user_id');

            // 3. Build User Performance Array
            $userPerformance = $users->map(function ($user) use ($groupedByUser, $dailyStats) {
                $actions = $groupedByUser->get($user->id, collect());

                $verifications = (int) ($actions->firstWhere('action', 'FIELD_VERIFICATION_SUBMITTED')->total_count ?? 0);
                $merges = (int) $actions->whereIn('action', ['BUSINESS_BULK_MERGED', 'BUSINESS_MERGED'])->sum('total_count');
                $scraping = (int) $actions->whereIn('action', ['SCRAPER_INGEST_RECEIVED', 'SCRAPER_NO_COORD_REPORTED'])->sum('total_count');
                $imports = (int) $actions->whereIn('action', ['IMPORT_COMMITTED', 'IMPORT_UPLOADED'])->sum('total_count');
                $logins = (int) $actions->whereIn('action', ['LOGIN', 'LOGOUT'])->sum('total_count');
                $total = (int) $actions->sum('total_count');
                $other = max(0, $total - ($verifications + $merges + $scraping + $imports + $logins));

                // Gamified XP formula (Login/Logout = 0 XP)
                $xp = ($verifications * 100) + ($merges * 30) + ($scraping * 10) + ($imports * 150) + ($other * 5);

                // Tier Calculation
                $tier = match (true) {
                    $xp >= 5000 => ['name' => 'Grandmaster Surveyor', 'badge' => '👑', 'color' => '#8E4E00', 'bg' => '#FFE082'],
                    $xp >= 2500 => ['name' => 'Master Spasial', 'badge' => '🏆', 'color' => '#006194', 'bg' => '#DDF2FC'],
                    $xp >= 1000 => ['name' => 'Senior Verifikator', 'badge' => '🎖️', 'color' => '#306900', 'bg' => '#E8F5E9'],
                    $xp >= 500 => ['name' => 'Field Operative', 'badge' => '⚡', 'color' => '#5C6BC0', 'bg' => '#E8EAF6'],
                    $xp >= 100 => ['name' => 'Junior Scout', 'badge' => '🎯', 'color' => '#78909C', 'bg' => '#ECEFF1'],
                    default => ['name' => 'Rookie Operator', 'badge' => '🔰', 'color' => '#9E9E9E', 'bg' => '#FAFAFA'],
                };

                // 14-day daily counts
                $userDaily = $dailyStats->get($user->id, collect());
                $dailyCounts = [];
                for ($i = 13; $i >= 0; $i--) {
                    $dateStr = now()->subDays($i)->format('Y-m-d');
                    $dailyCounts[$dateStr] = (int) ($userDaily->firstWhere('log_date', $dateStr)->daily_count ?? 0);
                }

                $lastActiveAt = $actions->max('last_active_at');

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'xp' => $xp,
                    'tier' => $tier,
                    'total_actions' => $total,
                    'metrics' => [
                        'verifications' => $verifications,
                        'merges' => $merges,
                        'scraping' => $scraping,
                        'imports' => $imports,
                        'logins' => $logins,
                        'other' => $other,
                    ],
                    'daily_activity' => $dailyCounts,
                    'last_active_at' => $lastActiveAt,
                ];
            })->sortByDesc('xp')->values();

            // Calculate rankings
            $ranked = $userPerformance->map(function ($item, $idx) {
                $item['rank'] = $idx + 1;

                return $item;
            });

            // 4. Overall Action Distribution Across Whole Team
            $actionDistQuery = DB::table('audit_logs')
                ->select(['action', DB::raw('COUNT(id) as count')]);
            if ($since) {
                $actionDistQuery->where('created_at', '>=', $since);
            }
            $actionDistribution = $actionDistQuery->groupBy('action')->orderByDesc('count')->get();

            // 5. Total log count
            $totalLogQuery = DB::table('audit_logs');
            if ($since) {
                $totalLogQuery->where('created_at', '>=', $since);
            }
            $totalLogs = $totalLogQuery->count();

            // 6. Team 14-Day Timeline
            $teamDailyQuery = DB::table('audit_logs')
                ->select([
                    DB::raw('DATE(created_at) as log_date'),
                    DB::raw('COUNT(id) as count'),
                ])
                ->where('created_at', '>=', $timelineSince)
                ->groupBy(DB::raw('DATE(created_at)'))
                ->get();

            $teamDailyTimeline = [];
            for ($i = 13; $i >= 0; $i--) {
                $dateStr = now()->subDays($i)->format('Y-m-d');
                $teamDailyTimeline[$dateStr] = (int) ($teamDailyQuery->firstWhere('log_date', $dateStr)->count ?? 0);
            }

            return [
                'leaderboard' => $ranked,
                'total_logs' => $totalLogs,
                'action_distribution' => $actionDistribution,
                'team_timeline' => $teamDailyTimeline,
                'days_range' => $days,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
