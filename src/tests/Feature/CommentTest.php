<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    // ===== 正常系 =====

    public function test_user_can_create_comment()
    {
        // 準備
        $user = User::factory()->create();
        $post = Post::factory()->create();

        // 実行
        $response = $this->actingAs($user)->post(route('comments.store', $post), ['body' => '新しいコメント']);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.show', $post));
        $response->assertSessionHas('success', 'コメントを投稿しました');
        $this->assertDatabaseCount('comments', 1);
        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => '新しいコメント',
        ]);
    }

    public function test_post_detail_shows_comment_and_author()
    {
        // 準備
        $user = User::factory()->create(['name' => 'コメントした人']);
        $post = Post::factory()->create();
        $this->createComment($user, $post, '画面に出るコメント');

        // 実行
        $response = $this->get(route('posts.show', $post));

        // 検証
        $response->assertOk();
        $response->assertSee('コメント（1件）');
        $response->assertSee('コメントした人');
        $response->assertSee('画面に出るコメント');
    }

    public function test_owner_can_delete_comment()
    {
        // 準備（消すコメントと、残すコメントを作る）
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $comment = $this->createComment($user, $post);
        $remainingComment = $this->createComment($user, $post);

        // 実行
        $response = $this->actingAs($user)->delete(route('comments.destroy', $comment));

        // 検証
        $response->assertRedirect(route('posts.show', $post));
        $response->assertSessionHas('success', 'コメントを削除しました');
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
        $this->assertDatabaseHas('comments', ['id' => $remainingComment->id]);
    }

    // ===== 異常系 =====

    public function test_body_is_required()
    {
        // 準備
        $user = User::factory()->create();
        $post = Post::factory()->create();

        // 実行
        $response = $this->actingAs($user)->post(route('comments.store', $post), ['body' => '']);

        // 検証
        $response->assertSessionHasErrors(['body']);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_on_missing_post_returns_404()
    {
        // 準備（存在しない投稿IDを使う）
        $user = User::factory()->create();
        $missingId = 999;

        // 実行
        $response = $this->actingAs($user)->post(route('comments.store', $missingId), ['body' => 'コメント']);

        // 検証
        $response->assertNotFound();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_deleting_missing_comment_returns_404()
    {
        // 準備（存在しないコメントIDを使う）
        $user = User::factory()->create();
        $missingId = 999;

        // 実行
        $response = $this->actingAs($user)->delete(route('comments.destroy', $missingId));

        // 検証
        $response->assertNotFound();
    }

    // ===== 境界値 =====

    // 境界値: 1000文字（有効範囲の上限）
    public function test_body_with_1000_characters_is_valid()
    {
        // 準備
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $body = str_repeat('あ', 1000);

        // 実行
        $response = $this->actingAs($user)->post(route('comments.store', $post), ['body' => $body]);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.show', $post));
        $this->assertDatabaseHas('comments', ['post_id' => $post->id, 'body' => $body]);
    }

    // 直後値: 1001文字（上限の1つ超 → 無効）
    public function test_body_with_1001_characters_is_invalid()
    {
        // 準備
        $user = User::factory()->create();
        $post = Post::factory()->create();
        $body = str_repeat('あ', 1001);

        // 実行
        $response = $this->actingAs($user)->post(route('comments.store', $post), ['body' => $body]);

        // 検証
        $response->assertSessionHasErrors(['body']);
        $this->assertDatabaseCount('comments', 0);
    }

    // ===== 認可（他人のコメント・未ログイン） =====

    // コメントには Policy がなく、Controller の中で本人かどうかを判定している
    public function test_other_user_cannot_delete_comment()
    {
        // 準備（投稿者であっても、他人のコメントは削除できない）
        $post = Post::factory()->create();
        $comment = $this->createComment(User::factory()->create(), $post);

        // 実行
        $response = $this->actingAs($post->user)->delete(route('comments.destroy', $comment));

        // 検証
        $response->assertForbidden();
        $this->assertCommentUnchanged($comment);
    }

    public function test_guest_cannot_create_comment()
    {
        // 準備
        $post = Post::factory()->create();

        // 実行
        $response = $this->post(route('comments.store', $post), ['body' => '未ログインのコメント']);

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_guest_cannot_delete_comment()
    {
        // 準備
        $comment = $this->createComment(User::factory()->create(), Post::factory()->create());

        // 実行
        $response = $this->delete(route('comments.destroy', $comment));

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertCommentUnchanged($comment);
    }

    // ===== テストで共通に使う処理 =====

    // 投稿にコメントを付ける（Factory がないので create() を使う）
    private function createComment(User $user, Post $post, string $body = '元のコメント'): Comment
    {
        return $post->comments()->create([
            'user_id' => $user->id,
            'body' => $body,
        ]);
    }

    // DBのコメントが、元の内容のまま残っていることを確認する
    private function assertCommentUnchanged(Comment $comment): void
    {
        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'post_id' => $comment->post_id,
            'user_id' => $comment->user_id,
            'body' => $comment->body,
        ]);
    }
}
