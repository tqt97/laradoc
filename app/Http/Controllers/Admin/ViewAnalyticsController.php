<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrezetDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ViewAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:day,week,month,all'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        $period = $filters['period'] ?? 'month';
        $date = Carbon::createFromFormat('!Y-m-d', $filters['date'] ?? now()->toDateString());
        $search = trim($filters['q'] ?? '');
        $category = $filters['category'] ?? '';
        $start = match ($period) {
            'day' => $date->copy()->startOfDay(),
            'week' => $date->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),
            'month' => $date->copy()->startOfMonth()->startOfDay(),
            default => null,
        };
        $end = match ($period) {
            'day' => $date->copy()->endOfDay(),
            'week' => $date->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
            'month' => $date->copy()->endOfMonth()->endOfDay(),
            default => null,
        };

        $applyDocumentFilters = function ($query) use ($search, $category): void {
            $query->where('documents.draft', false);

            if ($category !== '') {
                $query->where('documents.category', $category);
            }

            if ($search !== '') {
                $query->where(function ($query) use ($search): void {
                    $query->where('documents.slug', 'like', "%{$search}%")
                        ->orWhere('documents.frontmatter->title', 'like', "%{$search}%");
                });
            }
        };

        $categories = PrezetDocument::query()
            ->where('draft', false)
            ->whereNotNull('category')
            ->where('category', '<>', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $documents = PrezetDocument::query();
        $applyDocumentFilters($documents);

        if ($period === 'all') {
            $documents->where('documents.real_views', '>', 0)
                ->select('documents.*')
                ->selectRaw('documents.real_views as period_views');
        } else {
            $counts = DB::connection('prezet')->table('document_view_events')
                ->select('document_id')
                ->selectRaw('COUNT(*) as period_views')
                ->whereBetween('viewed_at', [$start, $end])
                ->groupBy('document_id');

            $documents->whereExists(function ($query) use ($start, $end): void {
                $query->selectRaw('1')
                    ->from('document_view_events')
                    ->whereColumn('document_view_events.document_id', 'documents.id')
                    ->whereBetween('document_view_events.viewed_at', [$start, $end]);
            });

            $documents->leftJoinSub($counts, 'view_counts', function (JoinClause $join): void {
                $join->on('documents.id', '=', 'view_counts.document_id');
            })
                ->select('documents.*')
                ->selectRaw('COALESCE(view_counts.period_views, 0) as period_views');
        }

        $documents = $documents->orderByDesc('period_views')
            ->orderBy('documents.slug')
            ->paginate(50)
            ->withQueryString();

        $eventStats = function (Carbon $from, Carbon $to) use ($applyDocumentFilters): object {
            $query = DB::connection('prezet')->table('document_view_events')
                ->join('documents', 'documents.id', '=', 'document_view_events.document_id');
            $applyDocumentFilters($query);

            return $query->whereBetween('document_view_events.viewed_at', [$from, $to])
                ->selectRaw('COUNT(*) as total_views, COUNT(DISTINCT document_view_events.document_id) as articles_viewed')
                ->first();
        };

        if ($period === 'all') {
            $statsQuery = PrezetDocument::query();
            $applyDocumentFilters($statsQuery);
            $stats = (object) [
                'total_views' => (int) (clone $statsQuery)->sum('real_views'),
                'articles_viewed' => (int) (clone $statsQuery)->where('real_views', '>', 0)->count(),
            ];
        } else {
            $stats = $eventStats($start, $end);
        }

        $previousPeriod = match ($period) {
            'day' => [$start->copy()->subDay(), $end->copy()->subDay()],
            'week' => [$start->copy()->subWeek(), $end->copy()->subWeek()],
            'month' => [
                $start->copy()->subDay()->startOfMonth(),
                $start->copy()->subDay()->endOfMonth(),
            ],
            default => null,
        };
        $previousStats = $previousPeriod ? $eventStats(...$previousPeriod) : null;
        $comparison = $previousStats ? [
            'previous_total' => (int) $previousStats->total_views,
            'difference' => (int) $stats->total_views - (int) $previousStats->total_views,
            'percent' => $previousStats->total_views > 0
                ? round(((int) $stats->total_views - (int) $previousStats->total_views) / (int) $previousStats->total_views * 100, 1)
                : null,
        ] : null;

        $chartFormat = match ($period) {
            'day' => '%H',
            'week', 'month' => '%Y-%m-%d',
            default => '%Y-%m',
        };
        $chartQuery = DB::connection('prezet')->table('document_view_events')
            ->join('documents', 'documents.id', '=', 'document_view_events.document_id')
            ->when($start, fn ($query) => $query->whereBetween('viewed_at', [$start, $end]));
        $applyDocumentFilters($chartQuery);

        if ($period === 'all') {
            $chartQuery->where('viewed_at', '>=', now()->copy()->startOfMonth()->subMonths(11));
        }

        $bucketCounts = $chartQuery
            ->selectRaw("strftime('{$chartFormat}', viewed_at) as bucket, COUNT(*) as visits")
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');

        $slots = match ($period) {
            'day' => collect(range(0, 23))->map(fn (int $hour) => [
                'key' => sprintf('%02d', $hour),
                'label' => sprintf('%02d', $hour),
            ]),
            'week' => collect(range(0, 6))->map(fn (int $offset) => [
                'key' => $start->copy()->addDays($offset)->format('Y-m-d'),
                'label' => $start->copy()->addDays($offset)->format('d/m'),
            ]),
            'month' => collect(range(1, $date->daysInMonth))->map(fn (int $day) => [
                'key' => $date->copy()->day($day)->format('Y-m-d'),
                'label' => (string) $day,
            ]),
            default => collect(range(0, 11))->map(fn (int $offset) => [
                'key' => now()->copy()->startOfMonth()->subMonths(11 - $offset)->format('Y-m'),
                'label' => now()->copy()->startOfMonth()->subMonths(11 - $offset)->format('m/y'),
            ]),
        };
        $chart = $slots->map(fn (array $slot) => [
            ...$slot,
            'visits' => (int) ($bucketCounts->get($slot['key'])->visits ?? 0),
        ]);
        $chartMax = max(1, $chart->max('visits'));
        $chart = $chart->map(fn (array $point) => [
            ...$point,
            'height' => $point['visits'] > 0 ? max(3, (int) round($point['visits'] / $chartMax * 100)) : 0,
        ]);

        return view('admin.analytics.views', [
            'documents' => $documents,
            'period' => $period,
            'date' => $date->toDateString(),
            'search' => $search,
            'category' => $category,
            'categories' => $categories,
            'rangeLabel' => match ($period) {
                'day' => $date->format('d/m/Y'),
                'week' => $start->format('d/m').' – '.$end->format('d/m/Y'),
                'month' => $date->translatedFormat('F Y'),
                default => 'Toàn thời gian',
            },
            'chart' => $chart,
            'chartMax' => $chart->max('visits'),
            'chartTitle' => match ($period) {
                'day' => 'Lượt truy cập theo giờ',
                'week' => 'Lượt truy cập theo ngày trong tuần',
                'month' => 'Lượt truy cập theo ngày trong tháng',
                default => 'Lượt truy cập theo tháng · 12 tháng gần nhất',
            },
            'comparison' => $comparison,
            'stats' => $stats,
        ]);
    }
}
