<h1>移动端状态与手机确认登录</h1>

手机客户端要轮询的状态（比如待确认的登录请求）统一走 `GET /api/mobile/status`，插件用 `mobile.status` 钩子补自己的 section。核心只规定外壳，不依赖任何插件。

## 端点

| 端点 | 用途 |
| --- | --- |
| `GET /api/mobile/status` | 汇总移动端状态，插件按 section 返回 |
| `POST /api/mobile/device-token` | 应用服务端用 OAuth 访问令牌给移动 App 换长期设备令牌 |

`/api/mobile/status` 支持两种鉴权：

- `Authorization: Bearer <访问令牌>`：OAuth 访问令牌或设备令牌，必须带 `mobile.status` scope。
- 同源浏览器会话：登录确认页使用；请求里没有 Bearer 时才看会话。

不接受 query 里的 `access_token`。缺少令牌返回 401；有令牌但缺 `mobile.status` 返回 403，并带 `missing_scope: ["mobile.status"]`，客户端据此重新走授权。响应带 `Cache-Control: no-store`， 按令牌 / 会话限流，超限返回 429 并带 `poll_after`。

## 响应

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` 的单位是秒。顶层是空闲建议值（默认 15）；section 有活时给更小的值（比如 pending 非空给 1–2），客户端取所有出现值的最小值。没有待办时插件不输出 section；没有插件挂 `mobile.status` 时也返回 `ok` 和空 `sections`。某个回调抛异常只少它自己的 section；总响应超过 64 KB 时从后往前丢 section 并带 `truncated: true`。

## scope

核心 scope 表里有 `mobile.status`（中等风险）。插件用 `oauth.scopes` 注册自己的 scope； 读取敏感数据的 section 必须用插件自己的 scope 判断 `context.scopes`，不能只靠基础 `mobile.status`——否则以后新装插件，老令牌会自动看到新数据。

## mobile.status 钩子

普通 `Hooks::filter` 里一个回调抛异常会中断整条链；状态聚合用逐回调隔离的写法， 实现上等价于 `Hooks::filterIsolated('mobile.status', [], $context)`：

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` 有 `user_id`、`scopes`（令牌已授予的范围；会话鉴权时是全部 scope）、 `via`（`token` / `session`）、`client_id`、`user_agent`、 `ip`。规则：

- 只读、无副作用、JSON 可序列化；section 的键就是插件 slug。
- 别把写操作塞进状态端点（确认 / 取消仍走插件自己的 POST）。
- 状态端点整体结果不设跨请求缓存。

## 设备令牌

移动 App 登录后通常拿不到能直接调 ID 的 OAuth 访问令牌。应用服务端拿着自己的访问令牌，可以换一张带指定 scope 的长期设备令牌：

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth 访问令牌>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

返回 `token`（同样放在 `Authorization: Bearer` 里用）、`token_type`、 `expires_in`、`scope`。`scope` 不传就沿用父令牌的全部范围；请求的范围只能是父令牌 已经有的，缺了返回 403 + `missing_scope`。有效期由 `config/app.php` 的 `device_token_ttl` 控制（默认 30 天），和普通访问令牌存同一张表，照常可以吊销。

## 轮询纪律

- 只在前台轮询；页面隐藏或 App 进后台就停，回来立即查一次。
- 空闲按顶层 `poll_after`（默认 15 秒），有 pending 时按 section 给的值（通常 1–2 秒）。
- 429 按 `poll_after` / `Retry-After` 退避；请求失败也要退避。
- 没有推送；手机没开页面 / App 就收不到，电脑登录页要保留扫码等其他方式兜底。

## 参考实现

随包的 `device-login` 插件是完整示例：电脑侧 `/device-login/start` 填账号并显示两位数字码； 手机侧 `/device-login/confirm` 或 App 用带 `mobile.status` + `device-login` scope 的令牌轮询，并在 `POST /device-login/approve` / `deny` 确认或取消。
