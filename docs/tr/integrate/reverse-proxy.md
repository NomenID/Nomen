<h1>Ters Proxy ve CDN</h1>

nginx + Cloudflare arkasına koymak en yaygın kurulum biçimidir. Bu sayfa, "mutlaka birlikte yapılandırılması gereken yerler" ile "ters giden bir şey olunca nereye bakılacağı" hakkındadır.

## root, public'i göstermeli

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**`root` mutlaka `public/`** olmalı, proje kökü değil. Proje kökünde `config/`, `docs/` ve `data/` vardır; yanlış gösterirseniz sitenin tüm şifreleri ve yapılandırması indirilebilir hâle gelir.

## Sahte statik URL'ler

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- `try_files` eksikse: yalnızca ana sayfa açılır, `/login` tamamen 404 verir.
- `$uri/` eksikse: dizin biçimindeki adresler (`/w/`) 404 verir.
- BaoTa: Site Ayarları → Sahte statik URL'ler, bu kodu yapıştırın.

Sahte statik kullanmayan siteler, `config/installed.php` içindeki `app.pretty_urls` değerini `false` yapıp `index.php?page=` kullanır.

## Geçilmesi zorunlu iki yol

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: birçok panelin vhost'unda hazır `location ~ .*\.(js|css)?$` kuralı bulunur; PHP'den önce davranıp diskte `/plugin-assets/xxx/portal.css` arar, bulamazsa 404 verir. Belirti şudur: "sayfa açılıyor ama eklentilerin stil ve betikleri tamamen kayıp". `^~` önek eşleşmesi normal ifadeden önceliklidir ve isteğin mutlaka PHP'ye gitmesini sağlar.

**`/.well-known/`**: OIDC keşif belgesidir. Geçilmezse belirti şudur: "keşif belgesi 404 verir, diğer OAuth uç noktaları normaldir" — entegre olan taraf ilk adımda takılır ve sanki OIDC uygulanmamış gibi görünür.

## Gerçek IP

Oturumlar, hız sınırlama ve oturum açma koruması IP üzerinden hesaplanır. Önünde CDN varken PHP yalnızca CDN'nin IP'sini görür; bu da tüm sitenin tek bir hız sınırlama kovasını paylaşması demektir.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Yapılandırmayı bitirdikten sonra günlükte bir kaydı örnekleyin ve ziyaretçi IP'sinin kaydedildiğini doğrulayın. **`X-Forwarded-For` başlığının ilk bölümüne güvenmeyin**; onu istemci istediği gibi yazabilir. Cloudflare gerçek IP'yi `CF-Connecting-IP` içine koyar.

Hız sınırlamayla ilgili tuzak: `login_ip_hard_limit` dakikada 20 istektir. CDN gerçek IP'yi iletmediğinde aynı ofisteki herkes aynı anda oturum açarsa sınır tetiklenebilir.

## Önbellek

| İçerik | Önbelleğe alınmalı mı? |
| --- | --- |
| HTML sayfaları | Alınmamalı (dinamik, oturum durumu taşır) |
| `/css/*` `/js/*` `/assets/*` | Alınmalı, sürüm `?v=` ile değiştirilir |
| `/plugin-assets/*` | Alınmalı, sürüm dosya değişiklik zamanıdır |
| `/.well-known/*` | Kısa süreli önbellek (5 dakika) yeterli |
| `/oauth/*` `/api/*` | Asla önbelleğe alınmamalı |

Cloudflare varsayılan olarak uzantısı statik kaynak gibi görünen yanıtları önbelleğe alır. **Bir adresin önbellekten mi yoksa kaynağa dönüşten mi geldiğini anlamak**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` bir hata değildir; bu isteğin önbelleğe girmediği ve kaynağa döndüğü anlamına gelir. `DYNAMIC` ise dinamik içeriğin önbelleğe alınmadığıdır.

**404'ler de önbelleğe alınabilir** (kaynak 404 yanıtını `Cache-Control` ile gönderdiğinde). Düzelttikten sonra eski adres hâlâ 404 veriyorsa önce `cf-cache-status`'a bakın. Bu durumu aşmanın yolu `?v=` değerini değiştirip URL'yi farklılaştırmaktır.

Statik kaynak `Set-Cookie` taşıyorsa (bazı WAF'lar ekler) CF önbelleğe almaz; bu panel WAF'ının davranışıdır, Nomen'in sorunu değil.

## HTTPS

- Sitenin tamamı HTTPS olmalı, HTTP 301 ile yönlendirilmeli. `base_url` alanına `https://` yazın.
- `webauthn_origin` tarayıcının adres çubuğuyla birebir aynı olmalı, yoksa biyometrik kayıt başarısız olur (`SecurityError`).
- OAuth `redirect_uri` değeri de https olmalı (`localhost` hariç).

## Alt yol (subpath) kurulumu

**Önerilmez** ama çalışır:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Ayrıca `config/brand.php` içindeki `base_url` değerine `/nomen` eklemek gerekir; yoksa üretilen bağlantılar, canonical ve OAuth geri çağırmaları kök yola işaret eder. Pek çok yer mutlak yolları birleştirir; alt yol kullanımında bir yeri atlamak kolaydır; alt alan adı kullanabiliyorsanız alt alan adı kullanın.

## Dosya izinleri

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Yazılabilir olması gereken dizinler: `data/`, `public/assets/{avatars,recovery,develops}/` ve `public/assets/skins/`. Yayın paketinden çıkan dosyalar genelde 666 olur; yayına almadan önce hepsini 644'e çevirin.

## Panelin yaygın engellemeleri

- **`.user.ini` dosyası `chattr +i` ile kilitliyse**: `rsync --delete` 23 numaralı hatayı verir; dağıtımda bu dosyayı hariç tutun.
- **Hassas dosya kuralları sona göre engeller**: `/license`, `/w/changelog` gibi adresler kurallara takılabilir; sayfada içerik vardır ama durum kodu 404 olur. İstisna, sitenin extension conf dosyasına yazılır.
- **Panel vhost'u yeniden yazar**: panelde site ayarlarını değiştirdikten sonra `grep` ile yukarıdaki bölümlerin hâlâ var olduğunu kontrol edin.

## Kontrol listesi

- [ ] root, `public/` yolunu gösteriyor
- [ ] `try_files` içinde `$uri/` var
- [ ] `/plugin-assets/` ve `/.well-known/` geçilebiliyor
- [ ] CDN gerçek IP'yi iletiyor
- [ ] HTML önbelleğe alınmıyor, statik kaynaklar `?v=` taşıyor
- [ ] `base_url` / `webauthn_origin` gerçek adresle aynı
- [ ] Dosya sahibi `www:www`, dosyalar 644, dizinler 755
