<h1>GeoIP</h1>

IP から国と場所を調べ、2 か所で使われます: 登録ページの国の事前入力（`country` 機能を有効にする必要あり）と、活動ログでのサインイン場所の表示です。

**依存パッケージとデータベースはリリースパッケージに含まれていません** — 自分でインストールしてください。インストールしていない場合、機能は静かに縮退し、ページは通常どおり動作します。

## 3 つのステップ

```bash
composer require geoip2/geoip2:^3.4

curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

```

プラグインはデフォルトで `enabled` に入っています。mmdb は `data/` に置いてください。**`public/` には置かないでください**。

## 縮退時の動作

| 状況 | 動作 |
| --- | --- |
| プラグインが有効でない | 事前入力なし。ログに「不明な場所」と表示 |
| `geoip2` が未インストール | 同上。`/special/geoip` にライブラリ不足と表示 |
| mmdb が無い / 壊れている | 同上。ログに `[GeoIP]` がある |
| イントラネット / ローカル IP | 「ローカル」または「不明な場所」 |

**登録とサインインには影響しません**。便利な機能がひとつ減るだけです。

## 詳細

依存パッケージのバージョン、mmdb の更新、CDN の背後にある実際の IP、プライバシーに関する注意: [公式プラグイン / GeoIP](plugins/geoip.nomen) を参照してください。
