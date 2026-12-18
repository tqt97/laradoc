<?php

namespace App\Http\Controllers\Prezet;

use App\Models\PrezetDocument;
use App\Support\PrezetCache;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SearchController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:2|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = $request->input('q');
        if (! is_string($query)) {
            throw new Exception('Query must be a string');
        }

        $type = in_array($request->query('type'), ['article', 'series', 'knowledge', 'snippets'], true) ? $request->query('type') : null;
        $series = is_string($request->query('series')) && preg_match('~^[a-z0-9/_-]+$~i', $request->query('series'))
            ? trim($request->query('series'), '/') : '';
        $seriesPath = strtr($series, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $normalizedQuery = mb_strtolower($query);
        $cacheKey = 'content_search_'.PrezetCache::version().'_'.md5($normalizedQuery.'|'.$type.'|'.$series);
        $results = Cache::remember($cacheKey, 300, function () use ($query, $normalizedQuery, $type, $series, $seriesPath) {
            $allDocuments = PrezetDocument::active()
                ->when($type === 'article', fn ($q) => $q->blogs())
                ->when($type === 'series', fn ($q) => $q->series())
                ->when($type === 'knowledge', fn ($q) => $q->inPath('knowledge'))
                ->when($type === 'snippets', fn ($q) => $q->snippets())
                ->when($series !== '', fn ($q) => $q->where(function ($seriesQuery) use ($series, $seriesPath) {
                    $seriesQuery->where('filepath', 'content/series/'.$series.'.md')
                        ->orWhereRaw("filepath LIKE ? ESCAPE '!'", ['content/series/'.$seriesPath.'/%']);
                }))
                ->whereIn('id', DB::connection('prezet')->table('document_search_index')
                    ->select('document_id')
                    ->whereRaw("normalized_content LIKE ? ESCAPE '!'", ['%'.strtr($normalizedQuery, ['!' => '!!', '%' => '!%', '_' => '!_']).'%']))
                ->orderByDesc('updated_at')->limit(250)->get();
            $documents = $allDocuments
                ->map(function ($document) use ($query) {
                    $title = (string) data_get($document->frontmatter, 'title', '');
                    $excerpt = (string) data_get($document->frontmatter, 'excerpt', data_get($document->frontmatter, 'description', ''));
                    $score = (mb_strtolower($title) === mb_strtolower($query) ? 100 : 0)
                        + (mb_stripos($title, $query) === 0 ? 50 : 0)
                        + (mb_stripos($title, $query) !== false ? 25 : 0)
                        + (mb_stripos($excerpt, $query) !== false ? 10 : 0);

                    return ['document' => $document, 'score' => $score];
                })
                ->sortByDesc('score')->take(30);

            return $documents->map(fn ($match) => $match['document'])->map(fn ($document) => [
                'id' => (string) $document->id,
                'text' => data_get($document->frontmatter, 'title', $document->slug),
                'slug' => $document->slug,
                'url' => str_starts_with($document->filepath, 'content/knowledge/')
                    ? route('knowledge.show', str_replace('knowledge/', '', $document->slug))
                    : (str_starts_with($document->filepath, 'content/series/') ? route('prezet.series.show', str_replace('series/', '', $document->slug)) : route('prezet.show', $document->slug)),
                'type' => str_starts_with($document->filepath, 'content/snippets/') ? 'snippets' : $document->content_type,
            ])->values();
        });

        return response()->json($results);
    }
}
