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

テストは SQLite ではなく、`testing` という別の MySQL データベースに対して実行されます（`phpunit.xml` で設定）。テストは、初期状態のサンプル（`ExampleTest`）、本文の 140 字上限を確かめる `tests/Feature/PostContentLimitTest.php`、リプライ機能を確かめる `tests/Feature/ReplyTest.php` があります。後ろの2つは `RefreshDatabase` を使うので、実行のたびに `testing` データベースを作り直します（開発用のデータには触りません）。

`sail up` の直後に `migrate` で「Connection refused」が出たら、MySQL の起動が終わっていないだけです。少し待ってからもう一度実行してください。

練習用アカウント（パスワードはどちらも `password`）: `usera@example.com` が投稿 1・2、`userb@example.com` が投稿 3・4 を持っています。シーダーはカテゴリも 3 件、リプライも数件作ります。

## アーキテクチャ

- **認証は Fortify を使い、画面だけ自前の Blade で用意しています。** `routes/web.php` に認証のコントローラーやルートはありません。ログイン・登録・ログアウトのルートは Fortify が登録します。`FortifyServiceProvider` が `app/Actions/Fortify/*` のアクションをつなぎ、ログイン・登録画面を `resources/views/auth/*.blade.php` に向けています。ログイン後は `/posts` に移ります（`config/fortify.php` の `home` と `RouteServiceProvider::HOME`）。
- **投稿**: `/posts` のルートはすべて `auth` ミドルウェアのグループ内にあり、`PostController` が処理します（index・show・edit・update・destroy のみで、作成はまだありません）。`show`（`posts.show`）は、ポストとそのリプライの一覧、リプライの送信フォームを出す詳細画面です。入力チェックはコントローラーの中に直接書いています（FormRequest クラスは使っていません）。本文は 140 字までで、編集画面には残り字数が出ます。
- **リプライ**: `ReplyController`（store・destroy）が処理し、ルートは同じ `auth` グループ内（`POST /posts/{post}/replies`、`DELETE /replies/{reply}`）にあります。入れ子はなく、リプライはポストにだけ付きます。本文は 140 字までで、入力チェックはコントローラーの中に書いています。本文のルール（140 字まで・改行を 1 字と数える処理・エラーメッセージ）は `PostController@update` と共通で、`app/Http/Controllers/Concerns/ValidatesContent.php` にまとめています。送信・削除のあとは、エラーのときも含めて `posts.show` に戻ります。一覧は古い順です。設計は `docs/reply.md` にあります。
- **画面の色**: アイコンの色とカテゴリーのラベルの色は `app/Support/Palette.php` にまとめ、`posts.index` と `posts.show` の両方から使います。
- **認可**: `PostPolicy`（投稿者本人だけが `update`・`delete` できる）と、同じ形の `ReplyPolicy`（リプライを書いた本人だけが `delete` できる）は Laravel のポリシー自動検出で読み込まれます。`AuthServiceProvider::$policies` が空なのは意図どおりです。コントローラーが `$this->authorize(...)` を呼ぶので、本人以外は 403 になります。画面側でも、自分の投稿でなければ編集・削除ボタンを出しません。
- **データ構造**: `users` 1–N `posts` N–1 `categories`、`posts` 1–N `replies` N–1 `users`。`posts.user_id` はユーザー削除時に投稿も消えます（cascade）。`posts.category_id` にはその設定がありません。`replies.post_id` と `replies.user_id` は、どちらも cascade です（ポストを消すとリプライも消え、ユーザーを消すとそのユーザーのリプライも消えます）。

## コード以外のフォルダ

- `docs/` — 学習者が自分で作る設計書です。チュートリアルの章ごと（`13-1` 〜 `13-8`）に分かれています。Markdown の表と draw.io の図（`.drawio` と、書き出した `.png` を並べて置く）でできています。ファイル名の先頭が題材を表します: `post-`（このアプリ）、`cafe-`（章末演習のカフェのモバイルオーダーアプリ）、`expense-`（`13-8` の経費精算アプリの設計書一式）、`register-`（会員登録のテスト設計）。
- `answers/` — Tutorial 13 の設計演習の解答例です。アプリの一部ではなく、動きにも影響しません。機能を実装するときは読まなくて構いません（`answers/README.md` のとおり）。
