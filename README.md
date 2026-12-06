# techmeets-blog

Docker で動かす Laravel の開発環境です。

## 構成

| サービス | 内容 | URL |
|---|---|---|
| app | PHP 8.2-FPM | - |
| web | Nginx | http://localhost |
| db | MySQL 8.0 | localhost:3306 |
| phpmyadmin | phpMyAdmin | http://localhost:8080 |

## セットアップ手順

### 1. リポジトリをクローンする
```
git clone https://github.com/Hayakawacodes/techmeets-blog.git
cd techmeets-blog
```

### 2. Docker 用の .env を作る
```
cp .env.example .env
```

### 3. コンテナを起動する
```
docker compose up -d --build
```

### 4. Laravel のパッケージをインストールする
```
docker compose exec app composer install
```

### 5. Laravel 用の .env を作る
```
cp src/.env.example src/.env
```
`src/.env` の DB 設定を次のように変更する。
```
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=secret
```
アプリケーションキーを作る。
```
docker compose exec app php artisan key:generate
```

### 6. マイグレーションを実行する
```
docker compose exec app php artisan migrate
```

### 7. 動作確認
- http://localhost で Laravel のウェルカムページが表示される
- http://localhost:8080 で phpMyAdmin にログインできる（ユーザー名 `root` / パスワード `secret`）

## ポート番号の変更
ポート番号はルートの `.env` で変更できる。

| 変数 | 既定値 | 用途 |
|---|---|---|
| APP_PORT | 80 | Laravel（Nginx） |
| DB_HOST_PORT | 3306 | MySQL |
| PMA_PORT | 8080 | phpMyAdmin |