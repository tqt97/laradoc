<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('prezet');

        if (! $schema->hasTable('document_view_events')) {
            $schema->create('document_view_events', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->unsignedBigInteger('document_id');
                $table->timestamp('viewed_at');
                $table->index(['viewed_at', 'document_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('prezet')->dropIfExists('document_view_events');
    }
};
