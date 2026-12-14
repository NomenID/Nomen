# config/email-policy.php

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください — 手で直しても上書きされます。
>
> 出典: `config/email-policy.php`

メールドメインのブラックリスト。登録とメール変更のときにここで遮断し、遮断されたリクエストはすべて同じ文面を返します。ドメインごとに理由を分けないのは、分けて言えば「あと1ドメインで通る」と相手に教えることになるからです。

全11項目。

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## その他

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `blocked_domains` | — | 空配列 | Add extra blocked domains here; the message stays the same. |
