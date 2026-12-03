<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('meme_announcements', 'announcements');
        Schema::rename('meme_announcement_views', 'announcement_views');

        Schema::table('announcement_views', function (Blueprint $table) {
            $table->renameColumn('meme_announcement_id', 'announcement_id');
        });
    }

    public function down(): void
    {
        Schema::table('announcement_views', function (Blueprint $table) {
            $table->renameColumn('announcement_id', 'meme_announcement_id');
        });

        Schema::rename('announcement_views', 'meme_announcement_views');
        Schema::rename('announcements', 'meme_announcements');
    }
};
