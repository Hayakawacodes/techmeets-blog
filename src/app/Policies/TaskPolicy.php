<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

// タスクに対して「誰が何をしてよいか」を決めるクラス
// App\Models\Task と名前が対応しているので、Laravel が自動で見つけてくれる（登録不要）
// タスクは本人専用なので、見る・編集・削除のどれも作った本人だけ
class TaskPolicy
{
    // 見てよいか（詳細表示など）
    public function view(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    // 編集・完了切り替えしてよいか
    public function update(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    // 削除してよいか
    public function delete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }
}
