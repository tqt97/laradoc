<?php

use App\Http\Controllers\Admin\FeatureController as AdminFeatureController;
use App\Http\Controllers\Admin\ViewAnalyticsController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\ImageGalleryController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\LaravelTipController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\Prezet\ArticleController;
use App\Http\Controllers\Prezet\ImageController;
use App\Http\Controllers\Prezet\IndexController;
use App\Http\Controllers\Prezet\OgimageController;
use App\Http\Controllers\Prezet\SearchController;
use App\Http\Controllers\Prezet\ShowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SnippetController;
use Illuminate\Support\Facades\Route;

// Roles and Permissions management
Route::middleware(['auth', 'role:super-admin'])->group(function () {
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::post('roles/users/{user}', [RoleController::class, 'assignUserRole'])->name('roles.assign');

    Route::post('permissions', [PermissionController::class, 'store'])->name('permissions.store');
    Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');

    Route::resource('features', AdminFeatureController::class, ['as' => 'admin']);
    Route::get('admin/analytics/views', [ViewAnalyticsController::class, 'index'])->name('admin.analytics.views');
});

// Breeze Auth Routes (must be before Prezet wildcard)
require __DIR__.'/auth.php';

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Knowledge Review feature
Route::get('knowledge', [KnowledgeController::class, 'index'])->name('knowledge.index');
Route::get('knowledge/{slug}', [KnowledgeController::class, 'show'])->name('knowledge.show');

// Newsletter
Route::post('newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');

// Links feature
Route::middleware('feature:links')->group(function () {
    Route::get('links', [LinkController::class, 'index'])->name('links.index');
    Route::post('links', [LinkController::class, 'store'])->name('links.store');
    Route::put('links/{link}', [LinkController::class, 'update'])->name('links.update');
    Route::delete('links/{link}', [LinkController::class, 'destroy'])->name('links.destroy');
});

// Snippets feature
Route::middleware('feature:snippets')->group(function () {
    Route::get('snippets', [SnippetController::class, 'index'])->name('snippets.index');
    Route::get('snippets/create', [SnippetController::class, 'create'])->name('snippets.create');
    Route::post('snippets', [SnippetController::class, 'store'])->name('snippets.store');
    Route::get('snippets/{slug}', [SnippetController::class, 'show'])->name('snippets.show');
    Route::get('snippets/{slug}/edit', [SnippetController::class, 'edit'])->name('snippets.edit');
    Route::put('snippets/{slug}', [SnippetController::class, 'update'])->name('snippets.update');
});

