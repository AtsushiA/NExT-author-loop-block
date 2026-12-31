*日本語 | [English](README.en.md)*

# NExT Author Loop Block

[![Try in WordPress Playground](https://img.shields.io/badge/Try%20in-WordPress%20Playground-3858e9?logo=wordpress)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/AtsushiA/NExT-author-loop-block/main/blueprint-ja.json)

サイトの投稿者（オーサー）を一覧表示する、WordPress用のブロックプラグインです。クエリーループと同じように、親ブロックで表示条件を決め、その中に名前やプロフィールなどのブロックを自由に配置できます。

上のバッジから、デモ用の投稿者が入ったサイトをブラウザですぐに試せます（インストール不要）。

## 特徴

- 記事数、名前、オーサーIDの昇順・降順で並べ替え
- 権限（ロール）による絞り込み。独自に追加された権限にも対応
- 記事のないユーザーの表示、特定のユーザーの非表示
- リスト表示とグリッド表示（1〜6列。狭い画面では自動で列数が減ります）
- 見出し、グループ、カラムなどのコアブロックも中に配置可能
- エディターで実際の投稿者をプレビュー

## ブロック

| ブロック | 内容 | 主な設定 |
| --- | --- | --- |
| オーサー一覧 | 親ブロック。表示条件を決める | 並び順、表示する権限、記事のないユーザー、非表示ユーザー |
| オーサーテンプレート | 中のブロックを人数分くり返す | リスト / グリッド、列数、間隔 |
| オーサーのアバター | プロフィール画像 | サイズ（24〜512px）、リンク |
| オーサー名 | ブログ上の表示名 | HTML要素、リンク |
| オーサーの記事数 | 公開済みの投稿の件数 | 前後のテキスト |
| オーサーのプロフィール | プロフィール情報 | ― |
| オーサーの記事一覧リンク | 投稿者アーカイブへのリンク | リンクテキスト |

## 使い方

1. ブロックエディターで「オーサー一覧」を挿入します。アバター、名前、記事数、プロフィール、リンクが最初から配置されます
2. サイドバーで並び順や表示する権限を設定します
3. 「オーサーテンプレート」の中のブロックを、追加、削除、並べ替えして整えます。1人分の変更が全員に反映されます

## 表示されるユーザー

- 公開済みの投稿（`post`）が1件以上あるユーザー。パスワード保護の投稿は数え、非公開の投稿や固定ページ、カスタム投稿タイプは数えません
- 「購読者」の権限を持つユーザーは、ほかの権限や記事があっても表示しません
- 最大50人。上限はフィルターで変更できます

```php
add_filter( 'next_author_loop_max_authors', function () {
	return 100;
} );
```

### 公開範囲についての注意

- 「記事のないユーザーも表示する」をオンにすると、選択した権限のユーザーの名前とプロフィールが公開されます。除外されるのは購読者だけなので、ECサイトの顧客などの権限を選ぶときはご注意ください
- 「非表示ユーザー」と購読者の除外は、この一覧だけの設定です。投稿者アーカイブやREST APIは非公開になりません

### 編集者の権限

権限による絞り込みと「記事のないユーザーも表示する」を変更できるのは、ユーザー一覧を表示できる権限（`list_users`。標準では管理者）を持つユーザーだけです。それ以外のユーザーでは、次のように動作します。

- エディターのプレビューには、権限による絞り込みが反映されません（公開ページには反映されます）
- 絞り込みを設定したブロックを別の投稿へ複製したり、古いリビジョンから復元したりすると、絞り込みは初期状態に戻ります。同じ投稿のほかの箇所を編集しても、設定は残ります

## 動作要件

- WordPress 6.4 以上
- PHP 7.4 以上

## インストール

`build/` はリポジトリに含まれているため、ビルドは不要です。

```bash
cd wp-content/plugins
git clone https://github.com/AtsushiA/NExT-author-loop-block.git
```

管理画面の「プラグイン」から **NExT Author Loop Block** を有効化してください。

## 開発

```bash
npm install
composer install

npm start             # 開発用ビルド（watch）
npm run build         # 本番用ビルド
npm run lint:js       # JavaScriptのLint
npm run lint:css      # CSSのLint
composer run phpcs    # PHPのコード規約チェック

npm run env start     # テスト環境の起動（Dockerが必要）
npm run test:php      # PHPUnit
```

`npm run test:php` は、プラグインのフォルダー名が `NExT-author-loop-block` であることを前提にしています。

### CIとリリース

- `main` へのpushとプルリクエストで、コード規約、PHPUnit（WordPress 6.4 / 最新、PHP 7.4〜8.4）、JavaScriptのLintとビルド、Plugin Checkを実行します
- `build/` はコミットの対象です。`src/` を変更したら、`npm run build` の結果も一緒にコミットしてください
- プラグイン本体の `Version` と `readme.txt` の `Stable tag` を更新し、同じ番号のタグ（例: `0.1.0`）をpushすると、配布用のzipを添付したリリースが作成されます

### ディレクトリ構成

```
NExT-author-loop-block/
├── next-author-loop-block.php   # プラグイン本体（ブロック登録）
├── includes/
│   ├── authors.php              # オーサーの取得
│   ├── display.php              # 表示用の値の生成（フロントとRESTで共用）
│   ├── permissions.php          # 保存時とプレビュー時の権限の確認
│   └── rest-api.php             # エディター用のRESTエンドポイント
├── src/                         # ブロックのソース
├── build/                       # ビルド成果物
├── languages/                   # 翻訳ファイル
├── tests/phpunit/               # PHPUnitテスト
├── blueprint.json               # WordPress Playground用（英語）
├── blueprint-ja.json            # WordPress Playground用（日本語）
└── SPEC.md                      # 仕様書
```

## ライセンス

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)
