@extends('layouts.blog')

@section('title', $post->title)
@section('content')
    <h1>{{ $post->title }}</h1>
    <p>投稿者：{{ $post->user?->name ?? '不明' }}</p>
    <p>{{ $post->category }} ／ {{ $post->created_at->format('Y-m-d H:i') }}</p>

    {{-- 画像があれば表示（30分だけ有効なURL） --}}
    @if ($post->image_path)
        <p><img src="{{ $post->imageUrl() }}" alt="{{ $post->title }}" style="max-width: 100%;"></p>
    @endif

    <div>{!! nl2br(e($post->content)) !!}</div>

    {{-- いいねの数（誰でも見られる）と、ボタン（ログインしている人だけ） --}}
    <p>いいね {{ $post->likedUsers()->count() }}</p>
    @auth
    <form action="{{ route('likes.toggle', $post) }}" method="POST">
        @csrf
        <button type="submit">いいねする／取り消す</button>
    </form>
    @endauth

    {{-- 応援ボタン（ログインしている人だけ）。押すと Stripe の決済ページへ移動する --}}
    @auth
    <form action="{{ route('supports.create', $post) }}" method="POST">
        @csrf
        <button type="submit">この記事の書き手を応援する（500円）</button>
    </form>
    {{-- 決済でエラーが起きたときのメッセージ --}}
    @error('payment')
        <p class="error">{{ $message }}</p>
    @enderror
    @endauth

    @can('update', $post)
    <p>
        <a href="{{ route('posts.edit', $post) }}">編集する</a>
    </p>
    @endcan

    @can('delete', $post)
    <form action="{{ route('posts.destroy', $post) }}" method="POST"
          onsubmit="return confirm('本当に削除しますか？');">
        @csrf
        @method('DELETE')
        <button type="submit">削除する</button>
    </form>
    @endcan
    <p><a href="{{ route('posts.index') }}">← 一覧に戻る</a></p>
{{-- ===== コメント欄 ===== --}}
<h2>コメント（{{ $post->comments->count() }}件）</h2>

{{-- コメント一覧（ログインしていなくても見られる） --}}
@forelse ($post->comments as $comment)
    <div>
        <p>
            <strong>{{ $comment->user?->name ?? '不明' }}</strong>
            <small>{{ $comment->created_at->format('Y/m/d H:i') }}</small>
        </p>
        <p>{{ $comment->body }}</p>

        {{-- 自分のコメントにだけ削除ボタンを表示 --}}
        @if (auth()->id() === $comment->user_id)
            <form action="{{ route('comments.destroy', $comment) }}" method="POST"
                  onsubmit="return confirm('このコメントを削除しますか？')">
                @csrf
                @method('DELETE')
                <button type="submit">削除</button>
            </form>
        @endif
    </div>
@empty
    <p>まだコメントはありません。</p>
@endforelse

{{-- コメント入力欄（ログインしている人だけ） --}}
@auth
    <form action="{{ route('comments.store', $post) }}" method="POST">
        @csrf
        <textarea name="body" rows="3">{{ old('body') }}</textarea>
        @error('body')
            <p style="color: red">{{ $message }}</p>
        @enderror
        <button type="submit">コメントする</button>
    </form>
@else
    <p><a href="{{ route('login') }}">ログイン</a>するとコメントを書き込めます。</p>
@endauth
@endsection
