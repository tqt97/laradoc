<x-prezet.template>
    @seo($seo)

    <section class="border-b border-zinc-200/70 py-12 dark:border-zinc-800 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <div class="max-w-3xl">
                <p class="mb-4 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-primary-600 dark:text-primary-400">
                    <x-prezet.icon-laravel-tip class="size-4" />
                    Code có giải thích
                </p>
                <h1 class="text-4xl font-black tracking-tight text-zinc-950 dark:text-white sm:text-5xl">
                    Laravel Tips
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-400 sm:text-lg">
                    Mẹo Laravel được chọn lọc theo tình huống thực tế: xem vì sao nên dùng, giới hạn cần biết,
                    rồi sao chép ví dụ vào đúng lớp của ứng dụng.
                </p>
                <p class="mt-5 text-sm font-semibold text-zinc-500 dark:text-zinc-500">
                    {{ $totalTips }} ví dụ · {{ $categories->count() }} danh mục
                </p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl py-8 sm:py-10" aria-label="Danh sách Laravel tips">
        <form action="{{ route('laravel-tips.index') }}" method="GET" class="mb-8 flex flex-col gap-3 sm:flex-row">
            @if ($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <label for="tip-search" class="sr-only">Tìm Laravel tip</label>
            <input id="tip-search" name="q" value="{{ $search }}" type="search"
                placeholder="Tìm theo tên API, tình huống hoặc từ khóa..."
                class="min-h-12 min-w-0 flex-1 rounded-xl border-zinc-300 bg-white px-4 text-sm text-zinc-900 shadow-sm placeholder:text-zinc-400 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
            <button type="submit"
                class="min-h-12 rounded-xl bg-zinc-950 px-6 text-sm font-bold text-white transition hover:bg-primary-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                Tìm tip
            </button>
        </form>

        <div class="grid gap-8 lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-12">
            <nav aria-label="Lọc theo danh mục" class="lg:sticky lg:top-28 lg:self-start">
                <h2 class="mb-3 text-xs font-bold uppercase tracking-[0.16em] text-zinc-500 dark:text-zinc-400">Danh mục</h2>
                <ul class="flex gap-2 overflow-x-auto pb-2 lg:max-h-[calc(100vh-12rem)] lg:flex-col lg:overflow-y-auto lg:overflow-x-hidden lg:pr-2">
                    <li class="shrink-0">
                        <a @class([
                            'flex min-h-10 items-center justify-between gap-3 rounded-lg px-3 text-sm font-semibold transition',
                            'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' => !$selectedCategory,
                            'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900' => $selectedCategory,
                        ]) href="{{ route('laravel-tips.index', ['q' => $search ?: null]) }}" @if (!$selectedCategory) aria-current="page" @endif>
                            <span>Tất cả</span>
                            <span class="text-xs opacity-70">{{ $totalTips }}</span>
                        </a>
                    </li>
                    @foreach ($categories as $item)
                        <li class="shrink-0">
                            <a @class([
                                'flex min-h-10 items-center justify-between gap-3 rounded-lg px-3 text-sm font-semibold transition',
                                'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' => $selectedCategory === $item['key'],
                                'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900' => $selectedCategory !== $item['key'],
                            ]) href="{{ route('laravel-tips.index', ['category' => $item['key'], 'q' => $search ?: null]) }}"
                                @if ($selectedCategory === $item['key']) aria-current="page" @endif>
                                <span>{{ $item['title'] }}</span>
                                <span class="text-xs opacity-70">{{ $item['count'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="min-w-0">
                <div class="mb-5 flex items-end justify-between gap-4 border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <div>
                        <h2 class="text-xl font-bold text-zinc-950 dark:text-white">
                            {{ $selectedCategory ? $categories[$selectedCategory]['title'] : 'Tất cả Laravel tips' }}
                        </h2>
                        @if ($selectedCategory)
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $categories[$selectedCategory]['description'] }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 text-sm tabular-nums text-zinc-500 dark:text-zinc-400">{{ $tips->total() }} kết quả</span>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($tips as $tip)
                        <article class="group py-6 first:pt-2">
                            <div class="mb-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="rounded-full bg-primary-50 px-2.5 py-1 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">
                                    {{ $categories[$tip['category']]['title'] }}
                                </span>
                                @if (isset($tip['minimum_laravel']))
                                    <span class="text-zinc-400">Laravel {{ $tip['minimum_laravel'] }}+</span>
                                @endif
                            </div>
                            <h3 class="text-lg font-bold tracking-tight text-zinc-900 transition-colors group-hover:text-primary-700 dark:text-white dark:group-hover:text-primary-300 sm:text-xl">
                                <a class="focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-500" href="{{ route('laravel-tips.show', $tip['slug']) }}">
                                    {{ $tip['title'] }}
                                    <span aria-hidden="true" class="ml-1 inline-block transition-transform group-hover:translate-x-1">→</span>
                                </a>
                            </h3>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $tip['summary'] }}</p>
                        </article>
                    @empty
                        <div class="py-16 text-center">
                            <h3 class="text-lg font-bold text-zinc-900 dark:text-white">Chưa tìm thấy tip phù hợp</h3>
                            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Thử từ khóa khác hoặc xem tất cả danh mục.</p>
                            <a class="mt-5 inline-flex min-h-10 items-center rounded-lg border border-zinc-300 px-4 text-sm font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900" href="{{ route('laravel-tips.index') }}">Xóa bộ lọc</a>
                        </div>
                    @endforelse
                </div>
                <div class="mt-8">
                    {{ $tips->links() }}
                </div>
            </div>
        </div>
    </section>

    <aside class="mx-auto mb-12 max-w-6xl rounded-xl border border-zinc-200 bg-zinc-50 p-5 text-sm leading-6 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900/50 dark:text-zinc-400">
        Nội dung được tuyển chọn, đối chiếu từ hai bộ sưu tập Laravel Tips trong source và biên soạn lại; các tip trùng, thiếu ngữ cảnh hoặc không còn phù hợp đã được lược bỏ. Tham khảo thêm <code class="rounded bg-white px-1.5 py-0.5 text-xs dark:bg-zinc-800">spec.md</code>.
        Đối chiếu phiên bản framework và database driver của dự án trước khi áp dụng.
        Tham khảo <a class="font-semibold text-primary-700 underline decoration-primary-300 underline-offset-4 dark:text-primary-300" href="https://laravel.com/docs" target="_blank" rel="noreferrer">Laravel docs</a>,
        <a class="font-semibold text-primary-700 underline decoration-primary-300 underline-offset-4 dark:text-primary-300" href="https://laravel-news.com/laravel-model-tips" target="_blank" rel="noreferrer">Laravel News</a> và
        <a class="font-semibold text-primary-700 underline decoration-primary-300 underline-offset-4 dark:text-primary-300" href="https://laraveldaily.com/tips" target="_blank" rel="noreferrer">Laravel Daily</a> và
        <a class="font-semibold text-primary-700 underline decoration-primary-300 underline-offset-4 dark:text-primary-300" href="https://github.com/oussamamater/laravel-tips" target="_blank" rel="noreferrer">Laravel Tips collection</a>.
    </aside>
</x-prezet.template>
