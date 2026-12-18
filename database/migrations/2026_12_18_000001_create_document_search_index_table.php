<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('prezet')->create('document_search_index', function (Blueprint $table) {
            $table->foreignId('document_id')->primary()->constrained('documents')->cascadeOnDelete();
            $table->longText('content');
            $table->longText('normalized_content');
            $table->timestamp('indexed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('prezet')->dropIfExists('document_search_index');
    }
};
