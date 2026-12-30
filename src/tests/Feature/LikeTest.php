<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_like_post()
    {
        // 準備
        $user = User::factory()->create();
        $post = Post::factory()->create();

        // 実行
        $response = $this->actingAs($user)->post("/posts/{$post->id}/like");

        // 検証
        $response->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseCount('likes', 1);
        $this->assertDatabaseHas('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
    }

    public function test_liking_again_removes_like()
    {
        // 準備（1回目のいいねを済ませておく）
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $this->actingAs($user)->post("/posts/{$post->id}/like")
            ->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseCount('likes', 1);

        // 実行（もう一度押す）
        $response = $this->actingAs($user)->post("/posts/{$post->id}/like");

        // 検証
        $response->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseCount('likes', 0);
    }

    public function test_post_detail_shows_like_count()
    {
        // 準備（2人がいいねする）
        $post = Post::factory()->create();
        $users = User::factory()->count(2)->create();
        foreach ($users as $user) {
            $this->actingAs($user)->post("/posts/{$post->id}/like");
        }

        // 実行
        $response = $this->get(route('posts.show', $post));

        // 検証
        $response->assertOk();
        $response->assertSee('いいね 2');
    }

    public function test_guest_cannot_like_post()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->post("/posts/{$post->id}/like");

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('likes', 0);
    }
}
