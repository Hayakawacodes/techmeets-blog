<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_posts()
    {
        // 準備
        $user = User::factory()->create();
        Post::factory()->count(3)->create();

        // 実行
        $response = $this->actingAs($user)->get('/posts');

        // 検証
        $response->assertStatus(200);
        $response->assertViewIs('posts.index');
        $response->assertViewHas('posts');
    }

    public function test_authenticated_user_can_create_post()
    {
        // 準備
        $user = User::factory()->create();

        // 実行
        $response = $this->actingAs($user)->post('/posts', [
            'title' => 'Test Post',
            'content' => 'This is a test post.',
            'category' => '日記',
        ]);

        // 検証
        $response->assertRedirect(route('posts.index'));
        $this->assertDatabaseHas('posts', [
            'title' => 'Test Post',
            'user_id' => $user->id,
        ]);
    }

    public function test_guest_cannot_create_post()
    {
        $response = $this->post('/posts', [
            'title' => 'Test Post',
            'content' => 'This is a test post.',
        ]);

        $response->assertRedirect('/login');
    }

    public function test_post_validation()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/posts', [
            'title' => '',
            'content' => 'This is a test post.',
            'category' => '日記',
        ]);

        $response->assertSessionHasErrors(['title']);
    }

    // ===== 表示・更新・削除 =====

    public function test_post_detail_shows_title_and_content()
    {
        // 準備
        $post = Post::factory()->create([
            'title' => '詳細画面のタイトル',
            'content' => '詳細画面の本文です。',
        ]);

        // 実行
        $response = $this->get(route('posts.show', $post));

        // 検証
        $response->assertOk();
        $response->assertViewIs('posts.show');
        $response->assertSee('詳細画面のタイトル');
        $response->assertSee('詳細画面の本文です。');
    }

    public function test_owner_can_open_edit_page()
    {
        // 準備
        $post = Post::factory()->create(['title' => '編集前のタイトル']);

        // 実行
        $response = $this->actingAs($post->user)->get(route('posts.edit', $post));

        // 検証
        $response->assertOk();
        $response->assertViewIs('posts.edit');
        $response->assertSee('編集前のタイトル');
    }

    public function test_owner_can_update_post()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->actingAs($post->user)->put(route('posts.update', $post), [
            'title' => '更新後のタイトル',
            'content' => '更新後の本文',
            'category' => '技術',
        ]);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => '更新後のタイトル',
            'content' => '更新後の本文',
            'category' => '技術',
            'user_id' => $post->user_id,
        ]);
    }

    public function test_owner_can_delete_post()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->actingAs($post->user)->delete(route('posts.destroy', $post));

        // 検証
        $response->assertRedirect(route('posts.index'));
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    // ===== 認可（他人の投稿） =====

    public function test_other_user_cannot_open_edit_page()
    {
        // 準備
        $post = Post::factory()->create();
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->get(route('posts.edit', $post));

        // 検証
        $response->assertForbidden();
        $this->assertPostUnchanged($post);
    }

    public function test_other_user_cannot_update_post()
    {
        // 準備
        $post = Post::factory()->create();
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->put(route('posts.update', $post), $this->validData());

        // 検証
        $response->assertForbidden();
        $this->assertPostUnchanged($post);
    }

    public function test_other_user_cannot_delete_post()
    {
        // 準備
        $post = Post::factory()->create();
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->delete(route('posts.destroy', $post));

        // 検証
        $response->assertForbidden();
        $this->assertPostUnchanged($post);
    }

    // ===== 認可（未ログイン） =====

    public function test_guest_cannot_open_edit_page()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->get(route('posts.edit', $post));

        // 検証
        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_update_post()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->put(route('posts.update', $post), $this->validData());

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertPostUnchanged($post);
    }

    public function test_guest_cannot_delete_post()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->delete(route('posts.destroy', $post));

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertPostUnchanged($post);
    }

    // ===== バリデーション =====

    public function test_content_and_category_are_required()
    {
        // 準備
        $user = User::factory()->create();
        $data = $this->validData(['content' => '', 'category' => '']);

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['content', 'category']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_category_must_be_in_the_list()
    {
        // 準備
        $user = User::factory()->create();
        $data = $this->validData(['category' => '存在しないカテゴリー']);

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['category']);
        $this->assertDatabaseCount('posts', 0);
    }

    // 境界値: 255文字（有効範囲の上限）
    public function test_title_with_255_characters_is_valid()
    {
        // 準備
        $user = User::factory()->create();
        $title = str_repeat('あ', 255);

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $this->validData(['title' => $title]));

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.index'));
        $this->assertDatabaseHas('posts', ['title' => $title]);
    }

    // 直後値: 256文字（上限の1つ超 → 無効）
    public function test_title_with_256_characters_is_invalid()
    {
        // 準備
        $user = User::factory()->create();
        $title = str_repeat('あ', 256);

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $this->validData(['title' => $title]));

        // 検証
        $response->assertSessionHasErrors(['title']);
        $this->assertDatabaseCount('posts', 0);
    }

    // 境界値: 2048KB（有効範囲の上限）
    public function test_image_with_2048_kilobytes_is_valid()
    {
        // 準備
        Storage::fake('s3');
        $user = User::factory()->create();
        $image = UploadedFile::fake()->create('test.jpg', 2048, 'image/jpeg');

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $this->validData(['image' => $image]));

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.index'));
        $imagePath = Post::sole()->image_path;
        $this->assertNotNull($imagePath);
        Storage::disk('s3')->assertExists($imagePath);
    }

    // 直後値: 2049KB（上限の1つ超 → 無効）
    public function test_image_with_2049_kilobytes_is_invalid()
    {
        // 準備
        Storage::fake('s3');
        $user = User::factory()->create();
        $image = UploadedFile::fake()->create('test.jpg', 2049, 'image/jpeg');

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $this->validData(['image' => $image]));

        // 検証
        $response->assertSessionHasErrors(['image']);
        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_non_image_file_is_invalid()
    {
        // 準備
        Storage::fake('s3');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');

        // 実行
        $response = $this->actingAs($user)->post(route('posts.store'), $this->validData(['image' => $file]));

        // 検証
        $response->assertSessionHasErrors(['image']);
        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    // ===== テストで共通に使う処理 =====

    // 正しい入力データ。変えたい項目だけを渡すと上書きできる
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => '正しいタイトル',
            'content' => '正しい本文',
            'category' => '日記',
        ], $overrides);
    }

    // DBの投稿が、元の内容のまま残っていることを確認する
    private function assertPostUnchanged(Post $post): void
    {
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => $post->title,
            'content' => $post->content,
            'category' => $post->category,
            'user_id' => $post->user_id,
        ]);
    }
}
