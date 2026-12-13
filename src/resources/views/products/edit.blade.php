@extends('layouts.blog')

@section('title', '商品の編集')

@section('content')
    <h1>商品の編集</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('products.update', $product) }}" method="POST">
        @csrf
        @method('PUT')

        <label>商品名</label>
        <input type="text" name="name" value="{{ old('name', $product->name) }}">

        <label>カテゴリー</label>
        <select name="category">
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $product->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>

        <label>価格（円）</label>
        <input type="number" name="price" min="0" value="{{ old('price', $product->price) }}">

        <label>在庫数</label>
        <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}">

        <label>説明（任意）</label>
        <textarea name="description" rows="5">{{ old('description', $product->description) }}</textarea>

        <button type="submit">更新する</button>
    </form>

    <p><a href="{{ route('products.show', $product) }}">← 詳細に戻る</a></p>
@endsection