@extends('layouts.blog')

@section('title', '応援ありがとうございました')
@section('content')
    <h1>応援ありがとうございました</h1>

    {{-- 支払いは済んだが、supports への保存に失敗したとき --}}
    @if ($saveFailed)
        <p class="error">お支払いは完了しています。もう一度支払わずに、記録の反映までお待ちください。</p>
    @endif

    {{-- 記事が削除されていたら、リンクは一覧だけにする --}}
    @if ($post)
        <p>『{{ $post->title }}』の書き手を応援しました。</p>
        <p><a href="{{ route('posts.show', $post) }}">応援した記事に戻る</a></p>
    @endif

    <p><a href="{{ route('posts.index') }}">← 一覧に戻る</a></p>
@endsection
