<?php

namespace App\Repositories;

use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

// 投稿（posts テーブル）のDB操作をまとめるクラス
class PostRepository
{
    // 1ページに表示する件数
    private const PER_PAGE = 5;

    // 一覧（新しい順に5件ずつ。カテゴリーを指定したらそのカテゴリーだけ）
    public function paginate(?string $category = null): LengthAwarePaginator
    {
        return Post::query()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString(); // ページ移動しても ?category=... を残す
    }

    // 1件取得（見つからなければ404）
    public function findById(int $id): Post
    {
        return Post::findOrFail($id);
    }

    // 1件取得＋コメントとその書き込んだ人もまとめて読み込む（詳細画面用。見つからなければ404）
    // いいねの数も一緒に数える（liked_users_count で使える）
    public function findWithComments(int $id): Post
    {
        return Post::with('comments.user')
            ->withCount('likedUsers')
            ->findOrFail($id);
    }

    // 作成
    public function create(array $data): Post
    {
        return Post::create($data);
    }

    // 更新
    public function update(Post $post, array $data): Post
    {
        $post->update($data);
        return $post;
    }

    // 削除
    public function delete(Post $post): void
    {
        $post->delete();
    }
}
