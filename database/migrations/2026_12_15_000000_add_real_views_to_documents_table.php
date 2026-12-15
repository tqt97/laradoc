<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('prezet');

        if (! $schema->hasColumn('documents', 'real_views')) {
            $schema->table('documents', function (Blueprint $table): void {
                $table->unsignedBigInteger('real_views')->default(0);
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('prezet');

        if ($schema->hasColumn('documents', 'real_views')) {
            $schema->table('documents', function (Blueprint $table): void {
                $table->dropColumn('real_views');
            });
        }
    }
};
