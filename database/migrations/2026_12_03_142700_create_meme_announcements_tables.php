<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meme_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('message', 500)->nullable();
            $table->string('image_path')->nullable();
            $table->string('audio_path')->nullable();
            $table->timestamps();
        });

        Schema::create('meme_announcement_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meme_announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at');
            $table->unique(['meme_announcement_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meme_announcement_views');
        Schema::dropIfExists('meme_announcements');
    }
};
