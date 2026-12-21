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
| GET | /api/v1/posts | 投稿一覧（新しい順に5件ずつ） |
| GET | /api/v1/posts/{id} | 投稿1件 |
| POST | /api/v1/posts | 投稿の作成（テスト用ユーザー `test@example.com` の投稿、カテゴリーは「日記」で保存） |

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

---

# AWS へのデプロイ

> このREADMEには、IPアドレス・アクセスキー・パスワード・RDSのエンドポイント・AWSアカウントIDなどの値は書かない。
> 実際の値は EC2 上の `src/.env` にだけ書く（`.env` は `.gitignore` で除外済み）。
> 以下の `<Elastic IP>` や `<RDSのエンドポイント>` は、自分の値に読みかえる。

## 構成の概要

```
                         HTTP（80番）
  ブラウザ ─────────────────────────────┐
     │                                   ▼
     │        ┌──────────── EC2（Ubuntu / t3.micro / Elastic IP）────────────┐
     │        │                                                               │
     │        │   web（nginx :80） ──FastCGI（9000番）──▶ app（PHP-FPM / Laravel） │
     │        │                                         │          │          │
     │        └─────────────────────────────────────────┼──────────┼──────────┘
     │                                     MySQL（3306番）│          │ HTTPS（AWSのAPI）
     │                                                  ▼          ▼
     │                                   RDS for MySQL 8.4     S3（非公開バケット）
     │                                   （パブリックアクセスなし）      ▲
     │                                                             │
     └──────── 署名付きURL（temporaryUrl・30分で期限切れ）で画像だけ直接取得 ──┘
```

| 部品 | 役割 |
|---|---|
| EC2 | Docker Compose で `web`（nginx）と `app`（PHP-FPM）を動かす。本番では EC2 上の `docker-compose.yml` から `db`・`phpmyadmin` を削除している |
| web（nginx） | ブラウザからのリクエストを 80番で受け取り、PHP の処理を `app` の 9000番に渡す |
| app（PHP-FPM） | Laravel を実行する。DB は RDS、画像は S3 を使う |
| RDS for MySQL 8.4 | 投稿・ユーザーなどのデータを保存する。インターネットからは接続できない |
| S3 | 投稿の画像を `images/` に保存する。バケットは非公開。Laravel は「このバケットだけ操作できる IAM ユーザー」のアクセスキーで接続する |

画像を表示するときは、Laravel が `temporaryUrl()` で **30分だけ有効な署名付きURL** を作り、ブラウザはそのURLで S3 から画像を直接受け取る。バケットは非公開のままでも、URL を発行された人だけが期限内に見られる。

## デプロイ手順

### 1. EC2 を作る

- リージョン：東京（ap-northeast-1）
- AMI：Ubuntu Server LTS ／ インスタンスタイプ：t3.micro
- キーペア：新しく作り、`.pem` ファイルを手元に保存する（リポジトリには入れない）
- セキュリティグループ：`launch-wizard-1`（ルールは下の「セキュリティグループの設計」）
- 作成後、Elastic IP を割り当てて、この EC2 に関連付ける（停止・起動してもIPアドレスが変わらないようにするため）

### 2. RDS を作る

- エンジン：MySQL 8.4 ／ テンプレート：無料利用枠
- パブリックアクセス：**なし**
- 接続：「EC2 コンピューティングリソースに接続」で手順1の EC2 を選ぶ
  - これで EC2 用の `ec2-rds-1` と、RDS 用のセキュリティグループが自動で作られ、両方に必要なルールが入る
- 「追加設定」の「最初のデータベース名」に、Laravel で使う名前（例：`laravel`）を入れる
- マスターユーザー名・パスワードは自分で控えておく（README には書かない）

### 3. S3 バケットと IAM ユーザーを作る

- S3 バケット：東京リージョン、「パブリックアクセスをすべてブロック」を **オン** のまま作る
- IAM ユーザー：このバケットだけを操作できるポリシーを付ける（`<バケット名>` は自分の値）

  ```json
  {
    "Version": "2012-10-17",
    "Statement": [
      {
        "Effect": "Allow",
        "Action": "s3:ListBucket",
        "Resource": "arn:aws:s3:::<バケット名>"
      },
      {
        "Effect": "Allow",
        "Action": ["s3:GetObject", "s3:PutObject", "s3:DeleteObject"],
        "Resource": "arn:aws:s3:::<バケット名>/*"
      }
    ]
  }
  ```

