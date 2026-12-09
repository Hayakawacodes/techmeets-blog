@extends('layouts.blog')

@section('title', '予約一覧')

@section('content')
    <h1>予約一覧</h1>

    <table>
        <thead>
            <tr>
                <th>イベント</th>
                <th>予約日時</th>
                <th>お名前</th>
                <th>メール</th>
                <th>人数</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reservations as $reservation)
                <tr>
                    <td><a href="{{ route('events.show', $reservation->event) }}">{{ $reservation->event->title }}</a></td>
                    <td>{{ $reservation->reserved_at->format('Y-m-d H:i') }}</td>
                    <td>{{ $reservation->name }}</td>
                    <td>{{ $reservation->email }}</td>
                    <td>{{ $reservation->people }}人</td>
                    <td>
                        <form action="{{ route('reservations.destroy', $reservation) }}" method="POST"
                              onsubmit="return confirm('この予約をキャンセルしますか？');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">キャンセル</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">予約はまだありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $reservations->links('pagination::default') }}
@endsection