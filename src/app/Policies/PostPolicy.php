<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

// 投稿に対して「誰が何をしてよいか」を決めるクラス
// App\Models\Post と名前が対応しているので、Laravel が自動で見つけてくれる（登録不要）
class PostPolicy
{
    // 編集（編集画面の表示・更新）してよいか：投稿者本人だけ
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    // 削除してよいか：投稿者本人だけ
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}
