<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection('prezet');

        if (! $schema->hasColumn('documents', 'views')) {
            $schema->table('documents', function (Blueprint $table): void {
                $table->unsignedBigInteger('views')->default(0)->after('content_type');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('prezet');

        if ($schema->hasColumn('documents', 'views')) {
            $schema->table('documents', function (Blueprint $table): void {
                $table->dropColumn('views');
            });
        }
    }
};
