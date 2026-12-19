<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Repositories\TaskRepository;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

// タスク管理（ルートはすべてログイン必須）
class TaskController extends Controller
{
    // Repository（DB操作）と Service（作成・更新・削除）を Laravel が自動で渡してくれる
    public function __construct(
        private TaskRepository $taskRepository,
        private TaskService $taskService
    ) {
    }

    // 入力チェックのルール（作成・編集で共通）
    private function rules(): array
    {
        return [
            'title' => 'required|max:255',
        ];
    }

    // 一覧（ログイン中の人のタスクだけ）
    public function index()
    {
        $tasks = $this->taskRepository->getByUser(auth()->id());
        return view('tasks.index', compact('tasks'));
    }

    // 作成画面
    public function create()
    {
        return view('tasks.create');
    }

    // 保存
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $this->taskService->createTask($validated, auth()->id());
        return redirect()->route('tasks.index')->with('success', 'タスクを作成しました');
    }

    // 編集画面
    public function edit(Task $task)
    {
        // ★TaskPolicy の update で判定（作った本人でなければ403エラー）
        Gate::authorize('update', $task);

        return view('tasks.edit', compact('task'));
    }

    // 更新
    public function update(Request $request, Task $task)
    {
        // ★TaskPolicy の update で判定（作った本人でなければ403エラー）
        Gate::authorize('update', $task);

        $validated = $request->validate($this->rules());
        $this->taskService->updateTask($task, $validated);
        return redirect()->route('tasks.index')->with('success', 'タスクを更新しました');
    }

    // 完了 ⇔ 未完了 の切り替え
    public function toggle(Task $task)
    {
        // ★切り替えもタスクの変更なので TaskPolicy の update で判定
        Gate::authorize('update', $task);

        $task = $this->taskService->toggleDone($task);
        $message = $task->is_done ? 'タスクを完了にしました' : 'タスクを未完了に戻しました';
        return redirect()->route('tasks.index')->with('success', $message);
    }

    // 削除
    public function destroy(Task $task)
    {
        // ★TaskPolicy の delete で判定（作った本人でなければ403エラー）
        Gate::authorize('delete', $task);

        $this->taskService->deleteTask($task);
        return redirect()->route('tasks.index')->with('success', 'タスクを削除しました');
    }
}
