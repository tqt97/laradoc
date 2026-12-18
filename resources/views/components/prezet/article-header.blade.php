@props(['document', 'readingTime', 'views' => 0, 'hideImage' => false])

<div {{ $attributes->merge(['class' => '']) }}>
    @if ($document->category)
        <div class="mb-4">
            <a href="{{ route('prezet.articles', ['category' => strtolower($document->category)]) }}"
                class="inline-flex items-center rounded-3xl bg-primary-100 px-3 py-1 text-xs font-semibold text-primary-500 transition-colors hover:bg-primary-200 dark:bg-primary-900/30 dark:text-primary-400 dark:hover:bg-primary-900/50">
                {{ $document->category }}
            </a>
        </div>
    @endif

    <h1 class="mb-6 text-3xl font-bold leading-tight! text-zinc-900 sm:text-4xl md:text-5xl dark:text-white font-['Be_Vietnam_Pro']">
        {{ $document->frontmatter->title }}
    </h1>

    <div class="flex flex-col gap-6 border-b border-zinc-200 pb-8 dark:border-zinc-800">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-y-4 gap-x-6 text-xs font-bold text-zinc-500 dark:text-zinc-400">
                <time datetime="{{ $document->createdAt->format('Y-m-d') }}"
                    class="flex items-center gap-1.5 leading-none">
                    <x-prezet.icon-calendar class="size-3.5 mb-0.5" />
                    {{ $document->createdAt->format('d/m/Y') }}
                </time>
                <span class="hidden sm:block text-zinc-300 dark:text-zinc-700">&bull;</span>
                <span class="flex items-center gap-1.5 leading-none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="2" stroke="currentColor" class="size-3.5 mb-0.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    {{ $readingTime }} phút đọc
                </span>
                <span class="hidden sm:block text-zinc-300 dark:text-zinc-700">&bull;</span>
                <span class="flex items-center gap-1.5 leading-none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-3.5 mb-0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12.a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    {{ number_format($views) }} lượt xem
                </span>

                @if(!empty($document->frontmatter->tags))
                    <span class="hidden sm:block text-zinc-300 dark:text-zinc-700">&bull;</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach($document->frontmatter->tags as $tag)
                            <span class="text-primary-600 dark:text-primary-400">
                                #{{ $tag }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <x-prezet.social-share :url="route('prezet.show', $document->slug)" :title="$document->frontmatter->title" />
        </div>
    </div>

    @if(!empty($document->frontmatter->laravel_version) || !empty($document->frontmatter->verified_at) || !empty($document->frontmatter->examples_verified_at))
        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            @if(!empty($document->frontmatter->laravel_version))
                <span class="rounded-full bg-zinc-100 px-3 py-1 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Phiên bản: {{ $document->frontmatter->laravel_version }}</span>
            @endif
            @if(!empty($document->frontmatter->verified_at))
                <time datetime="{{ $document->frontmatter->verified_at }}" class="rounded-full bg-zinc-100 px-3 py-1 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Nội dung rà soát {{ $document->frontmatter->verified_at }}</time>
            @endif
            @if(!empty($document->frontmatter->examples_verified_at))
                <time datetime="{{ $document->frontmatter->examples_verified_at }}" class="rounded-full bg-emerald-50 px-3 py-1 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300">Ví dụ đã kiểm tra {{ $document->frontmatter->examples_verified_at }}</time>
            @endif
        </div>
    @endif

    {{-- Hero Image --}}
    @if ($hideImage && $document->frontmatter->image)
        <div class="mt-8">
            <img src="{{ url($document->frontmatter->image) }}" alt="{{ $document->frontmatter->title }}"
                width="1120" height="595" loading="lazy" decoding="async"
                class="h-auto max-h-125 w-full rounded-3xl bg-zinc-50 object-cover dark:bg-zinc-800 ring-1 ring-zinc-200 dark:ring-zinc-800" />
        </div>
    @endif
</div>
