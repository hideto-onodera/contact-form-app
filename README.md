# COACHTECH お問い合わせフォーム

## 概要

Laravelを使用して作成したお問い合わせフォームです。

お問い合わせ内容の入力、確認、登録を行うことができます。
また、ユーザー認証機能を備えており、認証済みユーザーは管理画面からお問い合わせ情報の検索、詳細確認、削除、タグ管理を行うことができます。

### 主な機能

- お問い合わせフォーム
- 入力内容確認
- お問い合わせ登録
- ユーザー登録
- ログイン・ログアウト
- 管理画面
- お問い合わせ検索
- 7件ごとのページネーション
- お問い合わせ詳細表示
- お問い合わせ削除
- タグの登録・編集・更新・削除
- CSVエクスポート
- 公開API

## ER図

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        varchar content
        timestamp created_at
        timestamp updated_at
    }

    CONTACTS {
        bigint id PK
        bigint category_id FK
        varchar first_name
        varchar last_name
        tinyint gender
        varchar email
        varchar tel
        varchar address
        varchar building
        varchar detail
        timestamp created_at
        timestamp updated_at
    }

    TAGS {
        bigint id PK
        varchar name UK
        timestamp created_at
        timestamp updated_at
    }

    CONTACT_TAG {
        bigint id PK
        bigint contact_id FK
        bigint tag_id FK
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES ||--o{ CONTACTS : "has"
    CONTACTS ||--o{ CONTACT_TAG : "has"
    TAGS ||--o{ CONTACT_TAG : "has"
```

※ `contact_tag` テーブルは、`contact_id` と `tag_id` の組み合わせに UNIQUE 制約を設定しています。

## 使用技術

- PHP 8.2
- Laravel 10.x
- MySQL 8.0
- Nginx
- Vite
- Tailwind CSS ^3.4.0
- Docker
- Laravel Sail
- phpMyAdmin
- Laravel Fortify

※ 現在の開発環境ではSailによりPHP 8.5 / MySQL 8.4が使用されています。要件指定との差異について確認中です。

## 環境構築

### 1. Laravelプロジェクトの作成

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer create-project laravel/laravel:^10.0 contact-form-app
```

### 2. Laravel Sailのインストール

```bash
cd contact-form-app
```

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer require laravel/sail --dev
```

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    php artisan sail:install --with=mysql
```

### 3. .env ファイルの設定

`.env` のデータベース接続情報を以下のように設定します。

```text
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 4. フロントエンドのセットアップ

Sailコンテナを起動した状態で実行します。

```bash
sail npm install
```

```bash
sail npm install -D tailwindcss@^3.4.0 postcss autoprefixer
```

```bash
sail npm install alpinejs
```

```bash
sail npx tailwindcss init -p
```

`tailwind.config.js` を以下のように設定します。

```js
/** @type {import("tailwindcss").Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {},
  },
  plugins: [],
}
```

提供リポジトリをクローンします。

```bash
git clone https://github.com/coachtech-prepared-file/Preparedblade-ConfirmationTest-ContactForm.git
```

プロジェクトの `resources` フォルダを、クローンしたリポジトリの `resources` フォルダと入れ替えます。

Vite開発サーバーを起動します。

```bash
sail npm run dev
```

### 5. phpMyAdminの追加

`compose.yaml` のmysqlサービスの後に以下を追加します。

```yaml
phpmyadmin:
    image: 'phpmyadmin:latest'
    ports:
        - '${FORWARD_PHPMYADMIN_PORT:-8080}:80'
    environment:
        PMA_HOST: mysql
        PMA_USER: '${DB_USERNAME}'
        PMA_PASSWORD: '${DB_PASSWORD}'
    networks:
        - sail
    depends_on:
        - mysql
```

### 6. Sailの起動とエイリアス設定

```bash
./vendor/bin/sail up -d
```

zshの場合：

```bash
echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.zshrc
```

bashの場合：

```bash
echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.bashrc
```

設定を反映します。

```bash
exec $SHELL
```

### 7. アプリケーションキーの生成

```bash
sail artisan key:generate
```

### 8. データベースのマイグレーションと初期データ投入

```bash
sail artisan migrate --seed
```

既存のデータベースをリセットする場合：

```bash
sail artisan migrate:fresh --seed
```

## 開発環境URL

- お問い合わせフォーム：`http://localhost`
- ユーザー登録：`http://localhost/register`
- ログイン：`http://localhost/login`
- 管理画面：`http://localhost/admin`
- phpMyAdmin：`http://localhost:8080`

## APIエンドポイント一覧

公開APIは認証不要で利用できます。

| メソッド | エンドポイント | 概要 |
| --- | --- | --- |
| GET | `/api/v1/contacts` | お問い合わせ一覧取得・検索・ページネーション |
| GET | `/api/v1/contacts/{contact}` | お問い合わせ詳細取得 |
| POST | `/api/v1/contacts` | お問い合わせ新規登録 |
| PUT | `/api/v1/contacts/{contact}` | お問い合わせ更新 |
| DELETE | `/api/v1/contacts/{contact}` | お問い合わせ削除 |

一覧取得では、`keyword`、`gender`、`category_id`、`date` による絞り込みと、`page`、`per_page` によるページネーションを利用できます。

## テスト

全テスト：

```bash
sail artisan test
```

テストカバレッジ：

```bash
sail artisan test --coverage
```

コードスタイル：

```bash
sail bin pint --test
```

## 作成者

小野寺