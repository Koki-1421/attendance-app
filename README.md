# 勤怠管理アプリ

## アプリケーション概要

一般ユーザーの勤怠打刻・勤怠確認・修正申請と、
管理者による勤怠管理・修正申請の承認を行うWebアプリケーションです。

基本機能に加え、メール認証、CSV出力、
マイ勤怠レポート、勤怠管理APIを実装しています。

## 環境構築

### 前提条件

- Git
- Docker / Docker Compose
- Windowsの場合はWSL2およびDocker Desktop

PHP、Composer、Node.js、MySQLは
Dockerコンテナ内で使用します。

### 1. リポジトリのクローン

```bash
git clone <提出用リポジトリのURL> attendance-app
cd attendance-app
```

### 2. 環境変数ファイルの作成

```bash
cp .env.example .env
```

初期設定では以下のDB接続情報を使用します。

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 3. Composerパッケージのインストール

Sailの起動に必要なvendorディレクトリを生成します。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$PWD:/app" \
    -w /app \
    composer:2 \
    install --ignore-platform-reqs --no-scripts
```

この段階のプラットフォーム要件の除外は、
Sailを起動するための初期インストールに限ります。
実際のPHP環境との互換性はSail起動後に確認します。

### 4. Dockerコンテナの起動

```bash
./vendor/bin/sail up -d
```

起動後、コンテナの状態を確認します。

```bash
./vendor/bin/sail ps
```

### 5. Composerパッケージ・アプリケーションの初期設定

```bash
./vendor/bin/sail composer install
./vendor/bin/sail composer check-platform-reqs
./vendor/bin/sail artisan key:generate
```

### 6. データベースの構築

MySQLの起動完了後、マイグレーションと
ダミーデータの生成を行います。

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. フロントエンドの構築

```bash
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

フロントエンドを開発する場合は、
別のターミナルで以下を実行します。

```bash
./vendor/bin/sail npm run dev
```

### 8. アプリケーションへのアクセス

- 一般ユーザーログイン：http://localhost/login
- 管理者ログイン：http://localhost/admin/login
- 会員登録：http://localhost/register

### コンテナの停止

```bash
./vendor/bin/sail down
```

通常の停止では、MySQLのデータは保持されます。

## 使用技術

以下は開発時に動作確認したバージョンです。

| 技術 | バージョン |
| --- | --- |
| PHP | 8.5.13 |
| Laravel | 10.50.4 |
| MySQL | 8.4.10 |
| Laravel Sail | 1.70.0 |
| Laravel Fortify | 1.36.2 |
| Laravel Sanctum | 3.3.3 |
| Laravel Pint | 1.32.3 |
| PHPUnit | 10.5.67 |
| Node.js | 24.23.0 |
| npm | 12.2.3 |
| Vite | 5.4.21 |

その他の使用技術：

- Docker / Docker Compose
- Blade
- HTML / CSS / JavaScript
- Eloquent ORM
- phpMyAdmin
- Mailpit
- Git / GitHub

PHP・JavaScriptの依存パッケージは
composer.lockおよびpackage-lock.jsonにより管理しています。

## ログイン情報

Seeder実行時に、以下のユーザーが生成されます。

| 権限 | ユーザー名 | メールアドレス | パスワード |
| --- | --- | --- | --- |
| 一般 | 一般ユーザーA | user1@example.com | password |
| 一般 | 一般ユーザーB | user2@example.com | password |
| 管理者 | 管理者 | user3@example.com | password |

すべてメール認証済みの状態で生成されます。

上記はローカル環境での動作確認用アカウントです。

### ダミーデータ

Seederでは、実行時点の年月を基準に
以下の勤怠・休憩データを生成します。

| ユーザー | 勤怠件数 | 休憩件数 |
| --- | --- | --- |
| 一般ユーザーA | 92件 | 92件 |
| 一般ユーザーB | 15件 | 15件 |
| 管理者 | 15件 | 15件 |
| 合計 | 122件 | 122件 |

