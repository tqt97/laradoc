<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SuggestContentLinks extends Command
{
    protected $signature = 'content:suggest-links {file : Markdown file to analyze} {--limit=10 : Maximum suggestions}';

    protected $description = 'Suggest related Laradoc articles for a Markdown file';

    public function handle(): int
    {
        $contentRoot = realpath(base_path('prezet/content'));
        $path = realpath(base_path($this->argument('file')));
        if (! $contentRoot || ! $path || ! str_starts_with($path, $contentRoot.DIRECTORY_SEPARATOR) || ! is_file($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'md') {
            $this->error('Provide a Markdown file inside prezet/content.');

            return self::FAILURE;
        }

        $sourceType = str_contains($path, DIRECTORY_SEPARATOR.'blogs'.DIRECTORY_SEPARATOR) ? 'blogs'
            : (str_contains($path, DIRECTORY_SEPARATOR.'knowledge'.DIRECTORY_SEPARATOR) ? 'knowledge' : null);
        if (! $sourceType) {
            $this->warn('Related-link suggestions currently support blog and knowledge documents.');

            return self::SUCCESS;
        }

        $source = file_get_contents($path);
        $plain = preg_replace('/^---\s*\R.*?\R---\s*\R/s', '', $source) ?? $source;
        $tokens = collect(preg_split('/[^\pL\pN]+/u', Str::lower($plain)) ?: [])
            ->filter(fn ($word) => mb_strlen($word) >= 4)->countBy();
        $limit = max(1, min(30, (int) $this->option('limit')));

        $contentRoot = base_path('prezet/content');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($contentRoot, \FilesystemIterator::SKIP_DOTS));
        $suggestions = collect(iterator_to_array($files, false))
            ->filter(fn ($file) => $file->isFile() && $file->getExtension() === 'md')
            ->map(fn ($file) => $file->getPathname())
            ->filter(fn ($candidate) => str_contains($candidate, DIRECTORY_SEPARATOR.$sourceType.DIRECTORY_SEPARATOR))
            ->reject(fn ($candidate) => realpath($candidate) === realpath($path))
            ->map(function ($candidate) use ($tokens) {
                $text = Str::lower(file_get_contents($candidate) ?: '');
                $score = $tokens->sum(fn ($count, $word) => substr_count($text, $word) * min($count, 3));

                return ['path' => $candidate, 'score' => $score, 'relative' => str_replace(base_path().'/', '', $candidate)];
            })
            ->filter(fn ($item) => $item['score'] > 0)
            ->sortByDesc('score')->take($limit)->values();

        if ($suggestions->isEmpty()) {
            $this->info('No related documents found.');

            return self::SUCCESS;
        }

        $this->table(['Relevance', 'Related URL'], $suggestions->map(function ($item) use ($sourceType, $contentRoot) {
            $slug = substr($item['path'], strlen($contentRoot.DIRECTORY_SEPARATOR.$sourceType.DIRECTORY_SEPARATOR));
            $slug = preg_replace('/\.md$/', '', $slug);

            return [$item['score'], '/'.$sourceType.'/'.$slug];
        })->all());
        $this->line('Use selected URLs in the related frontmatter list.');

        return self::SUCCESS;
    }
}
