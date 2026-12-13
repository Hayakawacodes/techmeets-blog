@extends('layouts.blog')

@section('title', 'タスクの編集')

@section('content')
    <h1>タスクの編集</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('tasks.update', $task) }}" method="POST">
        @csrf
        @method('PUT')

        <label>タイトル</label>
        <input type="text" name="title" value="{{ old('title', $task->title) }}">

        <button type="submit">更新する</button>
    </form>

    <p><a href="{{ route('tasks.index') }}">← 一覧に戻る</a></p>
@endsection
