@extends('layouts.blog')

@section('title', $event->title)

@section('content')
    <h1>{{ $event->title }}</h1>
    <p>場所：{{ $event->location }}</p>
    <div>{!! nl2br(e($event->description ?? '')) !!}</div>

    <h2>このイベントを予約する</h2>

    @guest
        {{-- 予約はログイン必須なので、ログインしていない人にはフォームの代わりに案内を出す --}}
        <p>予約するには<a href="{{ route('login') }}">ログイン</a>してください。</p>
    @else
    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('reservations.store', $event) }}" method="POST">
        @csrf

        <label>お名前</label>
        <input type="text" name="name" value="{{ old('name') }}">

        <label>メールアドレス</label>
        <input type="email" name="email" value="{{ old('email') }}">

        <label>人数（1〜10人）</label>
        <input type="number" name="people" min="1" max="10" value="{{ old('people', 1) }}">

        <label>予約日時</label>
        <input type="datetime-local" name="reserved_at" value="{{ old('reserved_at') }}">

        <button type="submit">予約する</button>
    </form>
    @endguest

    <p><a href="{{ route('events.index') }}">← イベント一覧に戻る</a></p>
@endsection