<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    // ===== 正常系 =====

    public function test_index_shows_only_own_tasks()
    {
        // 準備
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createTask($user, ['title' => '自分のタスク']);
        $this->createTask($otherUser, ['title' => '他人のタスク']);

        // 実行
        $response = $this->actingAs($user)->get(route('tasks.index'));

        // 検証
        $response->assertOk();
        $response->assertViewIs('tasks.index');
        $response->assertSee('自分のタスク');
        $response->assertDontSee('他人のタスク');
    }

    public function test_index_shows_undone_tasks_first_and_newest_first()
    {
        // 準備（作成日時をずらして3件作る。完了済みのタスクを一番新しくしておく）
        $user = User::factory()->create();
        $this->travelTo(now()->subDays(3));
        $oldTask = $this->createTask($user, ['title' => '古い未完了']);
        $this->travelBack();
        $this->travelTo(now()->subDays(2));
        $newTask = $this->createTask($user, ['title' => '新しい未完了']);
        $this->travelBack();
        $doneTask = $this->createTask($user, ['title' => '完了済み', 'is_done' => true]);

        // 実行
        $response = $this->actingAs($user)->get(route('tasks.index'));

        // 検証（未完了が先、その中で新しい順）
        $response->assertOk();
        $this->assertSame(
            [$newTask->id, $oldTask->id, $doneTask->id],
            $response->viewData('tasks')->pluck('id')->all()
        );
    }

    public function test_user_can_open_create_page()
    {
        // 準備
        $user = User::factory()->create();

        // 実行
        $response = $this->actingAs($user)->get(route('tasks.create'));

        // 検証
        $response->assertOk();
        $response->assertViewIs('tasks.create');
    }

    public function test_user_can_create_task()
    {
        // 準備
        $user = User::factory()->create();

        // 実行
        $response = $this->actingAs($user)->post(route('tasks.store'), ['title' => '新しいタスク']);

        // 検証（作った人はログイン中のユーザー、最初は未完了）
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('tasks.index'));
        $response->assertSessionHas('success', 'タスクを作成しました');
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'title' => '新しいタスク',
            'user_id' => $user->id,
            'is_done' => false,
        ]);
    }

    public function test_owner_can_open_edit_page()
    {
        // 準備
        $user = User::factory()->create();
        $task = $this->createTask($user, ['title' => '編集前のタスク']);

        // 実行
        $response = $this->actingAs($user)->get(route('tasks.edit', $task));

        // 検証
        $response->assertOk();
        $response->assertViewIs('tasks.edit');
        $response->assertSee('編集前のタスク');
    }

    public function test_owner_can_update_task()
    {
        // 準備
        $user = User::factory()->create();
        $task = $this->createTask($user);

        // 実行
        $response = $this->actingAs($user)->put(route('tasks.update', $task), ['title' => '更新後のタスク']);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('tasks.index'));
        $response->assertSessionHas('success', 'タスクを更新しました');
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => '更新後のタスク',
            'user_id' => $user->id,
            'is_done' => false,
        ]);
    }

    public function test_owner_can_mark_task_as_done()
    {
        // 準備
        $user = User::factory()->create();
        $task = $this->createTask($user, ['is_done' => false]);

        // 実行
        $response = $this->actingAs($user)->patch(route('tasks.toggle', $task));

        // 検証
        $response->assertRedirect(route('tasks.index'));
        $response->assertSessionHas('success', 'タスクを完了にしました');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_done' => true]);
    }

    public function test_owner_can_return_task_to_undone()
    {
        // 準備
        $user = User::factory()->create();
        $task = $this->createTask($user, ['is_done' => true]);

        // 実行
        $response = $this->actingAs($user)->patch(route('tasks.toggle', $task));

        // 検証
        $response->assertRedirect(route('tasks.index'));
        $response->assertSessionHas('success', 'タスクを未完了に戻しました');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_done' => false]);
    }

    public function test_owner_can_delete_task()
    {
        // 準備（消すタスクと、残すタスクを作る）
        $user = User::factory()->create();
        $task = $this->createTask($user);
        $remainingTask = $this->createTask($user);

        // 実行
        $response = $this->actingAs($user)->delete(route('tasks.destroy', $task));

        // 検証
        $response->assertRedirect(route('tasks.index'));
        $response->assertSessionHas('success', 'タスクを削除しました');
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->assertDatabaseHas('tasks', ['id' => $remainingTask->id]);
    }

    // ===== 異常系 =====

    public function test_title_is_required_when_creating()
    {
        // 準備
        $user = User::factory()->create();

        // 実行
        $response = $this->actingAs($user)->post(route('tasks.store'), ['title' => '']);

        // 検証
        $response->assertSessionHasErrors(['title']);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_title_is_required_when_updating()
    {
        // 準備
        $user = User::factory()->create();
        $task = $this->createTask($user);

        // 実行
        $response = $this->actingAs($user)->put(route('tasks.update', $task), ['title' => '']);

        // 検証
        $response->assertSessionHasErrors(['title']);
        $this->assertTaskUnchanged($task);
    }

    public function test_missing_task_returns_404()
    {
        // 準備（存在しないIDを使う）
        $user = User::factory()->create();
        $missingId = 999;

        // 実行
        $editResponse = $this->actingAs($user)->get(route('tasks.edit', $missingId));
        $updateResponse = $this->actingAs($user)->put(route('tasks.update', $missingId), ['title' => '更新']);
        $toggleResponse = $this->actingAs($user)->patch(route('tasks.toggle', $missingId));
        $deleteResponse = $this->actingAs($user)->delete(route('tasks.destroy', $missingId));

        // 検証
        $editResponse->assertNotFound();
        $updateResponse->assertNotFound();
        $toggleResponse->assertNotFound();
        $deleteResponse->assertNotFound();
    }

    // ===== 境界値 =====

    // 境界値: 255文字（有効範囲の上限）
    public function test_title_with_255_characters_is_valid()
    {
        // 準備
        $user = User::factory()->create();
        $title = str_repeat('あ', 255);

        // 実行
        $response = $this->actingAs($user)->post(route('tasks.store'), ['title' => $title]);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', ['title' => $title]);
    }

    // 直後値: 256文字（上限の1つ超 → 無効）
    public function test_title_with_256_characters_is_invalid()
    {
        // 準備
        $user = User::factory()->create();
        $title = str_repeat('あ', 256);

        // 実行
        $response = $this->actingAs($user)->post(route('tasks.store'), ['title' => $title]);

        // 検証
        $response->assertSessionHasErrors(['title']);
        $this->assertDatabaseCount('tasks', 0);
    }

    // ===== 認可（他人のタスク） =====

    public function test_other_user_cannot_open_edit_page()
    {
        // 準備
        $task = $this->createTask(User::factory()->create());
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->get(route('tasks.edit', $task));

        // 検証
        $response->assertForbidden();
        $this->assertTaskUnchanged($task);
    }

    public function test_other_user_cannot_update_task()
    {
        // 準備
        $task = $this->createTask(User::factory()->create());
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->put(route('tasks.update', $task), ['title' => '書き換え']);

        // 検証
        $response->assertForbidden();
        $this->assertTaskUnchanged($task);
    }

    public function test_other_user_cannot_toggle_task()
    {
        // 準備
        $task = $this->createTask(User::factory()->create());
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->patch(route('tasks.toggle', $task));

        // 検証
        $response->assertForbidden();
        $this->assertTaskUnchanged($task);
    }

    public function test_other_user_cannot_delete_task()
    {
        // 準備
        $task = $this->createTask(User::factory()->create());
        $otherUser = User::factory()->create();

        // 実行
        $response = $this->actingAs($otherUser)->delete(route('tasks.destroy', $task));

        // 検証
        $response->assertForbidden();
        $this->assertTaskUnchanged($task);
    }

    // ===== 認可（未ログイン） =====

    public function test_guest_is_redirected_to_login()
    {
        // 準備
        $task = $this->createTask(User::factory()->create());

        // 実行
        $responses = [
            $this->get(route('tasks.index')),
            $this->get(route('tasks.create')),
            $this->post(route('tasks.store'), ['title' => '未ログインの作成']),
            $this->get(route('tasks.edit', $task)),
            $this->put(route('tasks.update', $task), ['title' => '書き換え']),
            $this->patch(route('tasks.toggle', $task)),
            $this->delete(route('tasks.destroy', $task)),
        ];

        // 検証（どの操作もログイン画面へ移動し、DBは変わらない）
        foreach ($responses as $response) {
            $response->assertRedirect(route('login'));
        }
        $this->assertDatabaseCount('tasks', 1);
        $this->assertTaskUnchanged($task);
    }

    // ===== テストで共通に使う処理 =====

    // 指定したユーザーのタスクを作る（Factory がないので create() を使う）
    private function createTask(User $user, array $overrides = []): Task
    {
        return Task::create(array_merge([
            'title' => '元のタスク',
            'is_done' => false,
            'user_id' => $user->id,
        ], $overrides));
    }

    // DBのタスクが、元の内容のまま残っていることを確認する
    private function assertTaskUnchanged(Task $task): void
    {
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => $task->title,
            'is_done' => $task->is_done,
            'user_id' => $task->user_id,
        ]);
    }
}
