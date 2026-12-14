<h1>리버스 프록시와 CDN</h1>

nginx + Cloudflare 뒤에 두는 것이 가장 흔한 배포 방식입니다. 이 페이지는 "반드시 함께 맞춰야 하는 부분"과 "이상할 때 어디를 확인할지"를 다룹니다.

## root는 public을 가리키기

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root는 `public/`이어야 합니다**. 프로젝트 루트가 아닙니다. 프로젝트 루트에는 `config/`, `docs/`, `data/`가 있고, 잘못 지정하면 사이트 전체의 비밀번호와 설정을 내려받을 수 있습니다.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- `try_files`가 없으면: 홈페이지만 열리고, `/login`은 전부 404입니다.
- `$uri/`가 없으면: 디렉터리 형식 주소(`/w/`)가 404가 됩니다.
- 宝塔：사이트 설정 → Pretty URL, 이 부분을 붙여넣으세요.

Pretty URL을 쓰지 않는 사이트는 `config/installed.php`의 `app.pretty_urls`를 `false`로 설정하고 `index.php?page=`를 사용합니다.

## 반드시 통과시켜야 할 두 경로

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: 많은 패널의 vhost에 `location ~ .*\.(js|css)?$`가 기본으로 들어 있어서, PHP보다 먼저 디스크에서 `/plugin-assets/xxx/portal.css`를 찾고, 없으면 404가 됩니다. 증상은 "페이지는 열리지만 플러그인의 스타일과 스크립트가 전부 사라진다"입니다. `^~` 접두사 매칭이 정규식보다 우선하므로 반드시 PHP로 들어갑니다.

**`/.well-known/`**: OIDC 디스커버리 문서입니다. 통과시키지 않으면 "디스커버리 문서가 404이지만 다른 OAuth 엔드포인트는 정상"이라는 증상이 나타납니다. 연동하는 쪽은 첫 단계에서 막히고, OIDC를 구현하지 않은 것처럼 보입니다.

## 실제 IP

세션, 속도 제한, 로그인 보호 모두 IP 기준으로 계산됩니다. 앞에 CDN이 있으면 PHP는 전부 CDN의 IP만 보게 되어, 사이트 전체가 속도 제한 버킷 하나를 공유하는 셈입니다.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

설정한 뒤 로그에서 한 건을 확인해서 방문자 IP가 기록되는지 확인하세요. **`X-Forwarded-For`의 첫 번째 세그먼트는 믿지 마세요**. 그건 클라이언트가 마음대로 쓸 수 있고, Cloudflare는 실제 IP를 `CF-Connecting-IP`에 넣습니다.

속도 제한 관련 함정: `login_ip_hard_limit`는 분당 20회입니다. CDN이 실제 IP를 전달하지 않으면, 같은 사무실 사람들이 동시에 로그인하는 것만으로도 발동합니다.

## 캐시

| 내용 | 캐시 여부 |
| --- | --- |
| HTML 페이지 | 캐시 안 함(동적, 세션 상태 포함) |
| `/css/*` `/js/*` `/assets/*` | 캐시, `?v=`로 버전 변경 |
| `/plugin-assets/*` | 캐시, 버전은 파일 수정 시간 |
| `/.well-known/*` | 짧은 캐시(5분)면 충분 |
| `/oauth/*` `/api/*` | 절대 캐시 안 함 |

Cloudflare는 기본적으로 확장자가 정적 리소스처럼 보이는 응답을 캐시합니다. **어떤 주소가 캐시인지 오리진 회귀인지 판단하려면**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS`는 오류가 아니라, 이번에는 캐시를 안 쓰고 오리진으로 갔다는 뜻입니다. `DYNAMIC`은 동적 콘텐츠라 캐시하지 않는다는 뜻입니다.

**404도 캐시됩니다**(오리진이 404에 `Cache-Control`을 붙일 때). 고친 뒤에도 옛 주소가 404면, 먼저 `cf-cache-status`를 확인하세요. 우회하는 방법은 `?v=`를 바꿔서 URL을 다르게 만드는 것입니다.

정적 리소스에 `Set-Cookie`가 붙어 있으면(일부 WAF가 붙입니다) CF는 캐시하지 않습니다. 이건 패널 WAF의 동작이지 Nomen 문제가 아닙니다.

## HTTPS

- 사이트 전체 HTTPS, HTTP는 301로 이동. `base_url`에 `https://`를 입력.
- `webauthn_origin`은 브라우저 주소창과 일치해야 합니다. 그렇지 않으면 생체 인식 등록이 실패합니다(`SecurityError`).
- OAuth의 `redirect_uri`도 https여야 합니다(`localhost`는 제외).

## 하위 경로 배포

**권장하지 않지만**, 동작은 합니다:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

`config/brand.php`의 `base_url`도 `/nomen`을 포함하도록 함께 바꿔야 합니다. 그렇지 않으면 생성되는 링크, canonical, OAuth 콜백이 모두 루트 경로를 가리킵니다. 많은 곳이 절대 경로로 조립되기 때문에 하위 경로에서는 한 곳씩 빠지기 쉽습니다. 서브도메인을 쓸 수 있다면 서브도메인을 쓰세요.

## 파일 권한

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

쓰기가 필요한 디렉터리: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. 릴리스 패키지에서 풀린 파일은 종종 666입니다. 서비스 시작 전에 모두 644로 통일하세요.

## 패널의 흔한 차단

- **`.user.ini`가 `chattr +i`**로 잠겨 있음: `rsync --delete`가 23번 오류를 보고하므로 배포 때 제외하세요.
- **민감 파일 규칙이 끝자리 기준으로 차단**: `/license`, `/w/changelog` 같은 주소가 규칙에 걸릴 수 있습니다. 페이지에는 내용이 있지만 상태 코드가 404입니다. 허용은 사이트의 extension conf에 작성합니다.
- **패널이 vhost를 덮어씀**: 패널에서 사이트 설정을 바꾼 뒤에는 `grep`으로 위의 구간들이 여전히 있는지 확인하세요.

## 체크리스트

- [ ] root가 `public/`을 가리킴
- [ ] `try_files`에 `$uri/` 포함
- [ ] `/plugin-assets/`와 `/.well-known/` 통과
- [ ] CDN이 실제 IP 전달
- [ ] HTML은 캐시 안 함, 정적 리소스에 `?v=`
- [ ] `base_url` / `webauthn_origin` 실제 주소와 일치
- [ ] 파일 소유자 `www:www`, 파일 644, 디렉터리 755
