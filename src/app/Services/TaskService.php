<?php

namespace App\Services;

use App\Models\Task;
use App\Repositories\TaskRepository;

// タスクの「ルール（業務の決まりごと）」をまとめるクラス
// DBの読み書きそのものは TaskRepository に任せる
// 「誰が見る・編集・削除してよいか」の判定は TaskPolicy の担当なので、ここでは行わない
class TaskService
{
    public function __construct(
        private TaskRepository $taskRepository
    ) {
    }

    // タスクを作成する（ルール：作った人はログイン中のユーザー、最初は未完了）
    public function createTask(array $data, int $userId): Task
    {
        $data['user_id'] = $userId;
        $data['is_done'] = false;

        return $this->taskRepository->create($data);
    }

    // タスクを更新する（呼ぶ前に Controller で TaskPolicy の update を確認しておく）
    public function updateTask(Task $task, array $data): Task
    {
        return $this->taskRepository->update($task, $data);
    }

    // 完了 ⇔ 未完了 を切り替える（呼ぶ前に TaskPolicy の update を確認しておく）
    public function toggleDone(Task $task): Task
    {
        return $this->taskRepository->update($task, ['is_done' => ! $task->is_done]);
    }

    // タスクを削除する（呼ぶ前に Controller で TaskPolicy の delete を確認しておく）
    public function deleteTask(Task $task): void
    {
        $this->taskRepository->delete($task);
    }
}
