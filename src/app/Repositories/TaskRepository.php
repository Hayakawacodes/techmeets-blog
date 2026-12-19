<?php

namespace App\Repositories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

// タスク（tasks テーブル）のDB操作をまとめるクラス
class TaskRepository
{
    // 指定したユーザーのタスク一覧（未完了が先、その中で新しい順）
    public function getByUser(int $userId): Collection
    {
        return Task::where('user_id', $userId)
            ->orderBy('is_done')   // false(0) = 未完了 が先に来る
            ->latest()
            ->get();
    }

    // 1件取得（見つからなければ404）
    public function findById(int $id): Task
    {
        return Task::findOrFail($id);
    }

    // 作成
    public function create(array $data): Task
    {
        return Task::create($data);
    }

    // 更新
    public function update(Task $task, array $data): Task
    {
        $task->update($data);
        return $task;
    }

    // 削除
    public function delete(Task $task): void
    {
        $task->delete();
    }
}
