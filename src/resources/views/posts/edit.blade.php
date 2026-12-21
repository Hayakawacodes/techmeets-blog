@extends('layouts.blog')

@section('title', '投稿の編集')

@section('content')
    <h1>投稿の編集</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    {{-- enctype="multipart/form-data" がないとファイルが送られない --}}
    <form action="{{ route('posts.update', $post) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <label>タイトル</label>
        <input type="text" name="title" value="{{ old('title', $post->title) }}">

        <label>カテゴリー</label>
        <select name="category">
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $post->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>

        <label>内容</label>
        <textarea name="content" rows="8">{{ old('content', $post->content) }}</textarea>

        {{-- いま付いている画像があれば表示 --}}
        @if ($post->image_path)
            <p>現在の画像：</p>
            <img src="{{ $post->imageUrl() }}" alt="{{ $post->title }}" style="max-width: 200px;">
        @endif

        <label>画像（任意・2MBまで。選ぶと今の画像と差し替わります）</label>
        <input type="file" name="image" accept="image/*">

        <button type="submit">更新する</button>
    </form>

    <p><a href="{{ route('posts.show', $post) }}">← 詳細に戻る</a></p>
@endsection