一般ユーザーAには、過去5ヶ月と当月の
勤務データが生成されます。

通常勤務・残業・遅刻・早退・長時間労働の
パターンを含みます。

新規DBにSeederを実行した場合、
一般ユーザーAのレポートの想定集計値は以下のとおりです。

- 総労働時間：744時間
- 総残業時間：10時間
- 平均労働時間：8時間5分
- 当月の遅刻：2回
- 当月の早退：1回
- 当月の長時間労働：1日

## 機能一覧

### 一般ユーザー

- 会員登録
- ログイン・ログアウト
- メール認証・認証メールの再送
- 出勤・退勤打刻
- 休憩開始・休憩終了打刻
- 勤務状況の表示
- 月次勤怠一覧
- 勤怠詳細
- 勤怠修正申請
- 修正申請一覧
- マイ勤怠レポート

### 管理者

- 管理者ログイン・ログアウト
- 日別勤怠一覧
- 勤怠詳細・直接修正
- スタッフ一覧
- スタッフ別月次勤怠一覧
- 月次勤怠CSV出力
- 修正申請一覧
- 修正申請の詳細確認・承認

### API

- 勤怠一覧取得
- 勤怠詳細取得
- 勤怠登録
- 勤怠更新
- 勤怠削除
- Laravel SanctumによるAPI認証
- Policyによる更新・削除の認可

## マイ勤怠レポート

一般ユーザー自身の当月を含む6ヶ月分の勤怠を集計します。

- 総労働時間
- 総残業時間
- 1日あたりの平均労働時間
- 月別の労働時間・残業時間
- 当月の遅刻・早退・長時間労働の件数

労働時間は、出勤から退勤までの時間から
終了済みの休憩時間を差し引いて計算します。

所定労働時間は1日8時間とし、
これを超過した時間を残業時間として集計します。

異常検知の基準は以下のとおりです。

- 遅刻：09:00より後の出勤
- 早退：18:00より前の退勤
- 長時間労働：実働時間が10時間を超過

未退勤の勤怠は労働時間の集計対象外とします。

## CSV出力

管理者のスタッフ別月次勤怠一覧画面から、
選択したスタッフ・年月の勤怠をダウンロードできます。

- 文字コード：UTF-8 BOM付き
- 出力項目：日付、出勤、退勤、休憩、合計
- ファイル名：attendance_ユーザーID_YYYY-MM.csv

勤怠一覧とCSV出力では、共通の勤怠計算処理を使用しています。

## API仕様

ベースURL：http://localhost/api/v1

| メソッド | エンドポイント | 認証 |
| --- | --- | --- |
| GET | /attendance-records | 不要 |
| GET | /attendance-records/{attendanceRecord} | 不要 |
| POST | /attendance-records | 必須 |
| PUT / PATCH | /attendance-records/{attendanceRecord} | 必須 |
| DELETE | /attendance-records/{attendanceRecord} | 必須 |

更新・削除は、対象勤怠の所有者または管理者のみ実行できます。

### 勤怠一覧の取得

```bash
curl -H "Accept: application/json" \
    http://localhost/api/v1/attendance-records
```

以下のクエリパラメータに対応しています。

| パラメータ | 内容 |
| --- | --- |
| user_id | ユーザーID |
| date | 日付（YYYY-MM-DD） |
| month | 年月（YYYY-MM） |
| page | ページ番号 |
| per_page | 1ページあたりの件数（最大100件） |

### APIトークンの発行

ローカル環境ではTinkerを利用して
動作確認用のAPIトークンを発行できます。

```bash
./vendor/bin/sail artisan tinker
```

```php
$user = \App\Models\User::where('email', 'user1@example.com')->firstOrFail();
$user->createToken('api-demo')->plainTextToken;
```

発行されたトークンをAuthorizationヘッダーに指定します。

