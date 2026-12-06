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
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="{{ route('posts.index') }}">ブログ</a>
        </nav>
    </header>

    <main>
        @if (session('success'))
            <p class="flash">{{ session('success') }}</p>
        @endif

        @yield('content')
    </main>
</body>
</html>