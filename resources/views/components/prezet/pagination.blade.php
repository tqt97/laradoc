@props(['paginator'])

@php
    $lastPage = $paginator->lastPage();
    $pages = $lastPage <= 6
        ? range(1, $lastPage)
        : [1, 2, 3, null, $lastPage - 2, $lastPage - 1, $lastPage];
    $pageClass = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm font-semibold transition';
    $idleClass = 'border-zinc-200 text-zinc-600 hover:border-primary-300 hover:text-primary-700 dark:border-zinc-700 dark:text-zinc-300 dark:hover:border-primary-700';
@endphp

<nav role="navigation" aria-label="Pagination" class="flex flex-col items-center justify-between gap-4 sm:flex-row">
    <span class="text-sm text-zinc-500 dark:text-zinc-400">Trang {{ $paginator->currentPage() }} / {{ $lastPage }}</span>

    <div class="flex flex-wrap items-center justify-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="{{ $pageClass }} cursor-not-allowed border-zinc-100 text-zinc-300 dark:border-zinc-800 dark:text-zinc-600">Trước</span>
        @else
            <a rel="prev" href="{{ $paginator->previousPageUrl() }}" class="{{ $pageClass }} {{ $idleClass }}">Trước</a>
        @endif

        @foreach ($pages as $page)
            @if ($page === null)
                <span aria-hidden="true" class="px-1 text-zinc-400">…</span>
            @elseif ($page === $paginator->currentPage())
                <span aria-current="page" class="{{ $pageClass }} border-primary-600 bg-primary-600 text-white">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="{{ $pageClass }} {{ $idleClass }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a rel="next" href="{{ $paginator->nextPageUrl() }}" class="{{ $pageClass }} {{ $idleClass }}">Sau</a>
        @else
            <span aria-disabled="true" class="{{ $pageClass }} cursor-not-allowed border-zinc-100 text-zinc-300 dark:border-zinc-800 dark:text-zinc-600">Sau</span>
        @endif
    </div>
</nav>
