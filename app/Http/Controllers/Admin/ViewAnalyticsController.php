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
        ]);
        $period = $filters['period'] ?? 'month';
        $date = Carbon::createFromFormat('!Y-m-d', $filters['date'] ?? now()->toDateString());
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

        $documents = PrezetDocument::query()
            ->where('documents.draft', false);

        if ($period === 'all') {
            $documents->select('documents.*')->selectRaw('documents.real_views as period_views');
        } else {
            $counts = DB::connection('prezet')->table('document_view_events')
                ->select('document_id')
                ->selectRaw('COUNT(*) as period_views')
                ->whereBetween('viewed_at', [$start, $end])
                ->groupBy('document_id');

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

        if ($period === 'all') {
            $stats = (object) [
                'total_views' => (int) PrezetDocument::query()->where('draft', false)->sum('real_views'),
                'articles_viewed' => (int) PrezetDocument::query()->where('draft', false)->where('real_views', '>', 0)->count(),
            ];
        } else {
            $stats = DB::connection('prezet')->table('document_view_events')
                ->join('documents', 'documents.id', '=', 'document_view_events.document_id')
                ->where('documents.draft', false)
                ->whereBetween('viewed_at', [$start, $end])
                ->selectRaw('COUNT(*) as total_views, COUNT(DISTINCT document_view_events.document_id) as articles_viewed')
                ->first();
        }

        $chartFormat = match ($period) {
            'day' => '%H',
            'week', 'month' => '%Y-%m-%d',
            default => '%Y-%m',
        };
        $chartQuery = DB::connection('prezet')->table('document_view_events')
            ->join('documents', 'documents.id', '=', 'document_view_events.document_id')
            ->where('documents.draft', false)
            ->when($start, fn ($query) => $query->whereBetween('viewed_at', [$start, $end]));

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
            'stats' => $stats,
        ]);
    }
}
