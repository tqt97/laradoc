<?php

namespace App\Jobs;

use App\Models\PrezetDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IncrementPostView implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $postId,
        public string $eventId = '',
        public ?string $viewedAt = null,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $connection = DB::connection('prezet');

        $connection->transaction(function () use ($connection): void {
            $inserted = $connection->table('document_view_events')->insertOrIgnore([
                'id' => $this->eventId ?: (string) Str::uuid(),
                'document_id' => $this->postId,
                'viewed_at' => $this->viewedAt ?? now()->toDateTimeString(),
            ]);

            if ($inserted === 0) {
                return;
            }

            PrezetDocument::whereKey($this->postId)->increment('views', 1, [
                'real_views' => DB::raw('real_views + 1'),
            ]);
        });
    }
}
