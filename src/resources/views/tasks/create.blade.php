@extends('layouts.blog')

@section('title', 'タスクの作成')

@section('content')
    <h1>タスクの作成</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('tasks.store') }}" method="POST">
        @csrf

        <label>タイトル</label>
        <input type="text" name="title" value="{{ old('title') }}">

        <button type="submit">作成する</button>
    </form>

    <p><a href="{{ route('tasks.index') }}">← 一覧に戻る</a></p>
@endsection
