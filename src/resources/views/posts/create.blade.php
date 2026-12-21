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

    {{-- enctype="multipart/form-data" がないとファイルが送られない --}}
    <form action="{{ route('posts.store') }}" method="POST" enctype="multipart/form-data">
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

        <label>画像（任意・2MBまで）</label>
        <input type="file" name="image" accept="image/*">

        <button type="submit">投稿する</button>
    </form>

    <p><a href="{{ route('posts.index') }}">← 一覧に戻る</a></p>
@endsection