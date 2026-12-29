<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publication_logs', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('publication_logs')->whereNull('actor_id')->exists()) {
            throw new RuntimeException('Cannot require a user ID while automated publication logs exist.');
        }

        Schema::table('publication_logs', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable(false)->change();
        });
    }
};
