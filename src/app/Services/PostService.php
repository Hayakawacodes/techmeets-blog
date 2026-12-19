<?php

namespace App\Services;

use App\Models\Post;
use App\Repositories\PostRepository;

// 投稿の「ルール（業務の決まりごと）」をまとめるクラス
// DBの読み書きそのものは PostRepository に任せる
// 「誰が編集・削除してよいか」の判定は PostPolicy の担当なので、ここでは行わない
class PostService
{
    public function __construct(
        private PostRepository $postRepository
    ) {
    }

    // 投稿を作成する（ルール：投稿者はログイン中のユーザー）
    public function createPost(array $data, int $userId): Post
    {
        $data['user_id'] = $userId;

        return $this->postRepository->create($data);
    }

    // 投稿を更新する（呼ぶ前に Controller で PostPolicy の update を確認しておく）
    public function updatePost(Post $post, array $data): Post
    {
        return $this->postRepository->update($post, $data);
    }

    // 投稿を削除する（呼ぶ前に Controller で PostPolicy の delete を確認しておく）
    public function deletePost(Post $post): void
    {
        $this->postRepository->delete($post);
    }
}
