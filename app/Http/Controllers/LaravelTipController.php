<?php

namespace App\Http\Controllers;

use App\Support\PrezetHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Phiki\Phiki;

class LaravelTipController extends Controller
{
    public function index(Request $request): View
    {
        $items = collect(config('laravel_tips.items'));
        $categories = collect(config('laravel_tips.categories'));
        $requestedCategory = $request->query('category');
        $category = is_string($requestedCategory) && $categories->has($requestedCategory)
            ? $requestedCategory
            : null;
        $requestedSearch = $request->query('q');
        $search = is_string($requestedSearch) ? Str::limit(trim($requestedSearch), 100, '') : '';

        $categoryCounts = $items->countBy('category');
        $visibleCategories = $categories->map(fn (array $data, string $key) => [
            ...$data,
            'key' => $key,
            'count' => $categoryCounts->get($key, 0),
        ]);

        $tips = $items
            ->when($category, fn ($collection) => $collection->where('category', $category))
            ->when($search !== '', function ($collection) use ($search) {
                $needle = Str::lower($search);

                return $collection->filter(function (array $tip) use ($needle) {
                    $searchable = implode(' ', [
                        $tip['title'],
                        $tip['summary'],
                        $tip['explanation'],
                        ...$tip['keywords'],
                    ]);

                    return Str::contains(Str::lower($searchable), $needle);
                });
            })
            ->values();

        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $tips = new LengthAwarePaginator(
            $tips->forPage($page, $perPage)->values(),
            $tips->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('laravel-tips.index', [
            'categories' => $visibleCategories,
            'selectedCategory' => $category,
            'search' => $search,
            'tips' => $tips,
            'totalTips' => $items->count(),
            'seo' => PrezetHelper::getSeoData(
                'Laravel Tips',
                'Laravel tip có giải thích, ví dụ code có thể sao chép và lưu ý áp dụng theo từng danh mục.',
                route('laravel-tips.index'),
            ),
        ]);
    }

    public function show(string $slug): View
    {
        $items = collect(config('laravel_tips.items'));
        $tip = $items->firstWhere('slug', $slug);
        abort_if($tip === null, 404);

        $category = config("laravel_tips.categories.{$tip['category']}");
        $relatedTips = $items
            ->where('category', $tip['category'])
            ->where('slug', '!=', $slug)
            ->take(3)
            ->values();
        $highlightedCode = (new Phiki)->codeToHtml(
            $tip['code'],
            $tip['language'] ?? 'php',
            config('prezet.commonmark.config.phiki.theme'),
        );

        return view('laravel-tips.show', [
            'tip' => $tip,
            'highlightedCode' => $highlightedCode,
            'category' => $category,
            'relatedTips' => $relatedTips,
            'seo' => PrezetHelper::getSeoData(
                $tip['title'],
                $tip['summary'],
                route('laravel-tips.show', $slug),
                null,
                ['section' => 'Laravel Tips', 'tags' => $tip['keywords']],
            ),
        ]);
    }
}
