<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    // コメントを保存する
    public function store(Request $request, Post $post)
    {
        $validated = $request->validate([
            'body' => 'required|max:1000',
        ]);

        // この投稿に、ログイン中のユーザーのコメントとして保存する
        $post->comments()->create([
            'user_id' => auth()->id(),
            'body' => $validated['body'],
        ]);

        return redirect()->route('posts.show', $post)->with('success', 'コメントを投稿しました');
    }

    // コメントを削除する
    public function destroy(Comment $comment)
    {
        // 自分のコメントでなければ403エラー
        if ($comment->user_id !== auth()->id()) {
            abort(403, 'この操作は許可されていません');
        }

        $postId = $comment->post_id;
        $comment->delete();

        return redirect()->route('posts.show', $postId)->with('success', 'コメントを削除しました');
    }
}