// Curated Laravel tips
Route::middleware('feature:laravel_tips')->group(function () {
    Route::get('laravel-tips', [LaravelTipController::class, 'index'])->name('laravel-tips.index');
    Route::get('laravel-tips/{slug}', [LaravelTipController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('laravel-tips.show');
});

// Ideas feature
Route::middleware('feature:ideas')->group(function () {
    Route::get('ideas', [IdeaController::class, 'index'])->name('ideas.index');
    Route::post('ideas', [IdeaController::class, 'store'])->name('ideas.store');
    Route::get('ideas/list', [IdeaController::class, 'list'])->name('ideas.list');
    Route::post('ideas/{idea}/vote', [IdeaController::class, 'toggleVote'])->name('ideas.toggle-vote')->middleware('throttle:30,1');
    Route::put('ideas/{idea}', [IdeaController::class, 'update'])->name('ideas.update')->middleware('auth');
    Route::delete('ideas/{idea}', [IdeaController::class, 'destroy'])->name('ideas.destroy')->middleware('auth');
});

// Image Gallery
Route::get('gallery', [ImageGalleryController::class, 'index'])->name('gallery.index')->middleware('feature:gallery');

// Portfolio
Route::get('portfolio', [PortfolioController::class, 'index'])->name('portfolio.index')->middleware('feature:portfolio');

// Articles
Route::get('/articles', ArticleController::class)->name('prezet.articles')->middleware('feature:articles');

// Series
Route::middleware('feature:series')->group(function () {
    Route::get('/series', [SeriesController::class, 'index'])
        ->name('prezet.series.index');

    Route::get('/series/{slug}', [SeriesController::class, 'show'])
        ->name('prezet.series.show')
        ->where('slug', '.*');
});

// Prezet search route
Route::get('search', SearchController::class)->name('prezet.search');

Route::get('prezet/img/{path}', ImageController::class)
    ->name('prezet.image')
    ->where('path', '.*');

Route::get('/prezet/ogimage/{slug}', OgimageController::class)
    ->name('prezet.ogimage')
    ->where('slug', '.*');

Route::get('/', IndexController::class)->name('prezet.index');

// Preserve old URLs after consolidating duplicate content.
Route::redirect(
    'blogs/architecture/laravel-design-choices',
    '/blogs/architecture/decision-framework',
    301
);

Route::get(
    'blogs/laravel/service-container-lifecycle-tips',
    static fn () => redirect('/blogs/laravel/laravel-service-container-deep-dive', 301)
);

Route::redirect(
    'blogs/architecture/api-gateway-pattern',
    '/blogs/architecture/api-gateway-deep-dive',
    301
);

// Keep inbound links working when duplicate articles share a canonical page.
foreach ([
    'blogs/architecture/cqrs-in-laravel' => '/blogs/architecture/cqrs-event-sourcing',
    'blogs/architecture/decision-matrix' => '/blogs/architecture/decision-framework',
    'blogs/architecture/saga-distributed-transactions' => '/blogs/architecture/saga-pattern-microservices',
    'blogs/architecture/senior-standards' => '/blogs/architecture/senior-coding-standards',
    'blogs/architecture/solid-clean-code-laravel' => '/blogs/architecture/solid-principles-revisited',
    'blogs/algorithms/top-k-heap-optimization' => '/blogs/algorithms/top-k-elements-heap',
    'blogs/algorithms/leetcode-two-sum' => '/blogs/algorithms/hashmap-btree-internals',
    'blogs/algorithms/leetcode-merge-k-sorted-lists' => '/blogs/algorithms/heap-priority-queue',
    'blogs/algorithms/merge-sort-deep-dive' => '/blogs/algorithms/sorting-quicksort-mergesort',
    'blogs/algorithms/lcs-dynamic-programming' => '/blogs/algorithms/dynamic-programming-basics',
    'blogs/git/advanced-workflow' => '/blogs/git/git-workflow-best-practices',
    'blogs/git/git-architect-handbook' => '/blogs/git/git-workflow-best-practices',
    'blogs/javascript/async-map-problem' => '/blogs/javascript/js-async-promises',
    'blogs/refactoring/replace-conditionals-with-strategy' => '/blogs/design-pattern/strategy-pattern',
    'blogs/refactoring/refactor-strategy' => '/blogs/refactoring/characterization-testing',
    'blogs/laravel/laravel-architect-best-practices' => '/blogs/architecture/decision-framework',
    'blogs/testing/testing-manual-automation-balance' => '/blogs/testing/advanced-testing-strategies',
    'blogs/experience/boy-scout-rule' => '/blogs/refactoring/clean-code-thuc-chien',
    'blogs/database/covering-index-optimization' => '/blogs/database/indexing-than-chu',
    'blogs/laravel/index' => '/blogs/php/php-vs-laravel-tradeoff',
    'blogs/php/zend-engine-co-ban' => '/blogs/php/php-vs-laravel-architect-mindset',
    'blogs/design-pattern/abstract-factory-pattern' => '/blogs/design-pattern/factory-patterns-decision-guide',
    'blogs/design-pattern/factory-method-pattern' => '/blogs/design-pattern/factory-patterns-decision-guide',
    'blogs/database/database-partitioning' => '/blogs/database/database-partitioning-deep-dive',
    'blogs/design-pattern/builder-pattern' => '/blogs/design-pattern/builder-pattern-deep-dive',
    'blogs/git/git-internals-snapshots' => '/blogs/git/git-internals-dag',
    'blogs/javascript/js-event-loop' => '/blogs/javascript/js-event-loop-deep-dive',
    'blogs/javascript/js-memory-management' => '/blogs/javascript/js-memory-leaks',
    'blogs/laravel/laravel-pipeline-internals' => '/blogs/laravel/pipeline-pattern',
    'blogs/laravel/laravel-service-provider-internals' => '/blogs/laravel/laravel-service-provider-bootstrapping',
    'blogs/laravel/eloquent-internals-deep-dive' => '/blogs/laravel/eloquent-internals',
    'blogs/php/php-garbage-collection-internals' => '/blogs/php/garbage-collection-deep-dive',
    'blogs/php/value-vs-reference' => '/blogs/php/value-vs-reference-cow',
    'blogs/refactoring/test-as-safety-net' => '/blogs/refactoring/characterization-testing',
    'blogs/refactoring/data-class' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/data-clumps' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/dead-code' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/extract-class' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/feature-envy' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/inappropriate-intimacy' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/large-class' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/long-parameter-list' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/message-chains' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/middle-man' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/parallel-inheritance' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/primitive-obsession' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/refactor-long-method' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/shotgun-surgery' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/speculative-generality' => '/blogs/refactoring/code-smells',
    'blogs/refactoring/temporary-field' => '/blogs/refactoring/code-smells',
] as $oldPath => $canonicalPath) {
    Route::redirect($oldPath, $canonicalPath, 301);
}

Route::redirect(
    'series/php-best-practices/solid-lsp',
    '/series/php-best-practices/solid-isp',
    301
);

Route::get('{slug}', ShowController::class)
    ->name('prezet.show')
    ->where('slug', '.*');
