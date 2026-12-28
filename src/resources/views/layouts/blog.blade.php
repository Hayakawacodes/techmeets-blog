<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | techmeets-blog</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        nav a { margin-right: 16px; }
        .flash { background: #e6f7e6; padding: 10px; }
        .error { color: #c00; }
        article { border-bottom: 1px solid #ddd; padding: 10px 0; }
        .pagination { display: flex; gap: 8px; list-style: none; padding: 0; }
        input, textarea, select { width: 100%; padding: 6px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border-bottom: 1px solid #ddd; padding: 8px; text-align: left; }
   </style>
</head>
<body>
    <header>
        <nav>
             <a href="{{ route('posts.index') }}">ブログ</a>
            <a href="{{ route('products.index') }}">商品管理</a>
            <a href="{{ route('events.index') }}">イベント</a>
            <a href="{{ route('reservations.index') }}">予約一覧</a>
            @auth
                <a href="{{ route('tasks.index') }}">タスク</a>
            @endauth
        </nav>
    </header>

    <main>
        @if (session('success'))
            <p class="flash">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="error">{{ session('error') }}</p>
        @endif
<nav>
    @auth
        <span>{{ auth()->user()->name }} さん</span>
        <a href="{{ route('dashboard') }}">ダッシュボード</a>

        <form action="{{ route('logout') }}" method="POST" style="display:inline">
            @csrf
            <button type="submit">ログアウト</button>
        </form>
    @else
        <a href="{{ route('login') }}">ログイン</a>
        <a href="{{ route('register') }}">ユーザー登録</a>
    @endauth
</nav>
        @yield('content')
    </main>
</body>
</html>