<h1>NomenCode 3.7</h1>

NomenCode 的 PHP 實作隨核心發布，不能單獨安裝；C 解析器是選用的守護程式或可執行檔。 核心只認得下列原生 `{}` / `::` 寫法；Markdown 相容由 Pages 外掛處理，HTML 經過白名單過濾後可以直接撰寫。 2.0 加入了模板展開與原生表格，3.0 加入了安全 HTML；預設由 PHP 解析，站長也可以安裝 NomenCode 守護程式或可執行檔，切換到更快的 C 解析。 3.7：未解析的連結保留目標為 href 並加 `?nc-redlink=1` 標記，`@redirect` 預設 301，未知標籤和函式發出警告；語言分層見 <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>，完整差異見 <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>。

## 行內

| 寫法 | 結果 |
| --- | --- |
| `{b}粗體{/b}` | **粗體** |
| `{i}斜體{/i}` | *斜體* |
| `{u}底線{/u}` | <u>底線</u> |
| `{s}刪除線{/s}` | ~~刪除線~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | 下標 / 上標 |
| `{mark}標示{/mark}` | <mark>標示</mark> |
| `{small}小字{/small}` | <small>小字</small> |
| `{link:/w/start\|開始}` | [開始](/w/start) |
| `{url:https://example.com\|官網}` | [官網](https://example.com) |
| `{img:https://example.com/a.png\|示意圖}` | ![示意圖](https://example.com/a.png) |
| `{br}` | 換行 |

- 標籤可以巢狀：`{b}粗體裡有 {i}斜體{/i}{/b}`。 - 未登記的 `{...}` 原樣顯示，不會報錯，也不會執行。 - 想顯示字面 `{b}`，在花括號前加反斜線跳脫；`::code` 程式碼區塊裡的內容不解析。 - 連結目標支援 `plugin:slug`、`/路徑`、`#錨點`、`?查詢`；其他目標交給 `nomencode.link` 鉤子解析，解析不到顯示紅鏈。

## 區塊

原生區塊層級都以 `::` 開頭：

```text
:: 二級標題
::: 三級標題

::* 無序項
::** 嵌套項
::# 有序項

::> 引用

::---
```

- 清單階層看 `*` / `#` 的個數。 - 程式碼區塊寫成 `::code php`、內文、`::end` 三部分；內文裡的 NomenCode 標籤不解析。

## 表格

表格用 `::table` 和 `::end` 包住，列用 `|` 分隔。 第一列是表頭；第二列可以寫對齊列，`:---` 靠左對齊、`---:` 靠右對齊、 `:---:` 置中。對齊列不會顯示在頁面上。

| 鍵 | 說明 |
| :--- | ---: |
| `engine` | 解析器實作 |
| `html` | 是否允許 HTML（`::html` 與裸標籤） |

- 儲存格裡的 `{link:...|...}`、程式碼標籤裡的 `|` 不會拆欄。 - 需要字面豎線時，在它前面加反斜線跳脫，表格解析會還原成豎線。 - 表格列必須寫在 `::table` 區塊裡；區塊外以 `|` 開頭的一行仍然是普通段落。

## 安全 HTML

HTML 可以直接寫在內文裡，輸出前會過一遍白名單。區塊層級標籤單獨占一行就算一個 HTML 區塊：

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

行內標籤照常夾在文字裡，模板內文也一樣：

```text
溫度 <b>26°C</b>，適合出門。
```

也可以用 `::html` 和 `::end` 明確包住一段結構，適合裡面有空行或想寫清楚的場合：

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- 保留的標籤包括段落、標題、清單、表格、`div`、`span`、`a`、`img`、 `figure`、`details`、`summary`、`blockquote`、`code`、 `pre`、`kbd`、`time` 這些。 - `script`、`style`、`iframe`、`object`、表單控制項、SVG、MathML 會被丟掉； 事件屬性（`onclick` 這類）和 `javascript:`、`data:` 網址也不會保留。 - 內嵌樣式只放行顏色、邊框、留白、寬高、對齊這些屬性；帶 `url()`、`expression` 的值會被丟掉。 - 裸 HTML 區塊讀到空行結束；`pre` 讀到 `</pre>`，註解讀到 `-->`。 裡面的內容原樣交給白名單，不再按 Markdown 或 NomenCode 解析。 - 站點在 `config/nomencode.php` 裡把 `html` 設為 `false` 可以關掉 HTML， 關掉後 `::html` 和裸標籤都按程式碼顯示。 - 完整的標籤、屬性、取值和範例見 [NomenCode 的 HTML 文件](https://nomenid.org/w/nomencode/html)。 - 命令列 C 解析器同樣走白名單過濾；處理自己寫的本地檔案時加 `--allow-html` 才會把 `::html` 內容原樣輸出。Nomen 裡走 C 引擎時，帶 HTML 的內文仍交給 PHP 過濾，保證和 Pages 頁面的輸出一致。

## 指令

控制行仍然是 NomenCode 的原生部分：

```text
@redirect|target=/w/start
```

`@redirect` 是核心自帶的指令，寫在單獨一行，決定這個位址怎麼交付，內文裡不留痕跡。 目標可以寫成 `target=` 或第一個位置參數；狀態碼認這幾種寫法：

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

都沒寫狀態碼時用 `config/nomencode.php` 裡的 `redirect_status`，預設 301。 Pages 頁面用 `NomenCode::redirect()` 拿正規化後的目標與狀態，目標不合法就當沒寫； 早期頁面裡的 `way=temporary` 仍然認。

容易和內文混淆的指令必須帶 `@`。沒有歧義的指令可以在註冊時開啟裸寫：

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

裸寫只對明確登記過的名字生效；`redirect` 這類保持 `@`。

## 模板

模板用雙花括號呼叫，參數按 `|` 分隔，可以寫成 `鍵=值` 或位置參數：

```text
{{Notice|type=warning|正文}}
```

模板內文裡的 `{{{name}}}` 取呼叫參數，`{{{name|默認值}}}` 在沒傳時用預設值：

```text
:: {{{title}}}

{{{body|還沒有正文。}}}
```

- 模板內文由 `nomencode.template` 鉤子提供；核心本身不讀檔案、不執行任何東西。 - Pages 外掛把 `templates/` 下的已發布頁面當模板：`{{Notice}}` 取 `templates/notice` 頁面。 - 模板可以再呼叫模板，深度 1–32（預設 16），輸入輸出各 1 MiB，單次展開 512 次，總預算 4 MiB；超過就保留原文並寫日誌。 - 模板參數在展開時求值，模板裡寫 `@redirect` 這類指令也會先生成再解析。 - `{{{name}}}` 只在模板內文裡有意義；正常內文裡保持字面。

## 在 Pages 中整頁使用

頁面可以用 Markdown 或 NomenCode 寫，Pages 按正文判斷用哪種格式。單獨一行寫 `@nomencode` 是宣告，整頁按 NomenCode 轉譯， 標題會自動生成錨點，右側目錄也跟著走；沒寫宣告時按正文裡先出現的 Markdown 或 NomenCode 特徵決定。模板仍然從 `templates/` 取。

## 解析器

預設用 PHP 解析，裝好就能用。**建議再裝一份 C 解析器**：同一套語法，解析和渲染快得多， 文件站這種整頁都是 NomenCode 的站點最明顯；核心在 C 不可用或報錯時當次退回 PHP，不影響出頁面。

最快的方式是讓 `nomencode daemon` 常駐：程序活著、設定早就讀好了，一次渲染只剩一次本地往返。 把它交給 systemd 之類的服務管理員，然後讓 Nomen 連 Unix socket：

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

沒有守護程式時，也可以每次起一個 `nomencode` 子程序：

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Windows 或守護程式在另一台機器上時，用 `endpoint` 寫 `host:port`；`socket` 優先。 `engine` 是 `auto` 時，有 `socket` / `endpoint` / `binary` 任一種就走 C。

- 版本頁面顯示目前實作：PHP 版寫語言版本，如 `3.7 (PHP Edition)`；C 版直接讀守護程式或二進位的版本， 如 `3.7 (C Edition)`，換了就跟著變，結果快取一天。 - 守護程式連不上，或回傳 status 1（內文有解析錯誤），當次改用 `binary`；再不行退回 PHP。 - 寶塔這類把 `open_basedir` 限制在站點目錄的主機，要把 socket 所在目錄或二進位目錄加進允許清單， 否則核心看不到檔案、直接按 PHP 處理。 - C 程序只用於解析和渲染；模板、連結解析、快取仍由 PHP 負責。 - 有外掛註冊了標籤或函式時自動走 PHP，因為 C 程序執行不了 PHP 回呼。 - 裸 HTML 和 `::html` 區塊始終由 PHP 處理，保證白名單過濾生效。 - 守護程式和子程序都帶 `--safe`：不讀站點設定、不展開檔案模板、不執行 Module。 - 核心不提供 Module。需要 Module 的站點自己用 NomenCode 命令列，並在設定裡寫 `"modules_enabled": true`，或者執行時加 `--allow-modules`；兩者都沒有時 Module 不啟動。

## 外掛擴充

### 在清單中宣告

外掛可以在 `plugin.json` 裡直接註冊，不用改核心：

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

外掛啟用、自動載入掛上之後，核心會把這些註冊進去。標籤回呼是 `($inner, $context)`，函式回呼是 `($args, $context)`；零參數函式可以寫 `{references}`，也可以寫 `{references:}`。 欄位說明見 [清單欄位](/w/local-docs/plugin-dev/manifest#nomencode)。

### 一個 Cite 範例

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

內文寫 `{ref}來源一{/ref}`，文末寫 `{references}`。有狀態的標籤記得把 `nomencode.render.cache.ttl` 回傳 `0`，或者把頁面 / 請求放進 `context` 和快取鍵裡； 否則第二次渲染會直接拿快取，引用清單不會更新。

### 註冊標籤

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

用法：`{badge}新{/badge}`。

- 回傳字串：按純文字跳脫後輸出。 - 回傳 `['html' => '...']`：原樣輸出，外掛自己負責跳脫。 - 標籤名只能用小寫字母、數字和連字號。

### 註冊函式

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

用法：`{upper:abc}`。參數按 `|` 切開，前後空白會去掉。

### 鉤子

| 鉤子 | 用途 |
| --- | --- |
| `nomencode.link` | 把內部連結目標解析成 URL；回傳 `null` 表示沒解析到 |
| `nomencode.template` | 提供模板內文；參數是模板名和上下文，回傳 `null` 表示沒有這個模板 |
| `nomencode.template.signature` | 模板內容版本；變了之後舊解析 / 渲染快取失效 |
| `nomencode.tags` | 補標籤表，回傳 `name => callable` |
| `nomencode.functions` | 補函式表，回傳 `name => callable` |
| `nomencode.render` | 整段 HTML 輸出前改結果 |
| `nomencode.render.cache.ttl` / `.key` | 渲染快取；回傳 `0` 關閉，鍵裡要帶上會影響輸出的上下文 |
| `nomencode.link.cache.ttl` / `.key` | 連結解析快取，規則同上 |
| `nomencode.parse` | 指令解析結果出來之後改寫 |
| `nomencode.directives` | 補 `@` 指令表 |

## 安全

- 原生標籤、函式、連結的輸出預設都會跳脫；只有外掛明確回傳 `['html' => ...]` 才原樣輸出。 - 外部連結只放行 `http` / `https` / `mailto` 和站內相對位址； `javascript:`、`data:` 不會變成連結。 - 未登記的 `{...}` 和 HTML 標籤都按文字處理；HTML 只從 `::html` 進來，並且過白名單。

## 快取

- 指令解析和模板展開結果按內文雜湊快取，預設一小時；模板版本會進快取鍵。 - 渲染結果和連結解析各自快取，預設一小時；上下文會進快取鍵。 - 如果你的標籤按使用者 / 請求回傳不同內容，把 `nomencode.render.cache.ttl` 回傳 `0`，或者在 `nomencode.render.cache.key` 裡把自己的上下文加進去。
