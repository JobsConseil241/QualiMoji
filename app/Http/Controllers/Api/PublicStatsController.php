<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Totaux de la page d'accueil : des nombres, et les logos des seuls clients que le superadmin a choisi d'afficher. */
class PublicStatsController extends Controller
{
    private const WEEKS = 12;

    public function __invoke()
    {
        return response()->json(Cache::remember('public-stats', now()->addMinutes(10), fn () => $this->stats()));
    }

    private function stats(): array
    {
        $branches = DB::table('branches')
            ->join('organizations', 'organizations.id', '=', 'branches.organization_id')
            ->where('organizations.is_active', true)
            ->where('branches.is_active', true);
        $feedbacks = (clone $branches)->join('feedbacks', 'feedbacks.branch_id', '=', 'branches.id');

        $sentiments = (clone $feedbacks)->groupBy('feedbacks.sentiment')
            ->selectRaw('feedbacks.sentiment, count(*) as total')->pluck('total', 'sentiment')->map(fn ($n) => (int) $n);
        $total = $sentiments->sum();
        $positive = $sentiments->only(['very_happy', 'happy'])->sum();

        return [
            'clients' => DB::table('organizations')->where('is_active', true)->count(),
            'showcase' => DB::table('organizations')->where('is_active', true)->where('show_on_landing', true)->whereNotNull('logo_url')
                ->orderBy('name')->get(['name', 'logo_url']),
            'places' => $branches->count(),
            'reviews' => $total,
            'satisfaction' => $total ? (int) round($positive / $total * 100) : null,
            'sentiments' => collect(['very_happy', 'happy', 'unhappy', 'very_unhappy'])->mapWithKeys(fn ($key) => [$key => $sentiments->get($key, 0)]),
            'weeks' => $this->weeks($feedbacks),
            'includes_demo' => (clone $feedbacks)->where('feedbacks.is_demo', true)->exists(),
        ];
    }

    /** Satisfaction par période de sept jours, la dernière finissant aujourd'hui. Une semaine sans avis est omise. */
    private function weeks($feedbacks): array
    {
        $start = now()->startOfDay()->subDays(self::WEEKS * 7 - 1);

        return (clone $feedbacks)->where('feedbacks.created_at', '>=', $start)
            ->selectRaw("date(feedbacks.created_at) as day, count(*) as total, sum(case when feedbacks.sentiment in ('very_happy', 'happy') then 1 else 0 end) as positive")
            ->groupByRaw('date(feedbacks.created_at)')->orderBy('day')->get()
            ->groupBy(fn ($row) => intdiv((int) $start->diffInDays($row->day), 7))
            ->map(fn ($days, $week) => [
                'start' => $start->copy()->addDays($week * 7)->toDateString(),
                'reviews' => (int) $days->sum('total'),
                'satisfaction' => (int) round($days->sum('positive') / $days->sum('total') * 100),
            ])->values()->all();
    }
}
