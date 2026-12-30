<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
