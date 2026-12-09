@extends('layouts.blog')

@section('title', 'イベント一覧')

@section('content')
    <h1>イベント一覧</h1>

    @forelse ($events as $event)
        <article>
            <h2><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h2>
            <p>場所：{{ $event->location }}</p>
        </article>
    @empty
        <p>イベントはまだありません。</p>
    @endforelse

    {{ $events->links('pagination::default') }}
@endsection