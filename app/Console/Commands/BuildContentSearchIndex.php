<?php

namespace App\Console\Commands;

use App\Models\PrezetDocument;
use App\Support\PrezetCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class BuildContentSearchIndex extends Command
{
    protected $signature = 'content:search-index';

    protected $description = 'Build the searchable Markdown content index';

    public function handle(): int
    {
        $count = 0;

        try {
            DB::connection('prezet')->transaction(function () use (&$count) {
                $index = DB::connection('prezet')->table('document_search_index');
                PrezetDocument::active()->select(['id', 'filepath'])->orderBy('id')->chunk(100, function ($documents) use ($index, &$count) {
                    $rows = [];
                    foreach ($documents as $document) {
                        $path = base_path('prezet/'.$document->filepath);
                        if (! is_file($path) || ! is_readable($path)) {
                            throw new RuntimeException("Cannot read Markdown file: {$document->filepath}");
                        }

                        $content = file_get_contents($path);
                        if ($content === false) {
                            throw new RuntimeException("Failed reading Markdown file: {$document->filepath}");
                        }

                        $rows[] = [
                            'document_id' => $document->id,
                            'content' => $content,
                            'normalized_content' => mb_strtolower($content),
                            'indexed_at' => now(),
                        ];
                    }

                    if ($rows !== []) {
                        $index->upsert($rows, ['document_id'], ['content', 'normalized_content', 'indexed_at']);
                        $count += count($rows);
                    }
                });

                $activeIds = DB::connection('prezet')->table('documents')->where('draft', false)->select('id');
                DB::connection('prezet')->table('document_search_index')
                    ->whereNotIn('document_id', $activeIds)->delete();
            });
        } catch (Throwable $exception) {
            $this->error('Search index rebuild failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        PrezetCache::invalidate();
        $this->info("Indexed {$count} Markdown document(s).");

        return self::SUCCESS;
    }
}
