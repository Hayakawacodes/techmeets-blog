@extends('layouts.blog')

@section('title', $product->name)

@section('content')
    <h1>{{ $product->name }}</h1>

    <table>
        <tr><th>カテゴリー</th><td>{{ $product->category }}</td></tr>
        <tr><th>価格</th><td>{{ number_format($product->price) }}円</td></tr>
        <tr>
            <th>在庫数</th>
            <td>
                @if ($product->stock > 0)
                    {{ $product->stock }}個
                @else
                    在庫切れ
                @endif
            </td>
        </tr>
        <tr><th>説明</th><td>{!! nl2br(e($product->description ?? '（説明なし）')) !!}</td></tr>
    </table>

    <p>
        <a href="{{ route('products.edit', $product) }}">編集する</a>
    </p>

    <form action="{{ route('products.destroy', $product) }}" method="POST"
          onsubmit="return confirm('本当に削除しますか？');">
        @csrf
        @method('DELETE')
        <button type="submit">削除する</button>
    </form>

    <p><a href="{{ route('products.index') }}">← 一覧に戻る</a></p>
@endsection