<?php

namespace Tests\Feature\Api;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// 投稿APIには、まだ認証がない（未ログインでも操作できる）
// 後で認証を付けても使えるように、どのテストもログインした状態で実行する
class PostApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // 今の API は test@example.com のユーザーの投稿として保存するので、同じ人でログインする
        $this->user = User::factory()->create([
            'name' => 'APIの投稿者',
            'email' => 'test@example.com',
        ]);
        $this->actingAs($this->user);
    }

    // ===== 正常系 =====

    public function test_index_returns_5_posts_per_page_from_newest()
    {
        // 準備（作成日時をずらして、1ページの件数より1件多く作る）
        $posts = [];
        for ($i = 1; $i <= 6; $i++) {
            $posts[] = Post::factory()->create(['created_at' => now()->addMinutes($i)]);
        }
        $newestFirst = array_reverse(array_column($posts, 'id'));

        // 実行
        $firstPage = $this->getJson('/api/v1/posts');
        $secondPage = $this->getJson('/api/v1/posts?page=2');

        // 検証
        $firstPage->assertOk();
        $firstPage->assertJsonPath('meta.total', 6);
        $firstPage->assertJsonPath('meta.per_page', 5);
        $this->assertSame(array_slice($newestFirst, 0, 5), $firstPage->json('data.*.id'));
        $secondPage->assertOk();
        $this->assertSame([$newestFirst[5]], $secondPage->json('data.*.id'));
    }

    public function test_show_returns_only_public_fields()
    {
        // 準備
        $post = Post::factory()->create([
            'title' => 'APIのタイトル',
            'content' => 'APIの本文',
            'user_id' => $this->user->id,
        ]);

        // 実行
        $response = $this->getJson("/api/v1/posts/{$post->id}");

        // 検証（完全一致なので、メールアドレスなどの余計な項目があれば失敗する）
        $response->assertOk();
        $response->assertExactJson([
            'data' => [
                'id' => $post->id,
                'title' => 'APIのタイトル',
                'content' => 'APIの本文',
                'user' => ['name' => 'APIの投稿者'],
                'image_url' => null,
                'created_at' => $post->created_at->toISOString(),
            ],
        ]);
    }

    public function test_show_returns_image_url_when_post_has_image()
    {
        // 準備
        Storage::fake('s3');
        Storage::disk('s3')->put('images/test.jpg', 'dummy');
        $post = Post::factory()->create(['image_path' => 'images/test.jpg']);

        // 実行
        $response = $this->getJson("/api/v1/posts/{$post->id}");

        // 検証
        $response->assertOk();
        $this->assertIsString($response->json('data.image_url'));
        $this->assertStringContainsString('images/test.jpg', $response->json('data.image_url'));
    }

    public function test_store_creates_post()
    {
        // 準備
        $data = ['title' => 'APIで作成', 'content' => 'APIで作成した本文'];

        // 実行
        $response = $this->postJson('/api/v1/posts', $data);

        // 検証（category は入力欄がないので「日記」で保存される）
        $response->assertCreated();
        $post = Post::sole();
        $response->assertJsonPath('data.id', $post->id);
        $response->assertJsonPath('data.title', 'APIで作成');
        $response->assertJsonPath('data.content', 'APIで作成した本文');
        $response->assertJsonPath('data.user.name', 'APIの投稿者');
        $response->assertJsonPath('data.image_url', null);
        $this->assertDatabaseHas('posts', $data + [
            'category' => '日記',
            'user_id' => $this->user->id,
        ]);
    }

    // ===== 異常系 =====

    public function test_store_requires_title_and_content()
    {
        // 準備
        $data = ['title' => '', 'content' => ''];

        // 実行
        $response = $this->postJson('/api/v1/posts', $data);

        // 検証
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['title', 'content']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_missing_post_returns_404_json()
    {
        // 準備（存在しないIDを使う）
        $missingId = 999;

        // 実行
        $response = $this->getJson("/api/v1/posts/{$missingId}");

        // 検証（モデル名などの内部の情報は返さない）
        $response->assertNotFound();
        $response->assertExactJson(['message' => 'データが見つかりません']);
    }

    public function test_non_numeric_id_returns_404_json()
    {
        // 準備（Accept ヘッダーを付けない、普通のリクエストにする）
        $url = '/api/v1/posts/abc';

        // 実行
        $response = $this->get($url);

        // 検証（/api/ のエラーは、いつも JSON で返る）
        $response->assertNotFound();
        $response->assertExactJson(['message' => 'データが見つかりません']);
    }

    // ===== 境界値 =====

    // 境界値: 200文字（有効範囲の上限）
    public function test_title_with_200_characters_is_valid()
    {
        // 準備
        $title = str_repeat('あ', 200);

        // 実行
        $response = $this->postJson('/api/v1/posts', ['title' => $title, 'content' => '本文']);

        // 検証
        $response->assertCreated();
        $response->assertJsonPath('data.title', $title);
        $this->assertDatabaseHas('posts', ['title' => $title]);
    }

    // 直後値: 201文字（上限の1つ超 → 無効）
    public function test_title_with_201_characters_is_invalid()
    {
        // 準備
        $title = str_repeat('あ', 201);

        // 実行
        $response = $this->postJson('/api/v1/posts', ['title' => $title, 'content' => '本文']);

        // 検証
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['title']);
        $this->assertDatabaseCount('posts', 0);
    }
}