- アクセスキーを発行し、EC2 の `src/.env` にだけ書く

### 4. EC2 に SSH で接続する（手元のPCで実行）

```bash
chmod 400 ~/.ssh/<キーペア名>.pem
ssh -i ~/.ssh/<キーペア名>.pem ubuntu@<Elastic IP>
```

### 5. Docker をインストールする（以下は EC2 上で実行）

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

# sudo なしで docker を使えるようにする（設定後、一度ログアウトしてSSHで入り直す）
sudo usermod -aG docker ubuntu
```

入り直したら、インストールできたか確認する。

```bash
docker --version
docker compose version
```

### 6. リポジトリをクローンする

```bash
git clone https://github.com/Hayakawacodes/techmeets-blog.git
cd techmeets-blog
```

### 7. .env を作る

Docker 用（ルート）の `.env`：

```bash
cp .env.example .env
```

`APP_PORT=80` になっていることを確認する。

Laravel 用の `src/.env`：

```bash
cp src/.env.example src/.env
nano src/.env
```

本番用に次の項目を設定する（`< >` の部分は自分の値。実際の値は README やコミットに書かない）。

```
APP_ENV=production
APP_DEBUG=false
APP_URL=http://<Elastic IP>

DB_CONNECTION=mysql
DB_HOST=<RDSのエンドポイント>
DB_PORT=3306
DB_DATABASE=<最初のデータベース名>
DB_USERNAME=<RDSのマスターユーザー名>
DB_PASSWORD=<RDSのマスターパスワード>

FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=<IAMユーザーのアクセスキー>
AWS_SECRET_ACCESS_KEY=<IAMユーザーのシークレットアクセスキー>
AWS_DEFAULT_REGION=ap-northeast-1
AWS_BUCKET=<バケット名>
```

`APP_DEBUG=false` にするのは、エラー画面に `.env` の値やソースコードが表示されないようにするため。

### 8. docker-compose.yml から db と phpmyadmin を削除して、コンテナを起動する

本番の DB は RDS を使うので、EC2 上の `docker-compose.yml` を nano で直接編集して、使わないサービスを削除する。

```bash
nano docker-compose.yml
```

削除するもの：

- `db:` のサービス（`db:` の行から、その下の字下げされた行すべて）
- `phpmyadmin:` のサービス（`phpmyadmin:` の行から、その下の字下げされた行すべて）
- `app` などに `depends_on:` の `- db` が残っていれば、その `depends_on:` ごと削除する（`db` がないのに `db` を待とうとして、起動でエラーになるため）

削除後は、`services:` の下が `app` と `web` の2つだけになる。保存したら（`Ctrl + O` → `Enter` → `Ctrl + X`）、コンテナを起動する。

```bash
docker compose up -d --build
docker compose ps
```

`docker compose ps` に `app` と `web` の2つだけが表示されればよい。

> この変更は EC2 上だけで行い、コミット・プッシュはしない（手元の開発環境では `db`・`phpmyadmin` を使うため）。

### 9. Laravel の準備とマイグレーション

```bash
docker compose exec app composer install --no-dev --optimize-autoloader
docker compose exec app php artisan key:generate

# PHP-FPM（www-data ユーザー）がログやキャッシュを書き込めるようにする
docker compose exec app chown -R www-data:www-data storage bootstrap/cache

# RDS にテーブルを作る（本番環境では --force が必要）
docker compose exec app php artisan migrate --force
```

### 10. CSS・JS をビルドする

一時的な Node.js コンテナで `src` フォルダをビルドする（終わったらコンテナは自動で消える）。

```bash
docker run --rm -v "$PWD/src":/app -w /app node:22 sh -c "npm ci && npm run build"
```

### 11. 設定のキャッシュを消す

```bash
docker compose exec app php artisan config:clear
```

### 12. 動作確認

1. ブラウザで `http://<Elastic IP>/posts` を開く
2. ユーザー登録・ログインをする
3. 画像付きで投稿し、一覧と詳細に画像が表示されることを確認する
4. AWS コンソールで S3 のバケットを開き、`images/` に画像が保存されていることを確認する

