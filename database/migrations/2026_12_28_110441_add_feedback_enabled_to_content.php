<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['events', 'news', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->boolean('feedback_enabled')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (['events', 'news', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('feedback_enabled');
            });
        }
    }
};
