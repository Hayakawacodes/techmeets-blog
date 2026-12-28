@extends('layouts.blog')

@section('title', '投稿一覧')

@section('content')
    <h1>投稿一覧</h1>
    {{-- 決済の結果を確認できなかったときのメッセージ --}}
    @error('payment')
        <p class="error">{{ $message }}</p>
    @enderror
 @auth
    <a href="{{ route('posts.create') }}">＋ 新規投稿</a>
@endauth

    @forelse ($posts as $post)
        <article>
            <h2><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h2>
            <p>{{ $post->category }} ／ {{ $post->created_at->format('Y-m-d H:i') }}</p>
            {{-- 画像があれば小さく表示 --}}
            @if ($post->image_path)
                <img src="{{ $post->imageUrl() }}" alt="{{ $post->title }}" style="max-width: 200px;">
            @endif
        </article>
    @empty
        <p>投稿はまだありません。</p>
    @endforelse

    {{ $posts->links('pagination::default') }}
@endsection