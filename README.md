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

---

# Week 7：ブログシステム

## 機能一覧

### ブログ（/posts）
- 投稿の一覧表示（5件ずつのページネーション）
- 投稿の詳細表示
- 投稿の作成・編集・削除
- 入力チェック（タイトル必須・255文字以内、内容必須、カテゴリーは「技術・日記・お知らせ」から選択）

### 商品管理（/products）
- 商品の一覧表示（10件ずつのページネーション）
- 商品の詳細表示
- 商品の登録・編集・削除
- 在庫が0のときは「在庫切れ」と表示
- 入力チェック（価格・在庫数は0以上の整数）

### イベント予約（/events、/reservations）
- イベントの一覧・詳細表示
- イベント詳細ページから予約を作成（名前、メール、人数、日時）
- 予約の一覧表示とキャンセル
- 入力チェック（メールの形式、人数は1〜10人、日時は現在より後）
- テスト用のイベントはシーダーで登録する
  ```
  docker compose exec app php artisan db:seed --class=EventSeeder
  ```

## テーブル定義

### posts（投稿）
| カラム | 型 | 説明 |
|---|---|---|
| id | bigint | ID |
| title | varchar(255) | タイトル |
| content | text | 内容 |
| category | varchar(255) | カテゴリー |
| created_at / updated_at | timestamp | 作成日時 / 更新日時 |

### products（商品）
| カラム | 型 | 説明 |
|---|---|---|
| id | bigint | ID |
| name | varchar(255) | 商品名 |
| price | int unsigned | 価格 |
| description | text（NULL可） | 説明 |
| stock | int unsigned | 在庫数（初期値0） |
| category | varchar(255) | カテゴリー |
| created_at / updated_at | timestamp | 作成日時 / 更新日時 |

### events（イベント）
| カラム | 型 | 説明 |
|---|---|---|
| id | bigint | ID |
| title | varchar(255) | イベント名 |
| location | varchar(255) | 場所 |
| description | text（NULL可） | 説明 |
| created_at / updated_at | timestamp | 作成日時 / 更新日時 |

### reservations（予約）
| カラム | 型 | 説明 |
|---|---|---|
| id | bigint | ID |
| event_id | bigint | イベントID（events.id への外部キー） |
| name | varchar(255) | 名前 |
| email | varchar(255) | メールアドレス |
| people | int unsigned | 人数 |
| reserved_at | datetime | 予約日時 |
| created_at / updated_at | timestamp | 作成日時 / 更新日時 |

## スクリーンショット

### 投稿一覧
![投稿一覧](docs/images/posts.png)

### 商品一覧
![商品一覧](docs/images/products.png)

### イベント詳細と予約フォーム
![イベント詳細](docs/images/event-detail.png)

### 予約一覧
![予約一覧](docs/images/reservations.png)

## Week 8 で追加した機能

### 機能一覧
- ユーザー登録・ログイン・ログアウト（Laravel Breeze）
- ブログ投稿
  - 一覧・詳細はログインしていなくても閲覧可能
  - 投稿の作成はログインユーザーのみ
  - 編集・削除は投稿者本人のみ（他人の投稿は403）
  - 投稿者名を表示
- コメント機能
  - 投稿詳細ページにコメント一覧を表示（誰でも閲覧可能）
  - コメントの書き込みはログインユーザーのみ
  - 自分のコメントのみ削除可能

### 追加したテーブル
| テーブル | カラム | 説明 |
|---|---|---|
| posts | user_id | 投稿者のID（users.id への外部キー） |
| comments | id | コメントID |
| comments | post_id | コメント先の投稿ID（posts.id への外部キー） |
| comments | user_id | コメントしたユーザーのID（users.id への外部キー） |
| comments | body | コメント本文 |
| comments | created_at / updated_at | 作成日時・更新日時 |

## セットアップ手順

### 必要なもの
- Docker Desktop
- Node.js（npm）
- Git

### 手順

1. リポジトリをクローンする

   ```bash
   git clone https://github.com/Hayakawacodes/techmeets-blog.git
   cd techmeets-blog
   ```

2. 環境設定ファイルを作成する

   ```bash
   cp src/.env.example src/.env
   ```

3. コンテナを起動する

   ```bash
   docker compose up -d
   ```

4. PHP のパッケージをインストールし、アプリケーションキーを作成する

   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   ```

5. テーブルを作成する

   ```bash
   docker compose exec app php artisan migrate
   ```

6. フロントエンドのパッケージをインストールしてビルドする（ホストPCの `src` フォルダで実行）

   ```bash
   cd src
   npm install
   npm run dev
   ```

7. ブラウザで http://localhost/posts を開く

## Week 10 で追加した機能

投稿の API と、それを呼び出す Vue.js のフロントエンド（`my-frontend/`）を追加した。

| メソッド | URL | 内容 |
|---|---|---|
| GET | /api/posts | 投稿一覧（新しい順に5件ずつ） |
| GET | /api/posts/{id} | 投稿1件 |
| POST | /api/posts | 投稿の作成（テスト用ユーザー `test@example.com` の投稿、カテゴリーは「日記」で保存） |

### フロントエンドの動かし方

1. テスト用ユーザーを作る

   ```bash
   docker compose exec app php artisan db:seed
   ```

2. フロントエンドを起動する（ホストPCで実行）

   ```bash
   cd my-frontend
   npm install
   npm run dev
   ```

3. ブラウザで http://localhost:5173 を開く

### コンポーネントをこの単位で分けた理由

一覧表示とフォームと投稿一件分の表示を分けたのは、役割と変更する理由が異なるからだ。それぞれ、一覧はAPIからの取得やエラーの状態を表示し、フォームは入力されたデータの処理を担当し、投稿はpropsで受け取った投稿を表示するという役割がある。また、これらを分けることにより、見た目や項目を増やしたいとき、その部分だけを直せば変更することができ、投稿の表示は他の画面でも利用できるためである。