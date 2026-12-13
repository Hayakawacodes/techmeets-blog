@extends('layouts.blog')

@section('title', 'タスク一覧')

@section('content')
    <h1>タスク一覧</h1>
    <a href="{{ route('tasks.create') }}">＋ 新しいタスク</a>

    @if ($tasks->isEmpty())
        <p>タスクはまだありません。</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>状態</th>
                    <th>タイトル</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tasks as $task)
                    <tr>
                        <td>{{ $task->is_done ? '完了' : '未完了' }}</td>
                        <td>
                            @if ($task->is_done)
                                <s>{{ $task->title }}</s>
                            @else
                                {{ $task->title }}
                            @endif
                        </td>
                        <td>
                            {{-- 完了 ⇔ 未完了 の切り替え --}}
                            <form action="{{ route('tasks.toggle', $task) }}" method="POST" style="display:inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit">{{ $task->is_done ? '未完了に戻す' : '完了にする' }}</button>
                            </form>

                            <a href="{{ route('tasks.edit', $task) }}">編集</a>

                            <form action="{{ route('tasks.destroy', $task) }}" method="POST" style="display:inline"
                                  onsubmit="return confirm('本当に削除しますか？');">
                                @csrf
                                @method('DELETE')
                                <button type="submit">削除</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
