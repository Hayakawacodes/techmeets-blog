@extends('layouts.blog')

@section('title', $post->title)

@section('content')
    <h1>{{ $post->title }}</h1>
    <p>{{ $post->category }} ／ {{ $post->created_at->format('Y-m-d H:i') }}</p>

    <div>{!! nl2br(e($post->content)) !!}</div>

    <p>
        <a href="{{ route('posts.edit', $post) }}">編集する</a>
    </p>

    <form action="{{ route('posts.destroy', $post) }}" method="POST"
          onsubmit="return confirm('本当に削除しますか？');">
        @csrf
        @method('DELETE')
        <button type="submit">削除する</button>
    </form>

    <p><a href="{{ route('posts.index') }}">← 一覧に戻る</a></p>
@endsection