@extends('layouts.blog')

@section('title', '新規投稿')

@section('content')
    <h1>新規投稿</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('posts.store') }}" method="POST">
        @csrf

        <label>タイトル</label>
        <input type="text" name="title" value="{{ old('title') }}">

        <label>カテゴリー</label>
        <select name="category">
            <option value="">選択してください</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>

        <label>内容</label>
        <textarea name="content" rows="8">{{ old('content') }}</textarea>

        <button type="submit">投稿する</button>
    </form>

    <p><a href="{{ route('posts.index') }}">← 一覧に戻る</a></p>
@endsection