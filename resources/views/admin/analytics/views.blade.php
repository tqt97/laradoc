<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-black tracking-tight text-zinc-900 dark:text-white">Tổng quan lượt truy cập</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Đã loại IP cấu hình và bot nhận diện qua User-Agent. Cùng IP và bài viết được gộp trong 60 phút; số lượt không đại diện số người duy nhất.</p>
        </div>
    </x-slot>

    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Lượt truy cập · {{ $rangeLabel }}</p>
            <p class="mt-2 text-3xl font-black tabular-nums text-zinc-900 dark:text-white">{{ number_format($stats->total_views) }}</p>
            @if ($comparison)
                <p class="mt-2 text-sm font-semibold {{ $comparison['difference'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($comparison['difference'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-zinc-500 dark:text-zinc-400') }}">
                    @if ($comparison['difference'] > 0)
                        Tăng {{ number_format($comparison['difference']) }} lượt
                    @elseif ($comparison['difference'] < 0)
                        Giảm {{ number_format(abs($comparison['difference'])) }} lượt
                    @else
                        Không đổi
                    @endif
                    so với kỳ trước
                    @if ($comparison['percent'] !== null)
                        ({{ $comparison['percent'] > 0 ? '+' : '' }}{{ $comparison['percent'] }}%)
                    @elseif ($comparison['difference'] > 0)
                        (kỳ trước không có lượt)
                    @endif
                </p>
            @endif
        </div>
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Bài có lượt truy cập</p>
            <p class="mt-2 text-3xl font-black tabular-nums text-zinc-900 dark:text-white">{{ number_format($stats->articles_viewed) }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.analytics.views') }}" class="mb-6 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
            Tìm bài viết
            <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Tiêu đề hoặc slug" class="mt-1 block min-h-11 w-full rounded-lg border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
        </label>
        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
            Danh mục
            <select name="category" class="mt-1 block min-h-11 w-full rounded-lg border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $item)
                    <option value="{{ $item }}" @selected($category === $item)>{{ $item }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
            Khoảng thời gian
            <select name="period" class="mt-1 block min-h-11 w-full rounded-lg border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                <option value="day" @selected($period === 'day')>Ngày</option>
                <option value="week" @selected($period === 'week')>Tuần</option>
                <option value="month" @selected($period === 'month')>Tháng</option>
                <option value="all" @selected($period === 'all')>Toàn thời gian</option>
            </select>
        </label>
        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
            Ngày / mốc lọc
            <input type="date" name="date" value="{{ $date }}" class="mt-1 block min-h-11 w-full rounded-lg border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
        </label>
        <button class="min-h-11 rounded-lg bg-zinc-900 px-5 text-sm font-bold text-white hover:bg-primary-700 dark:bg-white dark:text-zinc-900">Lọc dữ liệu</button>
    </form>

    <section class="mb-6 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900" aria-labelledby="views-chart-heading">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h3 id="views-chart-heading" class="text-lg font-bold text-zinc-900 dark:text-white">{{ $chartTitle }}</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $rangeLabel }}</p>
            </div>
            <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Cao nhất: {{ number_format($chartMax) }}</p>
        </div>

        <div class="overflow-x-auto pb-2">
            <figure role="img" aria-label="{{ $chartTitle }} trong {{ $rangeLabel }}; tổng {{ number_format($stats->total_views) }} lượt truy cập">
                <div class="flex h-52 min-w-[680px] items-end gap-1 border-b border-zinc-200 px-1 dark:border-zinc-700" aria-hidden="true">
                    @foreach ($chart as $point)
                        <div class="group relative flex h-full flex-1 items-end justify-center" title="{{ $point['label'] }} · {{ number_format($point['visits']) }} lượt">
                            @if ($point['visits'] > 0)
                                <div class="w-full max-w-8 rounded-t bg-primary-500 transition-colors group-hover:bg-primary-400" style="height: {{ $point['height'] }}%"></div>
                            @else
                                <div class="h-px w-full max-w-8 bg-zinc-300 dark:bg-zinc-700"></div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="flex min-w-[680px] gap-1 px-1 pt-2 text-[10px] tabular-nums text-zinc-500 dark:text-zinc-400" aria-hidden="true">
                    @foreach ($chart as $point)
                        <span class="flex-1 text-center">{{ $point['label'] }}</span>
                    @endforeach
                </div>
                <figcaption class="sr-only">Biểu đồ cột lượt truy cập theo thời gian. Tổng {{ number_format($stats->total_views) }} lượt.</figcaption>
            </figure>
        </div>
        <details class="mt-4 border-t border-zinc-100 pt-3 dark:border-zinc-800">
            <summary class="cursor-pointer text-sm font-semibold text-primary-700 dark:text-primary-300">Xem số liệu chi tiết</summary>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs uppercase tracking-wide text-zinc-500"><th class="py-2">Mốc</th><th class="py-2 text-right">Lượt truy cập</th></tr></thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($chart as $point)
                            <tr><td class="py-2 text-zinc-700 dark:text-zinc-300">{{ $point['label'] }}</td><td class="py-2 text-right font-mono tabular-nums text-zinc-900 dark:text-white">{{ number_format($point['visits']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950">
                    <tr>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-zinc-500">Bài viết</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-zinc-500">Lượt truy cập · {{ $rangeLabel }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($documents as $document)
                        <tr>
                            <td class="px-5 py-4">
                                <a class="font-semibold text-zinc-900 hover:text-primary-600 dark:text-zinc-100 dark:hover:text-primary-400" href="/{{ $document->slug }}">
                                    {{ data_get($document->frontmatter, 'title', $document->slug) }}
                                </a>
                                <div class="mt-1 text-xs text-zinc-500">/{{ $document->slug }}</div>
                            </td>
                            <td class="px-5 py-4 text-right font-mono font-bold tabular-nums text-zinc-800 dark:text-zinc-200">
                                {{ number_format($document->period_views) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-5 py-10 text-center text-sm text-zinc-500">Không có lượt truy cập trong khoảng thời gian này.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $documents->links() }}</div>
    </div>
</x-app-layout>