うまく動かないときは、次のログを見る。

```bash
docker compose logs web app
tail -n 50 src/storage/logs/laravel.log
```

### 変更を反映するとき（2回目以降）

```bash
cd ~/techmeets-blog
git pull
```

**`git pull` が失敗したとき**

EC2 では `docker-compose.yml` を直接書き換えている（手順8）。そのため、GitHub 側でも `docker-compose.yml` が変わっていると、次のようなエラーが出て `git pull` が止まる。

```
error: Your local changes to the following files would be overwritten by merge:
        docker-compose.yml
```

このときは、EC2 での変更をいったん退避してから pull し、そのあと元に戻す。

```bash
git stash        # EC2 での変更（db・phpmyadmin の削除）を一時的に退避する
git pull         # GitHub の最新の内容を取り込む
git stash pop    # 退避しておいた変更を戻す
git status       # docker-compose.yml が modified（EC2用に変更済み）になっていることを確認する
```

`git stash pop` で `CONFLICT` と表示されたときは、GitHub 側と EC2 側で同じ場所が変わっている。`nano docker-compose.yml` で開いて `<<<<<<<`・`=======`・`>>>>>>>` の行を探し、「GitHub の新しい内容を残しつつ、`db`・`phpmyadmin` は削除した状態」に直して保存する。そのあと次を実行する。

```bash
git restore --staged docker-compose.yml   # コミット予定から外す（EC2 ではコミットしない）
git stash drop                            # 戻しきれなかった退避データを削除する
```

pull できたら、続けて反映する。

```bash
docker compose up -d --build
docker compose exec app composer install --no-dev --optimize-autoloader
docker compose exec app php artisan migrate --force
docker run --rm -v "$PWD/src":/app -w /app node:22 sh -c "npm ci && npm run build"
docker compose exec app php artisan config:clear
```

## セキュリティグループの設計

考え方：**必要な通信だけを、必要な相手にだけ許可する。** セキュリティグループは、許可していない通信をすべて拒否する。また、許可した通信の「返事」は自動で通る（ステートフル）。そのため、ブラウザへの返事用にアウトバウンドの 80番を開ける必要はない。

### 許可しているルール

| セキュリティグループ（付いている場所） | 向き | ルール / ポート | 許可する範囲 | 理由 |
|---|---|---|---|---|
| launch-wizard-1（EC2） | インバウンド | SSH / TCP 22 | 自分のIP/32 | サーバーの操作（デプロイ・ログ確認）は自分だけが行う。`/32` は「この1つのIPアドレスだけ」という意味で、他の人は SSH の入り口にたどり着けない |
| launch-wizard-1（EC2） | インバウンド | HTTP / TCP 80 | 0.0.0.0/0 | ブログは誰でも見られる公開サイトなので、すべての人のブラウザからの接続を受け付ける。80番で待っているのは nginx だけ |
| launch-wizard-1（EC2） | アウトバウンド | すべてのトラフィック | 0.0.0.0/0（作成時の既定のまま） | EC2 から外へ接続するため。具体的には、S3 への画像の保存・削除、GitHub からの `git pull`、`apt`・Docker Hub・Composer・npm からのダウンロードで使う。アウトバウンドは「EC2 から接続を始める通信」だけに効くルールなので、これを許可しても外から EC2 に入れるようにはならない |
| ec2-rds-1（EC2） | アウトバウンド | MySQL / TCP 3306 | RDS 側のセキュリティグループ | Laravel（EC2）から RDS へデータを読み書きするため。送信先を「RDS 側のセキュリティグループ」にして、MySQL の通信を RDS 以外へ送らないようにしている |
| RDS 側（RDS） | インバウンド | MySQL / TCP 3306 | ec2-rds-1 | RDS に接続できるのを、ec2-rds-1 が付いたサーバー（＝この EC2）だけにする。IPアドレスではなくセキュリティグループで指定しているので、EC2 のIPアドレスが変わっても設定を直さずに済む |

