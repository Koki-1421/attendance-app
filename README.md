# 勤怠管理アプリ

一般ユーザーの勤怠打刻・修正申請と、管理者による勤怠管理・承認を行うWebアプリケーションです。応用機能としてメール認証、CSV出力、マイ勤怠レポート、勤怠管理APIを実装しています。

## 環境構築

### 前提条件

- Git、Docker、Docker Compose
- Windowsの場合はWSL2およびDocker Desktop

以下のコマンドはLinuxまたはWSLのターミナルで実行してください。

### 1. リポジトリのクローン

```bash
git clone https://github.com/Koki-1421/attendance-app.git attendance-app
cd attendance-app
```

### 2. 環境変数の設定

```bash
cp .env.example .env
```

`.env` のDB・メール設定が以下と一致していることを確認してください。

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

### 3. Composerパッケージのインストール

Sailの起動に必要な `vendor/` を作成します。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$PWD:/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    -e COMPOSER_HOME=/tmp/composer_home \
    laravelsail/php82-composer:latest \
    composer install --no-scripts --no-interaction
```

### 4. Dockerのビルド・起動

```bash
./vendor/bin/sail up -d --build
./vendor/bin/sail ps
```

### 5. Laravelの初期設定

```bash
./vendor/bin/sail composer install
./vendor/bin/sail composer check-platform-reqs
./vendor/bin/sail artisan key:generate
```

### 6. マイグレーション・シーディング

MySQLの起動完了（healthy）を確認してから実行してください。

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. フロントエンドのビルド

```bash
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

開発中は必要に応じて別ターミナルで `./vendor/bin/sail npm run dev` を実行してください。

### コンテナの停止

```bash
./vendor/bin/sail down
```

通常の停止ではDBデータは保持されます。

## ログイン情報

| 権限 | ユーザー名 | メールアドレス | パスワード |
| --- | --- | --- | --- |
| 一般 | 一般ユーザーA | user1@example.com | password |
| 一般 | 一般ユーザーB | user2@example.com | password |
| 管理者 | 管理者 | user3@example.com | password |

Seederによって作成されるローカル評価用のアカウントです。すべてメール認証済みです。

- 一般ユーザー：[http://localhost/login](http://localhost/login)
- 管理者：[http://localhost/admin/login](http://localhost/admin/login)

## 使用技術（実行環境）

| 技術 | バージョン |
| --- | --- |
| PHP | 8.2.36 |
| Laravel | 10.50.4 |
| MySQL | 8.4.10 |
| Laravel Sail | 1.70.0 |
| Laravel Fortify | 1.36.2 |
| Laravel Sanctum | 3.3.3 |
| PHPUnit | 10.5.67 |
| Node.js | 24.24.0 |
| npm | 12.2.3 |
| Vite | 5.4.21 |

その他：Docker / Docker Compose、Blade、HTML / CSS / JavaScript、Eloquent ORM、phpMyAdmin、Mailpit、Git / GitHub。

バージョンは開発環境での確認値です。Dockerイメージ内のパッチバージョンは構築時期によって異なる場合があります。

## ER図

![勤怠管理アプリ ER図](docs/er-diagram.png)

- 勤怠管理の5テーブル、API認証用1テーブル、Laravel管理用3テーブルを記載しています。
- `attendance_records` の `user_id` と `date` には複合UNIQUE制約があります。
- `personal_access_tokens` は `tokenable_type` と `tokenable_id` による論理関連であり、DB上の外部キー制約はありません。
- CASCADEは親レコード削除時の関連レコード削除を表します。

## URL

| 用途 | URL |
| --- | --- |
| 開発環境 | http://localhost/ |
| 会員登録 | http://localhost/register |
| 一般ログイン | http://localhost/login |
| 管理者ログイン | http://localhost/admin/login |
| 勤怠打刻 | http://localhost/attendance |
| マイ勤怠レポート | http://localhost/attendance/report |
| 管理者勤怠一覧 | http://localhost/admin/attendance/list |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

## 主な機能

- 一般ユーザー：会員登録、メール認証、ログイン・ログアウト、出退勤・休憩打刻、月次勤怠一覧、詳細、修正申請、マイ勤怠レポート
- 管理者：ログイン・ログアウト、日別勤怠一覧、勤怠の直接修正、スタッフ別月次勤怠、CSV出力、修正申請の承認
- API：勤怠の取得・登録・更新・削除、Sanctumによる認証、Policyによる認可

メール認証は新規会員登録後、Mailpitで認証メールを確認できます。

### マイ勤怠レポートの確認

新規DBでSeederを実行し、一般ユーザーAでログインして `/attendance/report` を開いてください。

| 集計項目 | 想定値 |
| --- | --- |
| 過去6ヶ月の総労働時間 | 744時間 |
| 過去6ヶ月の総残業時間 | 10時間 |
| 1日あたりの平均労働時間 | 8時間5分 |
| 当月の遅刻 | 2回 |
| 当月の早退 | 1回 |
| 当月の長時間労働 | 1日 |

## API

ベースURL：`http://localhost/api/v1`

| メソッド | エンドポイント | 認証 |
| --- | --- | --- |
| GET | /attendance-records | 不要 |
| GET | /attendance-records/{attendanceRecord} | 不要 |
| POST | /attendance-records | 必須 |
| PUT / PATCH | /attendance-records/{attendanceRecord} | 必須 |
| DELETE | /attendance-records/{attendanceRecord} | 必須 |

更新・削除は勤怠の所有者または管理者のみ実行できます。

動作確認用トークンはTinkerで発行できます。

```bash
./vendor/bin/sail artisan tinker
```

```php
$user = \App\Models\User::where('email', 'user1@example.com')->firstOrFail();
$user->createToken('api-demo')->plainTextToken;
```

発行されたトークンを `YOUR_TOKEN` に置き換えてください。

```bash
curl -H 'Accept: application/json' \
    -H 'Authorization: Bearer YOUR_TOKEN' \
    http://localhost/api/user
```

確認後はTinkerで `$user->tokens()->where('name', 'api-demo')->delete();` を実行し、動作確認用トークンを削除してください。

## テスト

```bash
./vendor/bin/sail artisan test
```

テストは121件実装しています。`phpunit.xml` により開発用DBとは別の `testing` データベースを使用します。

## 注意事項

本アプリケーションは模擬案件における学習・ローカル評価用です。Laravel、Carbon、Vite等に未解消のセキュリティ警告があります。課題仕様により勤怠取得APIは認証不要です。実際の個人情報を登録せず、外部ネットワークへ公開しないでください。