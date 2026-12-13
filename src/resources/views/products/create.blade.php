@extends('layouts.blog')

@section('title', '商品の登録')

@section('content')
    <h1>商品の登録</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('products.store') }}" method="POST">
        @csrf

        <label>商品名</label>
        <input type="text" name="name" value="{{ old('name') }}">

        <label>カテゴリー</label>
        <select name="category">
            <option value="">選択してください</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>

        <label>価格（円）</label>
        <input type="number" name="price" min="0" value="{{ old('price') }}">

        <label>在庫数</label>
        <input type="number" name="stock" min="0" value="{{ old('stock', 0) }}">

        <label>説明（任意）</label>
        <textarea name="description" rows="5">{{ old('description') }}</textarea>

        <button type="submit">登録する</button>
    </form>

    <p><a href="{{ route('products.index') }}">← 一覧に戻る</a></p>
@endsection