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
        Schema::create('likes', function (Blueprint $table) {
            $table->id();
            // いいねした人（ユーザーが消えたら、そのいいねも消える）
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // いいねされた投稿（投稿が消えたら、そのいいねも消える）
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // 1人が1つの投稿につけられるいいねは1つまで
            $table->unique(['user_id', 'post_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('likes');
    }
};
