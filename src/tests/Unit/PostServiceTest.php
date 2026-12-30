<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostServiceTest extends TestCase
{
    use RefreshDatabase;

    private PostService $postService;

    protected function setUp(): void
    {
        parent::setUp();

        // 画像の保存先（s3）を偽物に置き換える。本物のS3には接続しない
        Storage::fake('s3');

        $this->postService = app(PostService::class);
    }

    // 正常系: 投稿者つきでDBに保存される
    public function test_create_post_saves_post_with_user()
    {
        // 準備
        $user = User::factory()->create();
        $data = [
            'title' => 'テスト投稿',
            'content' => 'テストの本文です。',
            'category' => '日記',
        ];

        // 実行
        $post = $this->postService->createPost($data, $user->id);

        // 検証
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'テスト投稿',
            'content' => 'テストの本文です。',
            'category' => '日記',
            'user_id' => $user->id,
            'image_path' => null,
        ]);
    }

    // 正常系: 画像つきで作成すると、画像も保存される
    public function test_create_post_with_image_stores_image()
    {
        // 準備
        $user = User::factory()->create();
        $data = [
            'title' => '画像つき投稿',
            'content' => 'テストの本文です。',
            'category' => '日記',
        ];
        $image = UploadedFile::fake()->create('test.jpg', 100, 'image/jpeg');

        // 実行
        $post = $this->postService->createPost($data, $user->id, $image);

        // 検証
        $this->assertNotNull($post->image_path);
        $this->assertStringStartsWith('images/', $post->image_path);
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'image_path' => $post->image_path,
        ]);
        Storage::disk('s3')->assertExists($post->image_path);
    }

    // 正常系: 更新すると、DBの内容が変わる
    public function test_update_post_changes_database()
    {
        // 準備
        $post = Post::factory()->create(['title' => '変更前のタイトル']);

        // 実行
        $this->postService->updatePost($post, [
            'title' => '変更後のタイトル',
            'content' => '変更後の本文',
            'category' => '技術',
        ]);

        // 検証
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => '変更後のタイトル',
            'content' => '変更後の本文',
            'category' => '技術',
            'user_id' => $post->user_id,
        ]);
        $this->assertDatabaseMissing('posts', ['title' => '変更前のタイトル']);
    }

    // 正常系: 画像を差し替えると、新しい画像が残り、古い画像が消える
    public function test_update_post_replaces_old_image()
    {
        // 準備
        $oldPath = $this->storeOldImage();
        $post = Post::factory()->create(['image_path' => $oldPath]);
        $newImage = UploadedFile::fake()->create('test.jpg', 100, 'image/jpeg');

        // 実行
        $this->postService->updatePost($post, ['title' => '画像を差し替え'], $newImage);

        // 検証
        $newPath = $post->fresh()->image_path;
        $this->assertNotNull($newPath);
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('s3')->assertExists($newPath);
        Storage::disk('s3')->assertMissing($oldPath);
    }

    // 正常系: 画像なしで更新すると、元の画像が残る
    public function test_update_post_without_image_keeps_old_image()
    {
        // 準備
        $oldPath = $this->storeOldImage();
        $post = Post::factory()->create(['image_path' => $oldPath]);

        // 実行
        $this->postService->updatePost($post, ['title' => 'タイトルだけ変更']);

        // 検証
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'タイトルだけ変更',
            'image_path' => $oldPath,
        ]);
        Storage::disk('s3')->assertExists($oldPath);
    }

    // 正常系: 削除すると、DBからも画像も消える
    public function test_delete_post_removes_post_and_image()
    {
        // 準備
        $path = $this->storeOldImage();
        $post = Post::factory()->create(['image_path' => $path]);

        // 実行
        $this->postService->deletePost($post);

        // 検証
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('s3')->assertMissing($path);
    }

    // 異常系: 必須の category がないと例外が発生し、投稿は保存されない
    public function test_create_post_without_category_throws_exception()
    {
        // 準備
        $user = User::factory()->create();
        $data = [
            'title' => 'カテゴリーなし',
            'content' => 'テストの本文です。',
        ];
        $exception = null;

        // 実行（例外の後にDBも確認したいので、ここで受け止める）
        try {
            $this->postService->createPost($data, $user->id);
        } catch (QueryException $e) {
            $exception = $e;
        }

        // 検証
        $this->assertNotNull($exception, '例外が発生しませんでした');
        $this->assertStringContainsString('category', $exception->getMessage());
        $this->assertDatabaseCount('posts', 0);
    }

    // すでに保存されている画像を用意して、そのパスを返す
    private function storeOldImage(): string
    {
        $path = UploadedFile::fake()->create('test.jpg', 100, 'image/jpeg')->store('images', 's3');
        Storage::disk('s3')->assertExists($path);

        return $path;
    }
}
