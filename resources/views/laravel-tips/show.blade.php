<x-prezet.template>
    @seo($seo)

    <article class="mx-auto max-w-4xl py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mb-8 text-sm">
            <ol class="flex flex-wrap items-center gap-2 text-zinc-500 dark:text-zinc-400">
                <li><a class="hover:text-primary-700 dark:hover:text-primary-300" href="{{ route('laravel-tips.index') }}">Laravel Tips</a></li>
                <li aria-hidden="true">/</li>
                <li><a class="hover:text-primary-700 dark:hover:text-primary-300" href="{{ route('laravel-tips.index', ['category' => $tip['category']]) }}">{{ $category['title'] }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-medium text-zinc-800 dark:text-zinc-200" aria-current="page">{{ $tip['title'] }}</li>
            </ol>
        </nav>

        <header class="border-b border-zinc-200 pb-8 dark:border-zinc-800">
            <div class="mb-5 flex flex-wrap items-center gap-2 text-xs font-bold">
                <span class="rounded-full bg-primary-50 px-3 py-1.5 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">{{ $category['title'] }}</span>
                @if (isset($tip['minimum_laravel']))
                    <span class="rounded-full border border-zinc-200 px-3 py-1.5 text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">Laravel {{ $tip['minimum_laravel'] }}+</span>
                @endif
            </div>
            <h1 class="text-3xl font-black tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ $tip['title'] }}</h1>
            <p class="mt-4 max-w-3xl text-lg leading-8 text-zinc-600 dark:text-zinc-300">{{ $tip['summary'] }}</p>
        </header>

        <div class="grid gap-10 py-8 lg:grid-cols-[minmax(0,1fr)_220px] lg:gap-12">
            <div class="min-w-0">
                <section aria-labelledby="why-heading">
                    <h2 id="why-heading" class="text-xl font-bold text-zinc-900 dark:text-white">Vì sao nên dùng</h2>
                    <p class="mt-3 text-base leading-8 text-zinc-700 dark:text-zinc-300">{{ $tip['explanation'] }}</p>
                </section>

                <section class="mt-9" aria-labelledby="example-heading">
                    <div class="mb-3 flex items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-zinc-500">Ví dụ</p>
                            <h2 id="example-heading" class="mt-1 text-xl font-bold text-zinc-900 dark:text-white">Ví dụ code</h2>
                        </div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">{{ strtoupper($tip['language'] ?? 'php') }}</span>
                    </div>

                    <div x-data="{ copied: false, failed: false, source: @js($tip['code']), async copy() {
                        this.failed = false;
                        try {
                            await navigator.clipboard.writeText(this.source);
                            this.copied = true;
                            window.setTimeout(() => this.copied = false, 1800);
                        } catch {
                            this.failed = true;
                        }
                    } }" class="overflow-hidden rounded-xl border border-zinc-800 bg-[#111318] shadow-lg shadow-zinc-950/10">
                        <div class="flex min-h-12 items-center justify-between border-b border-white/10 px-4">
                            <span class="font-mono text-xs text-zinc-400">{{ $tip['language'] ?? 'php' }}</span>
                            <button type="button" x-on:click="copy()"
                                class="inline-flex min-h-9 items-center gap-2 rounded-lg px-3 text-xs font-bold text-zinc-200 transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-400">
                                <svg x-show="!copied" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-4" aria-hidden="true">
                                    <rect width="13" height="13" x="8" y="8" rx="2" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3" />
                                </svg>
                                <svg x-show="copied" x-cloak xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4 text-emerald-400" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                                <span x-text="copied ? 'Đã sao chép' : 'Sao chép code'">Sao chép code</span>
                            </button>
                        </div>
                        <div x-ref="code" class="laravel-tip-code max-h-[70vh] overflow-auto p-4 text-[13px] leading-6 text-zinc-100 sm:p-5">{!! $highlightedCode !!}</div>
                        <p x-show="failed" x-cloak role="status" class="border-t border-white/10 px-4 py-2 text-xs text-amber-300">
                            Trình duyệt không cho phép truy cập clipboard. Hãy chọn và sao chép đoạn code thủ công.
                        </p>
                        <span class="sr-only" aria-live="polite" x-text="copied ? 'Đã sao chép code vào clipboard' : ''"></span>
                    </div>
                </section>

                <aside class="mt-8 rounded-xl border border-amber-200 bg-amber-50/70 p-5 dark:border-amber-900/60 dark:bg-amber-950/20" aria-labelledby="caveat-heading">
                    <h2 id="caveat-heading" class="text-sm font-bold text-amber-950 dark:text-amber-200">Điểm cần kiểm tra</h2>
                    <p class="mt-2 text-sm leading-7 text-amber-950/80 dark:text-amber-100/80">{{ $tip['pitfall'] }}</p>
                </aside>
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-800 dark:bg-zinc-900/60">
                    <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-zinc-500 dark:text-zinc-400">Trong danh mục</h2>
                    <p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $category['description'] }}</p>
                    <a href="{{ route('laravel-tips.index', ['category' => $tip['category']]) }}"
                        class="mt-4 inline-flex min-h-10 items-center gap-2 text-sm font-bold text-primary-700 hover:underline underline-offset-4 dark:text-primary-300">
                        Xem các tip {{ $category['title'] }} <span aria-hidden="true">→</span>
                    </a>
                </div>
            </aside>
        </div>

        @if ($relatedTips->isNotEmpty())
            <section class="border-t border-zinc-200 pt-8 dark:border-zinc-800" aria-labelledby="related-heading">
                <h2 id="related-heading" class="text-xl font-bold text-zinc-950 dark:text-white">Đọc tiếp trong {{ $category['title'] }}</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($relatedTips as $related)
                        <a href="{{ route('laravel-tips.show', $related['slug']) }}"
                            class="group rounded-xl border border-zinc-200 p-4 transition hover:-translate-y-0.5 hover:border-primary-300 hover:bg-zinc-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500 dark:border-zinc-800 dark:hover:border-primary-800 dark:hover:bg-zinc-900">
                            <span class="text-sm font-bold text-zinc-800 group-hover:text-primary-700 dark:text-zinc-200 dark:group-hover:text-primary-300">{{ $related['title'] }}</span>
                            <span class="mt-1 block text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ $related['summary'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="mt-10 border-t border-zinc-200 pt-5 dark:border-zinc-800">
            <a class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-zinc-600 hover:text-primary-700 dark:text-zinc-300 dark:hover:text-primary-300" href="{{ route('laravel-tips.index', ['category' => $tip['category']]) }}">
                <span aria-hidden="true">←</span> Quay lại danh mục {{ $category['title'] }}
            </a>
        </div>
    </article>
</x-prezet.template>
