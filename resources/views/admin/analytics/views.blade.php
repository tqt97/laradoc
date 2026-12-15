<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-black tracking-tight text-zinc-900 dark:text-white">Lượt truy cập được ghi nhận</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Đã loại IP cấu hình và bot nhận diện qua User-Agent. Số liệu bắt đầu từ khi chạy migration.</p>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950">
                    <tr>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-zinc-500">Bài viết</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-zinc-500">Lượt truy cập</th>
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
                                {{ number_format($document->real_views) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-5 py-10 text-center text-sm text-zinc-500">Chưa có lượt xem được ghi nhận.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $documents->links() }}</div>
    </div>
</x-app-layout>