> EC2 には2つのセキュリティグループが付いていて、許可されるのは「どちらかで許可された通信」すべて。`launch-wizard-1` のアウトバウンドがすべて許可なので、EC2 から RDS への通信はそれだけでも出ていける。RDS を守っている本当の門は、RDS 側のインバウンド（ec2-rds-1 が付いたサーバーからの 3306 だけ）である。
>
> 今後、アウトバウンドを絞るなら、HTTPS（443）と HTTP（80）だけを許可する形が考えられる。S3・GitHub・Docker Hub などへの接続はほとんどが HTTPS のため。

### まとめ (なぜそのポートをその範囲で開けたのか)
SSHは、サーバーに入って設定やアプリを動かすための部分なので、だれでも入れると好き放題去れてしまう。
そのため、自分のPCからしか入れなくすることでそれを防いだ。
HTTPは誰でも見れるようにしたい部分なので、全員が入れるようにした。
MySQLは、大事なデータが入っている部分であるため、EC2のセキュリティグループからしか入れなくした。

### あえて開けていないもの

| 開けていないもの | 理由 |
|---|---|
| 3306（MySQL）をインターネット（0.0.0.0/0）に開ける | DB には個人情報やパスワードのハッシュが入っている。インターネットに開けると、世界中からパスワードを総当たりで試される。RDS は「パブリックアクセスなし」にもしているので、二重に守られている |
| 9000（PHP-FPM） | 9000番は、nginx が同じ EC2 の中で PHP に処理を渡すための通り道。外から直接つながると、nginx を通らずに PHP を動かされるおそれがある。`docker-compose.yml` でも `app` の `ports` は公開しておらず、セキュリティグループでも許可していない |
| 22（SSH）を 0.0.0.0/0 に開ける | SSH はサーバーを操作できる入り口。全世界に開けると、ログインを試す攻撃を常に受ける。自分のIPだけに絞っている |
| 443（HTTPS） | 今は HTTP のみ。HTTPS には SSL証明書（とドメイン）が必要なので、Week 13 で対応予定。それまでは、通信が暗号化されていないことに注意する（ログインのパスワードも暗号化されずに送られる） |
| 8080（phpMyAdmin） | 本番では phpMyAdmin を起動していない。DB を画面から操作できる入り口は、攻撃の的になりやすい |

S3 はセキュリティグループではなく、次の3つで守っている。

- バケットの「パブリックアクセスをすべてブロック」で、URLを知っていても誰も見られないようにする
- IAM ユーザーには、このバケットに対する ListBucket / GetObject / PutObject / DeleteObject だけを許可する（アクセスキーが漏れても、他のバケットや AWS の他のサービスは操作されない）
- 画像の表示には、30分で期限が切れる署名付きURL（`temporaryUrl()`）を使う

## 運用の注意

- **Wi-Fi（場所）が変わったら、SSH の許可IPを更新する**
  - 自宅・学校・カフェなどでグローバルIPアドレスが変わると、SSH でつながらなくなる
  - EC2 → セキュリティグループ → `launch-wizard-1` → インバウンドルールを編集 → SSH のソースで「マイIP」を選び直す
  - 古いIPアドレスのルールは、追加したままにせず削除する
- **使わない日は EC2 と RDS を停止する**
  - 無料利用枠には時間の上限があり、超えると料金がかかる
  - RDS は停止しても **7日たつと自動で起動する**ので、長く使わないときは確認する
  - Elastic IP は、EC2 を停止していても料金がかかることがある。不要になったら EC2 から外して解放する
- **EC2 を起動し直したら、コンテナも起動し直す**
  - `docker-compose.yml` に再起動の設定（`restart`）がないので、EC2 を起動し直したらもう一度 `docker compose up -d` を実行する
- **秘密の値を公開しない**
  - `.env`・`.pem`・アクセスキーは GitHub にプッシュしない。コミットする前に `git status` で確認する
  - もしアクセスキーを公開してしまったら、すぐに IAM で無効化・削除して、新しいキーを発行する
- **HTTPS になるまで（Week 13 まで）は、普段使っているパスワードでユーザー登録しない**