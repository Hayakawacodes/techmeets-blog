<?php

namespace App\Services;

use App\Models\Post;
use App\Repositories\PostRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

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
    // 画像があれば S3 に保存し、そのパスを image_path に入れる
    public function createPost(array $data, int $userId, ?UploadedFile $image = null): Post
    {
        unset($data['image']); // ファイル本体はDBに入れない（入れるのはパスだけ）
        $data['user_id'] = $userId;

        if ($image) {
            $data['image_path'] = $this->storeImage($image);
        }

        return $this->postRepository->create($data);
    }

    // 投稿を更新する（呼ぶ前に Controller で PostPolicy の update を確認しておく）
    // 新しい画像があれば S3 に保存し、更新が終わってから古い画像を S3 から削除する
    public function updatePost(Post $post, array $data, ?UploadedFile $image = null): Post
    {
        unset($data['image']);
        $oldImagePath = $post->image_path;

        if ($image) {
            $data['image_path'] = $this->storeImage($image);
        }

        $post = $this->postRepository->update($post, $data);

        // DBの更新が成功してから古い画像を消す（先に消すと、失敗したとき画像が無くなるため）
        if ($image && $oldImagePath) {
            Storage::disk('s3')->delete($oldImagePath);
        }

        return $post;
    }

    // 投稿を削除する（呼ぶ前に Controller で PostPolicy の delete を確認しておく）
    // 画像が付いていれば S3 の画像も削除する
    public function deletePost(Post $post): void
    {
        $imagePath = $post->image_path;

        $this->postRepository->delete($post);

        if ($imagePath) {
            Storage::disk('s3')->delete($imagePath);
        }
    }

    // 画像を S3 の images/ フォルダに保存して、保存先のパス（例：images/abc123.jpg）を返す
    private function storeImage(UploadedFile $image): string
    {
        $path = Storage::disk('s3')->put('images', $image);

        // config/filesystems.php の s3 は 'throw' => false なので、失敗すると false が返る
        if ($path === false) {
            throw new RuntimeException('画像をS3に保存できませんでした。');
        }

        return $path;
    }
}
