<h1>NomenCode 3.7</h1>

NomenCode の PHP 実装はコアと一緒に配布され、単独ではインストールできません。C パーサーはオプションのデーモンまたは実行ファイルです。 コアが認識するのは以下のネイティブな書き方 `{}` / `::` だけです。Markdown 互換は Pages プラグインが処理し、HTML はホワイトリストのフィルタを通せば直接書けます。 2.0 でテンプレート展開とネイティブテーブルが追加され、3.0 で安全な HTML が追加されました。解析は既定で PHP が行い、サイト管理者は NomenCode のデーモンまたは実行ファイルをインストールして、より高速な C パーサーに切り替えることもできます。 3.7：未解決のリンクは `?nc-redlink=1` マーカー付きの href でリンク先を保持し、`@redirect` の既定は 301、未知のタグと関数は警告を出します。言語の層は <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>、完全な差分は <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a> にあります。

## インライン

| 書き方 | 結果 |
| --- | --- |
| `{b}太字{/b}` | **太字** |
| `{i}斜体{/i}` | *斜体* |
| `{u}下線{/u}` | <u>下線</u> |
| `{s}取り消し線{/s}` | ~~取り消し線~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | 下付き / 上付き |
| `{mark}ハイライト{/mark}` | <mark>ハイライト</mark> |
| `{small}小さい文字{/small}` | <small>小さい文字</small> |
| `{link:/w/start\|開始}` | [開始](/w/start) |
| `{url:https://example.com\|ウェブサイト}` | [ウェブサイト](https://example.com) |
| `{img:https://example.com/a.png\|図}` | ![図](https://example.com/a.png) |
| `{br}` | 改行 |

- タグは入れ子にできます: `{b}太字の中に {i}斜体{/i}{/b}`。 - 登録されていない `{...}` はそのまま表示されます。エラーにならず、実行もされません。 - リテラルの `{b}` を表示したい場合は、中括弧の前にバックスラッシュを付けてエスケープします。`::code` ブロック内の内容は解析されません。 - リンク先は `plugin:slug`、`/パス`、`#アンカー`、`?クエリ` に対応します。それ以外のリンク先は `nomencode.link` フックが解決し、解決できなかったものは赤リンクとして表示されます。

## ブロック

ネイティブのブロックレベル構造はすべて `::` で始まります:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- リストの入れ子レベルは `*` / `#` の個数で決まります。 - コードブロックは `::code php`、本文、`::end` の 3 部分で書きます。本文内の NomenCode タグは解析されません。

## テーブル

テーブルは `::table` と `::end` で囲み、行は `|` で区切ります。 1 行目がヘッダーです。2 行目には整列行を書けます: `:---` は左寄せ、`---:` は右寄せ、 `:---:` は中央寄せです。整列行はページには表示されません。

| キー | 説明 |
| :--- | ---: |
| `engine` | パーサーの実装 |
| `html` | HTML を許可するかどうか (`::html` と裸のタグ) |

- セル内の `{link:...|...}` や、コードタグ内の `|` は列を分割しません。 - リテラルの縦棒が必要な場合は、その前にバックスラッシュを付けてエスケープします。テーブル解析が縦棒に戻します。 - テーブルの行は `::table` ブロック内に書かなければなりません。ブロックの外で `|` で始まる行は、依然として通常の段落です。

## 安全な HTML

HTML は本文に直接書けます。出力前にホワイトリストを通過します。ブロックレベルのタグが単独の行にある場合、それが 1 つの HTML ブロックとみなされます:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

インラインタグはいつも通りテキストに埋め込みます。テンプレート本文も同じです:

```text
温度 <b>26°C</b>，适合出门。
```

`::html` と `::end` で構造を明示的に囲むこともできます。内部に空行がある場合や、明確に書きたい場合に適しています:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- 保持されるタグには、段落、見出し、リスト、テーブル、`div`、`span`、`a`、`img`、 `figure`、`details`、`summary`、`blockquote`、`code`、 `pre`、`kbd`、`time` などがあります。 - `script`、`style`、`iframe`、`object`、フォームコントロール、SVG、MathML は削除されます。 イベント属性 (`onclick` など) と `javascript:` / `data:` アドレスも保持されません。 - インラインスタイルでは、色、ボーダー、余白、幅/高さ、整列などのプロパティだけが許可されます。`url()` や `expression` を含む値は削除されます。 - 裸の HTML ブロックは空行まで続きます。`pre` は `</pre>` まで、コメントは `-->` までです。 その中の内容はそのままホワイトリストに渡され、Markdown や NomenCode としては解析されません。 - サイトは `config/nomencode.php` で `html` を `false` にすると HTML を無効化できます。 無効にすると、`::html` と裸のタグはコードとして表示されます。 - タグ、属性、値、例の完全なリストは [NomenCode の HTML ドキュメント](https://nomenid.org/w/nomencode/html) にあります。 - コマンドラインの C パーサーも同じホワイトリストフィルタを適用します。自分で書いたローカルファイルを処理するときは `--allow-html` を付けると `::html` の内容がそのまま出力されます。Nomen が C エンジンを使う場合、HTML を含む本文は引き続き PHP でフィルタされ、Pages ページの出力と一貫性が保たれます。

## ディレクティブ

制御行は今も NomenCode のネイティブな一部です:

```text
@redirect|target=/w/start
```

`@redirect` はコアに組み込まれたディレクティブで、単独の行に書きます。このアドレスをどう配信するかを決め、本文には痕跡を残しません。 リンク先は `target=` または 1 番目の位置引数として書けます。ステータスコードは以下の書き方を受け付けます:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

ステータスコードが書かれていない場合は、`config/nomencode.php` の `redirect_status` が使われ、既定は 301 です。 Pages ページは `NomenCode::redirect()` で正規化されたリンク先とステータスを取得します。無効なリンク先は書かれていないとして扱われ、 以前のページの `way=temporary` も引き続き認識されます。

本文と紛らわしいディレクティブには `@` を付ける必要があります。曖昧さのないディレクティブは、裸書きを有効にして登録できます:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

裸書きは明示的に登録された名前にだけ効きます。`redirect` などのディレクティブは `@` を付けたままです。

## テンプレート

テンプレートは二重波括弧で呼び出します。引数は `|` で区切り、`键=值` または位置引数で書けます:

```text
{{Notice|type=warning|正文}}
```

テンプレート本文では `{{{name}}}` が呼び出し引数を取得し、`{{{name|默认值}}}` は渡されなかったときに既定値を使います:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- テンプレート本文は `nomencode.template` フックが提供します。コア自体はファイルを読まず、何も実行しません。 - Pages プラグインは `templates/` 以下の公開ページをテンプレートとして扱います: `{{Notice}}` は `templates/notice` ページを取得します。 - テンプレートは別のテンプレートを呼べますが、深さは 1–32（既定 16）、入出力は 1 MiB、展開は最大 512 回、展開の合計予算は 4 MiB です。超える場合は原文を保持し、ログを書きます。 - テンプレート引数は展開時に評価されます。テンプレートに書かれた `@redirect` などのディレクティブも、まず生成されてから解析されます。 - `{{{name}}}` はテンプレート本文内でのだけ意味を持ちます。通常の本文ではリテラルとして残ります。

## Pages でページ全体を使う

ページは Markdown でも NomenCode でも書け、Pages が本文から形式を判断します。`@nomencode` だけの行は宣言として扱われ、ページ全体を NomenCode でレンダリングします。 見出しには自動でアンカーが付き、右側の目次もそれに追随します。宣言がなければ本文に最初に現れた Markdown または NomenCode の特徴で決まります。テンプレートは引き続き `templates/` から取得されます。

## パーサー

解析は既定で PHP が行い、インストール後すぐに使えます。**C パーサーも導入することをお勧めします**: 同じ構文で解析とレンダリングがはるかに速くなり、 ページ全体が NomenCode であるドキュメントサイトで最も効果があります。C が使えないかエラーになった場合、コアはその呼び出しで PHP にフォールバックし、ページ出力には影響しません。

最速の方法は `nomencode daemon` を常駐させることです: プロセスが生きていて設定が読み込まれていれば、1 回のレンダリングはローカル往復 1 回だけになります。 これを systemd などのサービス管理者に任せ、Nomen が Unix socket に接続するようにします:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

デーモンがない場合、毎回 `nomencode` サブプロセスを起動することもできます:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Windows の場合、またはデーモンが別のマシンで動いている場合は、`endpoint` で `host:port` を指定します。`socket` が優先されます。 `engine` が `auto` の場合、`socket` / `endpoint` / `binary` のいずれかがあれば C を使います。

- バージョンページには現在の実装が表示されます: PHP 版は言語バージョンを表示し、例えば `3.7 (PHP Edition)` です。C 版はデーモンまたはバイナリからバージョンを直接読み取り、 例えば `3.7 (C Edition)` で、変更に追従し、結果は 1 日キャッシュされます。 - デーモンに接続できない場合、または status 1 (本文に解析エラー) を返した場合、その呼び出しは `binary` を使います。それも失敗した場合は PHP にフォールバックします。 - 宝塔 (BaoTa) パネルのように `open_basedir` をサイトディレクトリに制限しているホストでは、socket のあるディレクトリまたはバイナリディレクトリを許可リストに追加してください。 そうしないと、コアがファイルを見られず、すべて PHP として処理します。 - C プロセスは解析とレンダリングにのみ使われます。テンプレート、リンク解決、キャッシュは引き続き PHP の役目です。 - プラグインがタグや関数を登録している場合、Nomen は自動的に PHP を使います。C プロセスは PHP のコールバックを実行できないからです。 - 裸の HTML と `::html` ブロックは常に PHP が処理し、ホワイトリストフィルタが効くことを保証します。 - デーモンもサブプロセスも `--safe` 付きで動きます: サイト設定を読まず、ファイルテンプレートを展開せず、Module を実行しません。 - コアは Module を提供しません。Module が必要なサイトは、自分で NomenCode コマンドラインを使い、設定に `"modules_enabled": true` と書くか、実行時に `--allow-modules` を追加します。どちらもない場合、Module は起動しません。

## プラグイン拡張

### マニフェストでの宣言

プラグインは `plugin.json` に直接登録でき、コアを変更する必要はありません:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

プラグインが有効になりオートローダーが接続されると、コアがこれらを登録します。タグコールバックは `($inner, $context)`、関数コールバックは `($args, $context)` です。引数なしの関数は `{references}` または `{references:}` と書けます。 フィールドの説明は [マニフェストのフィールド](/w/local-docs/plugin-dev/manifest#nomencode) にあります。

### Cite の例

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

本文に `{ref}来源一{/ref}`、文末に `{references}` と書きます。状態を持つタグは `nomencode.render.cache.ttl` から `0` を返すか、ページ / リクエストを `context` とキャッシュキーに入れてください。 そうしないと、2 回目のレンダリングはキャッシュを直接使ってしまい、参照リストが更新されません。

### タグの登録

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

使い方: `{badge}新{/badge}`。

- 文字列を返す場合: プレーンテキストとしてエスケープしてから出力します。 - `['html' => '...']` を返す場合: そのまま出力します。エスケープはプラグインの責任です。 - タグ名には小文字、数字、ハイフンのみ使用できます。

### 関数の登録

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

使い方: `{upper:abc}`。引数は `|` で分割され、前後の空白は削除されます。

### フック

| フック | 用途 |
| --- | --- |
| `nomencode.link` | 内部リンク先を URL に解決します。`null` を返すと解決できなかったことを意味します |
| `nomencode.template` | テンプレート本文を提供します。引数はテンプレート名とコンテキストで、`null` を返すとテンプレートが存在しないことを意味します |
| `nomencode.template.signature` | テンプレート内容のバージョンです。変わると古い解析 / レンダリングキャッシュが無効になります |
| `nomencode.tags` | タグテーブルに追加し、`name => callable` を返します |
| `nomencode.functions` | 関数テーブルに追加し、`name => callable` を返します |
| `nomencode.render` | HTML 全体を出力する前に結果を変更します |
| `nomencode.render.cache.ttl` / `.key` | レンダリングキャッシュです。`0` を返すと無効になり、キーには出力に影響するコンテキストを含める必要があります |
| `nomencode.link.cache.ttl` / `.key` | リンク解決キャッシュです。ルールは上と同じです |
| `nomencode.parse` | ディレクティブの解析結果が出た後に書き換えます |
| `nomencode.directives` | `@` ディレクティブテーブルに追加します |

## セキュリティ

- ネイティブのタグ、関数、リンクの出力は既定でエスケープされます。プラグインが明示的に `['html' => ...]` を返した場合だけ、そのまま出力されます。 - 外部リンクでは `http` / `https` / `mailto` とサイト内相対アドレスののみ許可されます。 `javascript:` と `data:` はリンクになりません。 - 登録されていない `{...}` と HTML タグはテキストとして扱われます。HTML は `::html` からのだけ入り、ホワイトリストを通過します。

## キャッシュ

- ディレクティブ解析とテンプレート展開の結果は本文のハッシュでキャッシュされ、既定で 1 時間です。テンプレートのバージョンはキャッシュキーに入ります。 - レンダリング結果とリンク解決はそれぞれ別にキャッシュされ、既定で 1 時間です。コンテキストはキャッシュキーに入ります。 - タグがユーザー / リクエストごとに異なる内容を返す場合は、`nomencode.render.cache.ttl` から `0` を返すか、 自分のコンテキストを `nomencode.render.cache.key` に追加してください。
