# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## このリポジトリについて

投稿の一覧・編集・削除ができる小さな Laravel 10 アプリです。Tutorial 13〜15（設計 → 実装 → 仕組み化）の教材として使います。README と設計書は日本語で書かれているので、新しく作るドキュメントも日本語にそろえてください。

## コマンド

すべて Laravel Sail（Docker、MySQL 8.4）の中で動かします。先に Docker を起動しておく必要があります。

```bash
./vendor/bin/sail up -d                      # コンテナを起動する（アプリは http://localhost）
./vendor/bin/sail down                       # 停止する
./vendor/bin/sail artisan migrate --seed     # テーブルを作り、練習用データを入れる
./vendor/bin/sail artisan migrate:fresh --seed  # DB を作り直す
./vendor/bin/sail artisan test               # テストをすべて実行する
./vendor/bin/sail artisan test --filter=SomeTest            # クラス・メソッドを1つだけ実行する
./vendor/bin/sail artisan test tests/Feature/ExampleTest.php  # ファイルを1つだけ実行する
./vendor/bin/sail pint                       # PHP を整形する（Laravel Pint）
./vendor/bin/sail npm run dev                # Vite の開発サーバーを起動する
```

テストは SQLite ではなく、`testing` という別の MySQL データベースに対して実行されます（`phpunit.xml` で設定）。テストは、初期状態のサンプル（`ExampleTest`）と、本文の 140 字上限を確かめる `tests/Feature/PostContentLimitTest.php` があります。後者は `RefreshDatabase` を使うので、実行のたびに `testing` データベースを作り直します（開発用のデータには触りません）。

`sail up` の直後に `migrate` で「Connection refused」が出たら、MySQL の起動が終わっていないだけです。少し待ってからもう一度実行してください。

練習用アカウント（パスワードはどちらも `password`）: `usera@example.com` が投稿 1・2、`userb@example.com` が投稿 3・4 を持っています。シーダーはカテゴリも 3 件作ります。

## アーキテクチャ

- **認証は Fortify を使い、画面だけ自前の Blade で用意しています。** `routes/web.php` に認証のコントローラーやルートはありません。ログイン・登録・ログアウトのルートは Fortify が登録します。`FortifyServiceProvider` が `app/Actions/Fortify/*` のアクションをつなぎ、ログイン・登録画面を `resources/views/auth/*.blade.php` に向けています。ログイン後は `/posts` に移ります（`config/fortify.php` の `home` と `RouteServiceProvider::HOME`）。
- **投稿**: `/posts` のルートはすべて `auth` ミドルウェアのグループ内にあり、`PostController` が処理します（index・edit・update・destroy のみで、作成と詳細表示はまだありません）。入力チェックはコントローラーの中に直接書いています（FormRequest クラスは使っていません）。本文は 140 字までで、編集画面には残り字数が出ます。
- **認可**: `PostPolicy`（投稿者本人だけが `update`・`delete` できる）は Laravel のポリシー自動検出で読み込まれます。`AuthServiceProvider::$policies` が空なのは意図どおりです。コントローラーが `$this->authorize(...)` を呼ぶので、本人以外は 403 になります。画面側でも、自分の投稿でなければ編集・削除ボタンを出しません。
- **データ構造**: `users` 1–N `posts` N–1 `categories`。`posts.user_id` はユーザー削除時に投稿も消えます（cascade）。`posts.category_id` にはその設定がありません。

## コード以外のフォルダ

- `docs/` — 学習者が自分で作る設計書です。チュートリアルの章ごと（`13-1` 〜 `13-8`）に分かれています。Markdown の表と draw.io の図（`.drawio` と、書き出した `.png` を並べて置く）でできています。ファイル名の先頭が題材を表します: `post-`（このアプリ）、`cafe-`（章末演習のカフェのモバイルオーダーアプリ）、`expense-`（`13-8` の経費精算アプリの設計書一式）、`register-`（会員登録のテスト設計）。
- `answers/` — Tutorial 13 の設計演習の解答例です。アプリの一部ではなく、動きにも影響しません。機能を実装するときは読まなくて構いません（`answers/README.md` のとおり）。
