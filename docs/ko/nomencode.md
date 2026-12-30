<h1>NomenCode 3.7</h1>

NomenCode의 PHP 구현은 코어와 함께 배포되며 단독으로 설치할 수 없습니다. C 파서는 선택적인 데몬 또는 실행 파일입니다. 코어는 아래의 기본 문법 `{}` / `::`만 인식합니다. Markdown 호환은 Pages 플러그인이 처리하며, HTML은 화이트리스트 필터를 통과하면 바로 작성할 수 있습니다. 2.0에서 템플릿 확장과 기본 테이블이 추가되었고, 3.0에서 안전한 HTML이 추가되었습니다. 기본적으로 PHP가 파싱하며, 사이트 관리자는 NomenCode 데몬이나 실행 파일을 설치해 더 빠른 C 파서로 전환할 수도 있습니다. 3.7: 해결되지 않은 링크는 `?nc-redlink=1` 표식이 붙은 href로 대상을 유지하고, `@redirect`의 기본값은 301이며, 알 수 없는 태그와 함수는 경고를 냅니다. 언어 계층은 <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>, 전체 차이는 <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>에 있습니다.

## 인라인

| 작성법 | 결과 |
| --- | --- |
| `{b}굵게{/b}` | **굵게** |
| `{i}기울임{/i}` | *기울임* |
| `{u}밑줄{/u}` | <u>밑줄</u> |
| `{s}취소선{/s}` | ~~취소선~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | 아래첨자 / 위첨자 |
| `{mark}하이라이트{/mark}` | <mark>하이라이트</mark> |
| `{small}작은 글씨{/small}` | <small>작은 글씨</small> |
| `{link:/w/start\|시작}` | [시작](/w/start) |
| `{url:https://example.com\|웹사이트}` | [웹사이트](https://example.com) |
| `{img:https://example.com/a.png\|그림}` | ![그림](https://example.com/a.png) |
| `{br}` | 줄 바꿈 |

- 태그는 중첩할 수 있습니다: `{b}굵게 안에 {i}기울임{/i}{/b}`. - 등록되지 않은 `{...}`은 그대로 표시됩니다. 오류가 나지 않으며 실행되지도 않습니다. - 리터럴 `{b}`을 표시하려면 중괄호 앞에 백슬래시를 붙여 이스케이프합니다. `::code` 블록 안의 내용은 파싱되지 않습니다. - 링크 대상은 `plugin:slug`, `/경로`, `#앵커`, `?쿼리`를 지원합니다. 그 외의 대상은 `nomencode.link` 훅이 해석하며, 해석되지 않은 대상은 빨간 링크로 표시됩니다.

## 블록

기본 블록 수준 구조는 모두 `::`로 시작합니다:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- 목록의 중첩 수준은 `*` / `#`의 개수로 정해집니다. - 코드 블록은 `::code php`, 본문, `::end` 세 부분으로 작성합니다. 본문 안의 NomenCode 태그는 파싱되지 않습니다.

## 테이블

테이블은 `::table`과 `::end`로 감싸고, 행은 `|`로 구분합니다. 첫 번째 행은 헤더입니다. 두 번째 행에는 정렬 행을 쓸 수 있습니다: `:---`는 왼쪽 정렬, `---:`는 오른쪽 정렬, `:---:`는 가운데 정렬입니다. 정렬 행은 페이지에 표시되지 않습니다.

| 키 | 설명 |
| :--- | ---: |
| `engine` | 파서 구현 |
| `html` | HTML 허용 여부 (`::html` 및 베어 태그) |

- 셀 안의 `{link:...|...}`이나 코드 태그 안의 `|`는 열을 나누지 않습니다. - 리터럴 세로 막대가 필요하면 앞에 백슬래시를 붙여 이스케이프합니다. 테이블 파서가 세로 막대로 복원합니다. - 테이블 행은 `::table` 블록 안에 작성해야 합니다. 블록 밖에서 `|`로 시작하는 줄은 여전히 일반 단락입니다.

## 안전한 HTML

HTML은 본문에 직접 작성할 수 있습니다. 출력 전에 화이트리스트를 통과합니다. 블록 수준 태그가 단독 줄에 있으면 하나의 HTML 블록으로 간주됩니다:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

인라인 태그는 평소처럼 텍스트에 넣습니다. 템플릿 본문도 동일합니다:

```text
温度 <b>26°C</b>，适合出门。
```

`::html`과 `::end`로 구조를 명시적으로 감쌀 수도 있습니다. 내부에 빈 줄이 있거나 명확하게 작성하고 싶을 때 적합합니다:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- 보존되는 태그에는 단락, 제목, 목록, 테이블, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd`, `time` 등이 있습니다. - `script`, `style`, `iframe`, `object`, 폼 컨트롤, SVG, MathML은 제거됩니다. 이벤트 속성(`onclick` 등)과 `javascript:` / `data:` 주소도 보존되지 않습니다. - 인라인 스타일은 색상, 테두리, 여백, 너비/높이, 정렬 같은 속성만 허용합니다. `url()`이나 `expression`을 포함한 값은 제거됩니다. - 베어 HTML 블록은 빈 줄까지 이어집니다. `pre`는 `</pre>`까지, 주석은 `-->`까지입니다. 그 내용은 그대로 화이트리스트에 넘겨지며 Markdown이나 NomenCode로 파싱되지 않습니다. - 사이트는 `config/nomencode.php`에서 `html`을 `false`로 설정하면 HTML을 끌 수 있습니다. 끄면 `::html`과 베어 태그가 코드로 표시됩니다. - 태그, 속성, 값, 예제의 전체 목록은 [NomenCode HTML 문서](https://nomenid.org/w/nomencode/html)에 있습니다. - 명령줄 C 파서도 동일한 화이트리스트 필터를 적용합니다. 직접 작성한 로컬 파일을 처리할 때 `--allow-html`을 붙이면 `::html` 내용이 그대로 출력됩니다. Nomen이 C 엔진을 사용할 때 HTML이 포함된 본문은 여전히 PHP로 필터링되어 Pages 페이지의 출력과 일관성을 유지합니다.

## 지시문

제어 줄은 여전히 NomenCode의 기본 구성 요소입니다:

```text
@redirect|target=/w/start
```

`@redirect`는 코어에 내장된 지시문으로, 단독 줄에 작성하며 이 주소를 어떻게 제공할지 결정하고 본문에 흔적을 남기지 않습니다. 대상은 `target=` 또는 첫 번째 위치 인수로 작성할 수 있습니다. 상태 코드는 다음 작성법을 인식합니다:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

상태 코드를 작성하지 않으면 `config/nomencode.php`의 `redirect_status`를 사용하며 기본값은 301입니다. Pages 페이지는 `NomenCode::redirect()`로 정규화된 대상과 상태를 가져옵니다. 유효하지 않은 대상은 작성되지 않은 것으로 처리되며, 이전 페이지의 `way=temporary`도 계속 인식됩니다.

본문과 혼동될 수 있는 지시문은 `@`를 붙여야 합니다. 모호함이 없는 지시문은 베어 쓰기를 활성화해 등록할 수 있습니다:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

베어 쓰기는 명시적으로 등록된 이름에만 적용됩니다. `redirect` 같은 지시문은 `@`를 유지합니다.

## 템플릿

템플릿은 이중 중괄호로 호출합니다. 인수는 `|`로 구분하며 `键=值` 또는 위치 인수로 작성할 수 있습니다:

```text
{{Notice|type=warning|正文}}
```

템플릿 본문에서 `{{{name}}}`은 호출 인수를 가져오고, `{{{name|默认值}}}`는 전달되지 않았을 때 기본값을 사용합니다:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- 템플릿 본문은 `nomencode.template` 훅이 제공합니다. 코어 자체는 파일을 읽지 않고 아무것도 실행하지 않습니다. - Pages 플러그인은 `templates/` 아래의 게시된 페이지를 템플릿으로 취급합니다: `{{Notice}}`는 `templates/notice` 페이지를 가져옵니다. - 템플릿은 다른 템플릿을 호출할 수 있습니다. 깊이는 1–32(기본 16), 입력과 출력은 1 MiB, 확장은 최대 512회, 총 확장 예산은 4 MiB입니다. 초과하면 원문을 유지하고 로그를 기록합니다. - 템플릿 인수는 확장 중에 평가됩니다. 템플릿에 작성된 `@redirect` 같은 지시문도 먼저 생성된 다음 파싱됩니다. - `{{{name}}}`은 템플릿 본문 안에서만 의미가 있습니다. 일반 본문에서는 리터럴로 남습니다.

## Pages에서 페이지 전체 사용

페이지는 Markdown이나 NomenCode로 쓸 수 있고, Pages가 본문에서 형식을 판단합니다. 한 줄에 `@nomencode`만 있으면 선언으로 보고 페이지 전체를 NomenCode로 렌더링합니다. 제목에는 자동으로 앵커가 생기고 오른쪽 목차도 따라갑니다. 선언이 없으면 본문에 먼저 나타난 Markdown 또는 NomenCode 특징으로 결정합니다. 템플릿은 계속 `templates/`에서 가져옵니다.

## 파서

파싱은 기본적으로 PHP가 수행하며 설치 직후 바로 사용할 수 있습니다. **C 파서도 함께 설치하는 것을 권장합니다**: 동일한 문법으로 파싱과 렌더링이 훨씬 빨라지며, 페이지 전체가 NomenCode인 문서 사이트에서 가장 효과가 큽니다. C를 사용할 수 없거나 오류가 나면 코어는 해당 호출에서 PHP로 폴백하며 페이지 출력에는 영향을 주지 않습니다.

가장 빠른 방법은 `nomencode daemon`을 상주시키는 것입니다. 프로세스가 살아 있고 설정이 미리 읽혀 있으면 렌더링 한 번은 로컬 왕복 한 번일 뿐입니다. systemd 같은 서비스 관리자에 맡기고 Nomen이 Unix socket에 연결하도록 하세요:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

데몬이 없으면 매번 `nomencode` 하위 프로세스를 시작할 수도 있습니다:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Windows이거나 데몬이 다른 머신에서 실행 중이면 `endpoint`에 `host:port`를 지정합니다. `socket`이 우선합니다. `engine`이 `auto`일 때 `socket` / `endpoint` / `binary` 중 하나라도 있으면 C를 사용합니다.

- 버전 페이지에는 현재 구현이 표시됩니다. PHP 버전은 언어 버전을 표시하며, 예: `3.7 (PHP Edition)`. C 버전은 데몬이나 바이너리에서 버전을 직접 읽어 예: `3.7 (C Edition)`처럼 표시하며 변경을 따라가고 결과는 하루 동안 캐시됩니다. - 데몬에 연결할 수 없거나 status 1(본문에 파싱 오류)을 반환하면 해당 호출은 `binary`를 사용합니다. 그것도 실패하면 PHP로 폴백합니다. - 宝塔(BaoTa) 패널처럼 `open_basedir`을 사이트 디렉터리로 제한하는 호스트에서는 socket이 있는 디렉터리나 바이너리 디렉터리를 허용 목록에 추가하세요. 그렇지 않으면 코어가 파일을 볼 수 없어 전부 PHP로 처리합니다. - C 프로세스는 파싱과 렌더링에만 사용됩니다. 템플릿, 링크 해석, 캐싱은 계속 PHP의 역할입니다. - 플러그인이 태그나 함수를 등록하면 Nomen은 자동으로 PHP를 사용합니다. C 프로세스는 PHP 콜백을 실행할 수 없기 때문입니다. - 베어 HTML과 `::html` 블록은 항상 PHP가 처리하여 화이트리스트 필터가 적용되도록 보장합니다. - 데몬과 하위 프로세스 모두 `--safe`로 실행됩니다: 사이트 설정을 읽지 않고, 파일 템플릿을 확장하지 않으며, Module을 실행하지 않습니다. - 코어는 Module을 제공하지 않습니다. Module이 필요한 사이트는 직접 NomenCode 명령줄을 사용하고 설정에 `"modules_enabled": true`를 작성하거나 실행 시 `--allow-modules`를 추가합니다. 둘 다 없으면 Module은 시작되지 않습니다.

## 플러그인 확장

### 매니페스트에서 선언

플러그인은 `plugin.json`에 직접 등록할 수 있으며 코어를 변경할 필요가 없습니다:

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

플러그인이 활성화되고 오토로더가 연결되면 코어가 이들을 등록합니다. 태그 콜백은 `($inner, $context)`, 함수 콜백은 `($args, $context)`입니다. 인수가 없는 함수는 `{references}` 또는 `{references:}`로 작성할 수 있습니다. 필드 설명은 [매니페스트 필드](/w/local-docs/plugin-dev/manifest#nomencode)에 있습니다.

### Cite 예제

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

본문에 `{ref}来源一{/ref}`, 끝에 `{references}`를 작성합니다. 상태가 있는 태그는 `nomencode.render.cache.ttl`에서 `0`을 반환하거나 페이지 / 요청을 `context`와 캐시 키에 넣으세요. 그렇지 않으면 두 번째 렌더링이 캐시를 그대로 사용해 참조 목록이 갱신되지 않습니다.

### 태그 등록

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

사용법: `{badge}新{/badge}`.

- 문자열 반환: 일반 텍스트로 이스케이프한 뒤 출력합니다. - `['html' => '...']` 반환: 그대로 출력하며 이스케이프는 플러그인 책임입니다. - 태그 이름에는 소문자, 숫자, 하이픈만 사용할 수 있습니다.

### 함수 등록

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

사용법: `{upper:abc}`. 인수는 `|`로 나뉘고 앞뒤 공백은 제거됩니다.

### 훅

| 훅 | 용도 |
| --- | --- |
| `nomencode.link` | 내부 링크 대상을 URL로 해석합니다. `null`을 반환하면 해석되지 않았음을 의미합니다 |
| `nomencode.template` | 템플릿 본문을 제공합니다. 인수는 템플릿 이름과 컨텍스트이며, `null`을 반환하면 템플릿이 없다는 뜻입니다 |
| `nomencode.template.signature` | 템플릿 콘텐츠 버전입니다. 변경되면 이전 파싱 / 렌더링 캐시가 무효화됩니다 |
| `nomencode.tags` | 태그 테이블에 추가하고 `name => callable`을 반환합니다 |
| `nomencode.functions` | 함수 테이블에 추가하고 `name => callable`을 반환합니다 |
| `nomencode.render` | 전체 HTML을 출력하기 전에 결과를 수정합니다 |
| `nomencode.render.cache.ttl` / `.key` | 렌더링 캐시입니다. `0`을 반환하면 비활성화되고, 키에는 출력에 영향을 주는 컨텍스트를 포함해야 합니다 |
| `nomencode.link.cache.ttl` / `.key` | 링크 해석 캐시로, 규칙은 위와 동일합니다 |
| `nomencode.parse` | 지시문 파싱 결과가 나온 뒤에 다시 작성합니다 |
| `nomencode.directives` | `@` 지시문 테이블에 추가합니다 |

## 보안

- 기본 태그, 함수, 링크의 출력은 기본적으로 이스케이프됩니다. 플러그인이 명시적으로 `['html' => ...]`을 반환할 때만 그대로 출력됩니다. - 외부 링크는 `http` / `https` / `mailto`와 사이트 내 상대 주소만 허용합니다. `javascript:`와 `data:`는 링크가 되지 않습니다. - 등록되지 않은 `{...}`과 HTML 태그는 텍스트로 처리됩니다. HTML은 `::html`로만 들어오며 화이트리스트를 통과합니다.

## 캐싱

- 지시문 파싱과 템플릿 확장 결과는 본문 해시로 캐시되며 기본적으로 1시간입니다. 템플릿 버전은 캐시 키에 들어갑니다. - 렌더링 결과와 링크 해석은 각각 별도로 캐시되며 기본적으로 1시간입니다. 컨텍스트는 캐시 키에 들어갑니다. - 태그가 사용자 / 요청별로 다른 내용을 반환한다면 `nomencode.render.cache.ttl`에서 `0`을 반환하거나 자신의 컨텍스트를 `nomencode.render.cache.key`에 추가하세요.