```bash
curl -H "Accept: application/json" \
    -H "Authorization: Bearer YOUR_TOKEN" \
    http://localhost/api/user
```

YOUR_TOKENは発行されたトークンに置き換えてください。

### 勤怠の登録例

対象ユーザーの勤怠が存在しない日付を指定してください。

```bash
curl -X POST \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -H "Authorization: Bearer YOUR_TOKEN" \
    -d '{
        "date": "2026-01-10",
        "clock_in": "09:00:00",
        "clock_out": "18:00:00",
        "comment": "API動作確認"
    }' \
    http://localhost/api/v1/attendance-records
```

### HTTPステータスコード

| ステータス | 内容 |
| --- | --- |
| 200 | 取得・更新成功 |
| 201 | 登録成功 |
| 204 | 削除成功 |
| 401 | 未認証 |
| 403 | 権限不足 |
| 404 | 対象データが存在しない |
| 422 | バリデーションエラー |

### 動作確認用トークンの削除

確認が終わったトークンはTinkerから削除できます。

```php
$user = \App\Models\User::where('email', 'user1@example.com')->firstOrFail();
$user->tokens()->where('name', 'api-demo')->delete();
```

実際に発行したAPIトークンは
GitHubやREADMEなどに記載しないでください。

## テスト

PHPUnitを利用して、基本機能と応用機能の
Featureテストを実装しています。

### テストの実行

```bash
./vendor/bin/sail artisan test
```

特定のテストのみ実行する場合：

```bash
./vendor/bin/sail artisan test --filter=AttendanceReportTest
```

テスト実行時には、phpunit.xmlの設定により
開発用DBとは異なるtestingデータベースを使用します。

testingデータベースは、MySQLコンテナの
初回初期化時にSailの初期化スクリプトで作成されます。

テストコードでは実際のDB接続先も確認し、
testing以外のDBに対するテスト実行を防止しています。

### コードスタイルの確認

```bash
./vendor/bin/sail pint --test
```

### コードスタイルの修正

```bash
./vendor/bin/sail pint
```

## 設計上の工夫

- FormRequestによるバリデーション処理の分離
- Middlewareによる一般ユーザー・管理者のアクセス制限
- PolicyによるAPIリソースの認可
- API ResourceによるJSONレスポンスの整形
- Serviceによる勤怠計算処理の共通化
- Eager LoadingによるN+1問題への対策
- Collectionによる勤怠データの集計・整形
- Transactionによる複数テーブル更新の整合性確保
- 外部キー制約による関連データの整合性確保
- テスト専用DBによる開発データの保護

## ER図

[ER図（draw.ioファイル）](docs/er-diagram.drawio)

## URL

| 用途 | URL |
| --- | --- |
| 会員登録 | http://localhost/register |
| 一般ユーザーログイン | http://localhost/login |
| 管理者ログイン | http://localhost/admin/login |
| 勤怠打刻 | http://localhost/attendance |
| マイ勤怠レポート | http://localhost/attendance/report |
| 管理者勤怠一覧 | http://localhost/admin/attendance/list |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

## 既知の制約・注意事項

本アプリケーションは模擬案件として
開発した学習・ローカル評価用のアプリケーションです。

- スクール指定のLaravel 10を使用しています。
- Laravel、Carbon、Viteなどの依存パッケージに
  セキュリティ監査で検出された未解消の警告があります。
- PHP 8.5環境では、一部の依存ライブラリに関する
  非推奨警告が発生する場合があります。
- 勤怠取得APIのGETエンドポイントは課題仕様に基づき
  認証不要としています。
- 勤怠計算は同日内の勤務を前提としています。
- Viteビルド時に画像URLの解決に関する警告が
  発生する場合があります。画像はpublic/imagesに配置しています。

本番利用には、サポートされている依存パッケージへの移行、
APIのアクセス制限、ネットワーク設定の見直しなどが必要です。

Dockerの公開ポートを外部ネットワークに開放せず、
実際の従業員の個人情報を登録しないでください。
