<h1>템플릿 덮어쓰기</h1>

스킨이 화면을 바꾸는 방법은 **같은 이름의 파일을 두는 것**입니다. 코어가 `login`을 렌더링할 때 먼저 스킨 디렉터리를 찾고, 있으면 여러분의 파일을 쓰고 없으면 코어의 파일을 씁니다.

## 조회 순서

`Response::view('login', $data)`：

1. 현재 스킨의 `skins/<skin>/templates/login.php`
1. 기본 스킨의 `skins/<default>/templates/login.php`
1. 코어의 `templates/login.php`

플러그인 템플릿（`@<slug>/<name>`）은 한 단계가 더 있습니다：

1. 현재 스킨 `skins/<skin>/templates/@example/list.php`
1. 기본 스킨 `skins/<default>/templates/@example/list.php`
1. 플러그인 자체의 `plugins/example/templates/list.php`

그래서 **플러그인 템플릿도 스킨으로 외관을 통일할 수 있습니다**——이것이 플러그인과 스킨을 따로 유지할 수 있는 핵심입니다.

## 무엇을 덮어쓸까

| 바꿀 것 | 덮어쓰기 | 설명 |
| --- | --- | --- |
| 로그인 페이지 레이아웃 | `templates/login.php` | 폼 필드 이름과 `action`은 바꾸면 안 됩니다. 바꾸면 로그인이 망가집니다 |
| 회원가입 페이지 | `templates/register.php` | 위와 동일 |
| 홈페이지 | `templates/home.php` | 레이아웃만 바꿀 거라면 제목과 버튼은 관리자 페이지의「홈」에서 바꾸는 편이 더 간편합니다 |
| 특수 페이지 외곽 | `templates/special.php` | 버전 페이지와 라이선스 페이지가 모두 이 파일을 씁니다 |
| 계정 복구의 네 페이지 | `templates/recovery*.php` | 네 개는 한 묶음이라 하나를 고치면 나머지도 함께 고쳐야 합니다 |

각 템플릿에서 쓸 수 있는 변수는 [템플릿 참조](../templates/index.nomen)를 보세요——그 문서는 모든 `Response::view()` 호출 지점에서 생성된 것이라 손으로 쓴 목록보다 믿을 만합니다.

## 변수는 호출하는 쪽이 제공한다

템플릿의 변수는 `Response::view('login', [...])`의 배열에서 오므로 스킨이 임의로 하나를 더 요구할 수 없습니다. 템플릿에 변수를 하나 더 넣으려면 코어 코드를 고치는 수밖에 없습니다——그러니 **템플릿을 덮어쓸 때는 원래 변수를 그대로 사용하세요**. 임의로 추가하지 마세요.

실제 예시（`templates/login.php`의 변수）：

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

화면을 바꿀 때는 이 변수들을 모두 남겨 두고 HTML 구조와 class만 건드리세요.

## 페이지 외곽과 내용의 층위

레이아웃（`layouts/`）은 외곽을 담당하고, 템플릿（`templates/`）은 내용을 담당합니다. 두 가지는 분리되어 있습니다：

- 머리글과 바닥글만 바꾼다 → 레이아웃을 건드린다
- 특정 페이지 내부만 바꾼다 → 템플릿을 건드린다
- 색상을 바꾼다 → CSS 변수를 건드린다（[정적 리소스](assets.nomen) 참조）

페이지 HTML 전체를 템플릿에 복사해 넣고 레이아웃을 `$content`만 남겨도 동작합니다. 하지만 그러면 코어가 레이아웃을 업데이트할 때（예: 새 meta 추가）여러분이 뒤처지게 됩니다. **레이아웃만 고치면 될 때는 템플릿을 복사하지 마세요.**

## 홈페이지의 세 가지 모드

홈페이지는 고정된 템플릿이 아니라 관리자 페이지의「홈」설정에 따라 달라집니다：

| 모드 | 렌더링 |
| --- | --- |
| 기본 | `templates/home.php` |
| Pages 페이지 지정 | `templates/home-page.php`（내용은 페이지 콘텐츠에서 옵니다） |
| `config/home-*.php` | `templates/home-custom.php`（외곽이고 내용은 그 파일이 반환합니다） |

`home.php`을 덮어쓰면 첫 번째 모드에만 영향을 줍니다. 사이트 소유자가 모드를 바꾸면 여러분의 덮어쓰기가 적용되지 않습니다——이것은 의도된 동작이지 버그가 아닙니다.

## 스킨만의 파셜

스킨은 자신만의 `partials/`를 가질 수 있고, 레이아웃에서 바로 `require`합니다：

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**덮어쓰기를 의도하지 않은 파셜은 이렇게 작성해도 문제없습니다**; 이 파셜도「현재 스킨」을 다른 스킨이 대체할 수 있게 하려면（예: 스킨 패밀리를 만들었다면）`templates/`에 넣고 `Skins::template()`으로 가져오세요：

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

코어의 두 공용 파셜（`_lang_picker`、`_mobile_menu`）이 바로 이 방식이며, 스킨이 덮어쓸 수도 있고 플러그인이 재사용할 수도 있습니다.

## 코어 파일을 고치지 말 것

`templates/`와 `public/css/`는 코어 소유입니다. 스킨이 고치면 다음 업그레이드 때 덮어써집니다. 모든 변경은 스킨 디렉터리 안에 두세요：

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## 체크리스트

- [ ] 덮어쓴 템플릿의 변수가 하나도 빠지지 않았습니다
- [ ] 폼의 `method` / `action` / 필드 이름 / CSRF 필드를 건드리지 않았습니다
- [ ] 홈페이지 세 가지 모드를 각각 한 번씩 전환해 확인했습니다
- [ ] 기본 스킨으로 되돌려도 사이트가 정상입니다（덮어쓰기가 코어를 오염시키지 않았음을 뜻합니다）
