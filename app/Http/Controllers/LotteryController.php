<?php

namespace App\Http\Controllers;

use App\Models\TripWish;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class LotteryController extends Controller
{
    public function yushan(Request $request)
    {
        $minWishDate = Carbon::today()->addDays(5)->toDateString();
        $eligibleWishes = TripWish::query()
            ->whereNotNull('wished_date')
            ->whereDate('wished_date', '>=', $minWishDate);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'duration' => ['nullable', Rule::in(['single', 'overnight'])],
            'month' => ['nullable', 'date_format:Y-m'],
            'group' => ['nullable', Rule::in(['self', 'guided'])],
            'sort' => ['nullable', Rule::in(['date', 'popular'])],
            'wish' => ['nullable', 'integer', 'min:1'],
        ]);
        $selectedWishId = isset($filters['wish']) ? (int) $filters['wish'] : null;
        unset($filters['wish']);
        $filters['q'] = trim($filters['q'] ?? '');
        $hasFilters = collect($filters)->except('sort')->filter()->isNotEmpty();
        $filteredWishes = clone $eligibleWishes;
        if ($selectedWishId) {
            $filteredWishes->whereKey($selectedWishId);
        }

        if ($filters['q'] !== '') {
            // Treat LIKE wildcards as literal characters in search terms.
            $keyword = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $filteredWishes->where(function ($query) use ($keyword) {
                $query->whereRaw("mountain LIKE ? ESCAPE '!'", [$keyword])
                    ->orWhereRaw("note LIKE ? ESCAPE '!'", [$keyword])
                    ->orWhereHas('user', fn ($user) => $user->whereRaw("name LIKE ? ESCAPE '!'", [$keyword]));
            });
        }
        if (! empty($filters['month'])) {
            $month = Carbon::createFromFormat('!Y-m', $filters['month']);
            $filteredWishes->whereDate('wished_date', '>=', $month->toDateString())
                ->whereDate('wished_date', '<=', $month->endOfMonth()->toDateString());
        }
        if (! empty($filters['duration'])) {
            if ($filters['duration'] === 'overnight') {
                $filteredWishes->where('guided_days', '>=', 2);
            } else {
                $filteredWishes->where('route_mode', 'single')
                    ->where(fn ($query) => $query->whereNull('guided_days')->orWhere('guided_days', '<=', 1));
            }
        }
        if (! empty($filters['group'])) {
            $filteredWishes->where('homepage_group', $filters['group']);
        }

        $wishQuery = (clone $filteredWishes)
            ->withCount('users');
        if (($filters['sort'] ?? 'date') === 'popular') {
            $wishQuery->orderByDesc('users_count');
        }
        $wishes = $wishQuery
            ->orderBy('wished_date')
            ->orderByDesc('users_count')
            ->orderByDesc('created_at')
            ->paginate(5)
            ->withQueryString();

        $summary = DB::query()->fromSub(
            (clone $filteredWishes)->select('trip_wishes.id', 'wished_date')->withCount('users'),
            'wish_summary'
        )->selectRaw('count(*) as total, coalesce(sum(users_count), 0) as participants, min(wished_date) as next_date')->first();
        $data = [
            'wishes' => $wishes,
            'totalParticipants' => (int) $summary->participants,
            'totalMountains' => (int) $summary->total,
            'nextWishDate' => $summary->next_date ? Carbon::parse($summary->next_date) : null,
            'minWishDate' => $minWishDate,
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'selectedWishId' => $selectedWishId,
        ];
        // Search replaces only the results panel; skip full-page form metadata.
        if ($request->header('X-Trip-Search') === '1') {
            return view('lotteries.partials.results', $data);
        }
        $supportsRouteMode = Schema::hasColumn('trip_wishes', 'route_mode');
        $availableMonths = (clone $eligibleWishes)
            ->selectRaw('substr(wished_date, 1, 7) as month')->distinct()->orderBy('month')->pluck('month');

        $mountainSuggestions = collect([
            '玉山主峰',
            '雪山主峰',
            '嘉明湖',
            '奇萊南華',
            '合歡群峰',
            '南湖大山',
            '北大武山',
            '大霸尖山',
            '能高安東軍',
            '桃山喀拉業',
            '屏風山',
            '郡大山',
        ])
            ->merge(TripWish::query()->whereNotNull('mountain')->distinct()->pluck('mountain'))
            ->map(fn ($mountain) => trim((string) $mountain))
            ->filter()
            ->unique()
            ->values();

        return view('lotteries.yushan', $data + compact('mountainSuggestions', 'supportsRouteMode', 'availableMonths'));
    }
}
