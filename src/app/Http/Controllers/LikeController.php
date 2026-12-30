<?php

namespace App\Http\Controllers;

use App\Models\Post;

class LikeController extends Controller
{
    // いいね ⇔ 取り消し を切り替える
    public function toggle(Post $post)
    {
        // toggle() は、いいねがなければ追加し、あれば削除する
        $post->likedUsers()->toggle(auth()->id());

        return redirect()->route('posts.show', $post);
    }
}
