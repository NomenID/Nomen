<h1>NomenCode 3.7</h1>

NomenCode'un PHP uygulaması çekirdekle (core) birlikte dağıtılır ve ayrıca kurulamaz; C ayrıştırıcısı isteğe bağlı bir daemon veya çalıştırılabilir dosyadır. Çekirdek yalnızca aşağıdaki yerel biçimleri `{}` / `::` anlar; Markdown uyumluluğu Pages eklentisi tarafından sağlanır ve HTML, beyaz liste filtresinden geçtikten sonra doğrudan yazılabilir. 2.0 şablon genişletme ve yerel tabloları ekledi; 3.0 güvenli HTML'i ekledi. Ayrıştırma varsayılan olarak PHP tarafından yapılır ve site sahipleri daha hızlı C ayrıştırıcısına geçmek için NomenCode daemon'unu veya çalıştırılabilir dosyasını da kurabilir. 3.7: çözülemeyen bağlantılar hedefi `?nc-redlink=1` işaretiyle href olarak korur, `@redirect` varsayılanı 301'dir ve bilinmeyen etiketler ile işlevler uyarı verir; dil katmanları <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> içinde, tam farklar <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a> içindedir.

## Satır içi

| Yazım | Sonuç |
| --- | --- |
| `{b}kalın{/b}` | **kalın** |
| `{i}italik{/i}` | *italik* |
| `{u}altı çizili{/u}` | <u>altı çizili</u> |
| `{s}üstü çizili{/s}` | ~~üstü çizili~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | alt simge / üst simge |
| `{mark}vurgulu{/mark}` | <mark>vurgulu</mark> |
| `{small}küçük metin{/small}` | <small>küçük metin</small> |
| `{link:/w/start\|Başlat}` | [Başlat](/w/start) |
| `{url:https://example.com\|Web sitesi}` | [Web sitesi](https://example.com) |
| `{img:https://example.com/a.png\|Çizim}` | ![Çizim](https://example.com/a.png) |
| `{br}` | Satır sonu |

- Etiketler iç içe yerleştirilebilir: `{b}kalın içinde {i}italik{/i}{/b}`. - Kayıtlı olmayan `{...}` olduğu gibi gösterilir; hata üretmez ve çalıştırılmaz. - Değişmez (literal) bir `{b}` göstermek için süslü parantezlerin önüne ters bölü işareti koyun; `::code` bloklarının içindeki içerik ayrıştırılmaz. - Bağlantı hedefleri `plugin:slug`, `/yol`, `#çapa` ve `?sorgu` destekler; diğer hedefler `nomencode.link` kancası tarafından çözülür ve çözülemeyenler kırmızı bağlantı olarak gösterilir.

## Bloklar

Yerel blok düzeyindeki yapıların tümü `::` ile başlar:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Listenin iç içe yerleşme düzeyi `*` / `#` sayısına göre belirlenir. - Kod bloğu üç bölüm halinde yazılır: `::code php`, içerik ve `::end`; içerikteki NomenCode etiketleri ayrıştırılmaz.

## Tablolar

Tablo `::table` ve `::end` ile sarılır, satırlar `|` ile ayrılır. İlk satır başlıktır; ikinci satır bir hizalama satırı olabilir: `:---` sola hizalar, `---:` sağa hizalar, `:---:` ortalar. Hizalama satırları sayfada gösterilmez.

| Anahtar | Açıklama |
| :--- | ---: |
| `engine` | Ayrıştırıcı uygulaması |
| `html` | HTML'e izin verilip verilmediği (`::html` ve çıplak etiketler) |

- Hücre içindeki bir `{link:...|...}` veya kod etiketi içindeki `|` sütunu bölmez. - Değişmez bir dikey çizgi için önüne ters bölü işareti koyun; tablo ayrıştırıcısı onu dikey çizgi olarak geri getirir. - Tablo satırları bir `::table` bloğunun içine yazılmalıdır; böyle bir bloğun dışında `|` ile başlayan bir satır yine normal bir paragraftır.

## Güvenli HTML

HTML doğrudan içeriğe yazılabilir; çıktıdan önce beyaz listeden geçer. Kendi satırındaki bir blok düzeyi etiketi bir HTML bloğu sayılır:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Satır içi etiketler her zamanki gibi metne gömülür; şablon içerikleri de aynıdır:

```text
温度 <b>26°C</b>，适合出门。
```

Ayrıca bir yapıyı `::html` ve `::end` ile açıkça sarabilirsiniz; bu, içinde boş satırlar olduğunda veya açıklık istediğinizde uygundur:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Korunan etiketler şunları içerir: paragraflar, başlıklar, listeler, tablolar, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` ve `time`. - `script`, `style`, `iframe`, `object`, form kontrolleri, SVG ve MathML atılır; olay öznitelikleri (`onclick` gibi) ve `javascript:` / `data:` adresleri de korunmaz. - Satır içi stiller yalnızca renk, kenarlık, boşluk, genişlik/yükseklik ve hizalama gibi özelliklere izin verir; `url()` veya `expression` taşıyan değerler atılır. - Çıplak bir HTML bloğu boş satıra kadar sürer; `pre` `</pre>` kadar, yorumlar `-->` kadar. İçerikleri olduğu gibi beyaz listeye verilir ve artık Markdown veya NomenCode olarak ayrıştırılmaz. - Bir site, `config/nomencode.php` içinde `html` öğesini `false` yaparak HTML'i kapatabilir; kapalıyken `::html` ve çıplak etiketler kod olarak gösterilir. - Etiketlerin, özniteliklerin, değerlerin ve örneklerin tam listesi [NomenCode HTML belgelerinde](https://nomenid.org/w/nomencode/html) yer alır. - Komut satırı C ayrıştırıcısı aynı beyaz liste filtresini uygular; kendi yazdığınız yerel dosyaları işlerken `--allow-html` ekleyin ki `::html` içeriği olduğu gibi çıktı verilsin. Nomen C motorunu kullandığında, HTML içeren içerikler yine PHP tarafından filtrelenir; böylece çıktı Pages sayfalarıyla tutarlı kalır.

## Yönergeler

Kontrol satırları hâlâ NomenCode'un yerel bir parçasıdır:

```text
@redirect|target=/w/start
```

`@redirect` çekirdeğin yerleşik bir yönergesidir. Kendi satırına yazılır ve bu adresin nasıl sunulacağına içerikte iz bırakmadan karar verir. Hedef, `target=` veya ilk konumsal bağımsız değişken olarak yazılabilir; durum kodu şu biçimleri kabul eder:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Durum kodu yazılmadığında `config/nomencode.php` içindeki `redirect_status` kullanılır; varsayılanı 301'dir. Pages sayfaları, normalleştirilmiş hedefi ve durumu almak için `NomenCode::redirect()` kullanır; geçersiz bir hedef yazılmamış gibi ele alınır ve önceki sayfalardaki `way=temporary` hâlâ tanınır.

İçerikle karıştırılabilecek yönergeler `@` taşımalıdır. Belirsiz olmayan yönergeler, çıplak yazma etkinleştirilerek kaydedilebilir:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Çıplak yazma yalnızca açıkça kaydedilmiş adlar için geçerlidir; `redirect` gibi yönergeler `@` öğesini korur.

## Şablonlar

Şablonlar çift süslü parantezle çağrılır; bağımsız değişkenler `|` ile ayrılır ve `键=值` veya konumsal bağımsız değişken olarak yazılabilir:

```text
{{Notice|type=warning|正文}}
```

Şablon içeriğinde `{{{name}}}` çağrı bağımsız değişkenini okur ve `{{{name|默认值}}}` hiçbir şey iletilmediğinde varsayılan değeri kullanır:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Şablon içeriği `nomencode.template` kancası tarafından sağlanır; çekirdeğin kendisi dosya okumaz ve hiçbir şey çalıştırmaz. - Pages eklentisi, `templates/` altındaki yayınlanmış sayfaları şablon olarak kabul eder: `{{Notice}}`, `templates/notice` sayfasını okur. - Şablonlar başka şablonları çağırabilir; derinlik 1–32 (varsayılan 16), giriş ve çıkış 1 MiB ile sınırlıdır, en fazla 512 genişletmeye izin verilir ve toplam genişletme bütçesi 4 MiB'dir; bunun ötesinde orijinal metin korunur ve bir günlük kaydı yazılır. - Şablon bağımsız değişkenleri genişletme sırasında değerlendirilir; bir şablonda yazılan `@redirect` gibi yönergeler de önce üretilir, sonra ayrıştırılır. - `{{{name}}}` yalnızca bir şablon içeriğinde anlamlıdır; normal içerikte değişmez olarak kalır.

## Pages'te tam sayfa kullanma

Sayfalar Markdown veya NomenCode ile yazılabilir; Pages biçimi içerikten algılar. Tek başına bir satırdaki `@nomencode` bir bildirimdir ve sayfanın tamamı NomenCode ile işlenir; başlıklar otomatik olarak çapa alır ve sağdaki içindekiler tablosu da onu izler. Bildirim yoksa içerikte ilk karşılaşılan Markdown veya NomenCode özelliği belirler. Şablonlar yine `templates/` konumundan alınır.

## Ayrıştırıcı

Ayrıştırma varsayılan olarak PHP kullanır ve kurulumdan hemen sonra çalışır. **Ayrıca bir C ayrıştırıcısı kurmanız önerilir**: aynı sözdizimiyle ayrıştırma ve işleme çok daha hızlıdır, en çok tüm sayfaların NomenCode olduğu belgeleme sitelerinde belirgindir; C kullanılamadığında veya hata verdiğinde, çekirdek o çağrı için PHP'ye geri döner ve sayfa çıktısını etkilemez.

En hızlı yol, `nomencode daemon` öğesini sürekli çalışır durumda tutmaktır: işlem canlıyken ve yapılandırma önceden okunmuşken, tek bir işleme yalnızca tek bir yerel gidiş-dönüştür. Onu systemd gibi bir hizmet yöneticisine verin ve Nomen'in bir Unix socket'ine bağlanmasını sağlayın:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Daemon yoksa her seferinde bir `nomencode` alt işlemi de başlatabilirsiniz:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Windows'ta veya daemon başka bir makinede çalışıyorsa `endpoint` ile `host:port` kullanın; `socket` önceliklidir. `engine` değeri `auto` olduğunda, `socket` / `endpoint` / `binary` öğelerinden herhangi birinin bulunması C'yi etkinleştirir.

- Sürüm sayfası geçerli uygulamayı gösterir: PHP sürümü dil sürümünü bildirir, örn. `3.7 (PHP Edition)`; C sürümü sürümü doğrudan daemon'dan veya ikili dosyadan okur, örn. `3.7 (C Edition)`, değişiklikleri izler ve sonuç bir gün önbelleğe alınır. - Daemon'a bağlanılamazsa veya status 1 (içerikte ayrıştırma hatası) döndürürse, o çağrı `binary` öğesine geçer; o da başarısız olursa PHP'ye geri döner. - `open_basedir` öğesini site diziniyle sınırlayan BaoTa panelleri gibi ana bilgisayarlarda, socket içeren dizini veya ikili dosya dizinini izin verilen listeye ekleyin; aksi halde çekirdek dosyaları göremez ve her şeyi PHP olarak ele alır. - C işlemi yalnızca ayrıştırma ve işleme için kullanılır; şablonlar, bağlantı çözümleme ve önbellekleme PHP'nin sorumluluğunda kalır. - Bir eklenti etiket veya işlev kaydettiğinde Nomen otomatik olarak PHP kullanır; çünkü C işlemi PHP geri çağrılarını çalıştıramaz. - Çıplak HTML ve `::html` blokları her zaman PHP tarafından ele alınır; böylece beyaz liste filtresinin uygulanması garanti edilir. - Hem daemon hem de alt işlemler `--safe` ile çalışır: site yapılandırması okunmaz, dosya şablonları genişletilmez ve Module çalıştırılmaz. - Çekirdek Module sağlamaz. Module gerektiren siteler NomenCode komut satırını kendileri kullanır ve yapılandırmalarına `"modules_enabled": true` yazar veya çalışma zamanında `--allow-modules` ekler; ikisi de yoksa Module başlamaz.

## Eklenti uzantıları

### Manifestte bildirme

Bir eklenti, çekirdeği değiştirmeden doğrudan `plugin.json` içinde kaydolabilir:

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

Eklenti etkinleştirilip otomatik yükleyicisi bağlandıktan sonra çekirdek bunları kaydeder. Etiket geri çağrıları `($inner, $context)`, işlev geri çağrıları `($args, $context)` biçimindedir; bağımsız değişkensiz bir işlev `{references}` veya `{references:}` olarak yazılabilir. Alan açıklamaları [manifest alanlarında](/w/local-docs/plugin-dev/manifest#nomencode) yer alır.

### Bir Cite örneği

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

İçeriğe `{ref}来源一{/ref}`, sonuna `{references}` yazın. Durum taşıyan etiketler `nomencode.render.cache.ttl` öğesinden `0` döndürmeli veya sayfayı / isteği `context` ve önbellek anahtarına koymalıdır; aksi halde ikinci işleme doğrudan önbelleği kullanır ve referans listesi hiç güncellenmez.

### Etiket kaydetme

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Kullanım: `{badge}新{/badge}`.

- Dize döndürme: düz metin olarak kaçışlandıktan sonra çıktı verilir. - `['html' => '...']` döndürme: olduğu gibi çıktı verilir; kaçışlamadan eklenti sorumludur. - Etiket adları yalnızca küçük harfler, rakamlar ve kısa çizgiler içerebilir.

### İşlev kaydetme

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Kullanım: `{upper:abc}`. Bağımsız değişkenler `|` ile bölünür ve çevresindeki boşluklar kırpılır.

### Kancalar

| Kanca | Amaç |
| --- | --- |
| `nomencode.link` | Dahili bağlantı hedefini URL'ye çözer; `null` döndürmek çözülemediği anlamına gelir |
| `nomencode.template` | Şablon içeriğini sağlar; bağımsız değişkenler şablon adı ve bağlamdır, `null` döndürmek şablonun var olmadığı anlamına gelir |
| `nomencode.template.signature` | Şablon içerik sürümü; değiştiğinde eski ayrıştırma / işleme önbellekleri geçersiz olur |
| `nomencode.tags` | Etiket tablosunu tamamlar, `name => callable` döndürür |
| `nomencode.functions` | İşlev tablosunu tamamlar, `name => callable` döndürür |
| `nomencode.render` | Tüm HTML çıktılanmadan önce sonucu değiştirir |
| `nomencode.render.cache.ttl` / `.key` | İşleme önbelleği; `0` döndürmek onu devre dışı bırakır ve anahtar, çıktıyı etkileyen bağlamı içermelidir |
| `nomencode.link.cache.ttl` / `.key` | Bağlantı çözümleme önbelleği, kurallar yukarıdakiyle aynıdır |
| `nomencode.parse` | Yönerge ayrıştırma sonucunu üretildikten sonra yeniden yazar |
| `nomencode.directives` | `@` yönerge tablosunu tamamlar |

## Güvenlik

- Yerel etiketlerin, işlevlerin ve bağlantıların çıktısı varsayılan olarak kaçışlanır; yalnızca bir eklenti açıkça `['html' => ...]` döndürdüğünde olduğu gibi çıktı verilir. - Dış bağlantılar yalnızca `http` / `https` / `mailto` ve siteye göreli adreslere izin verir; `javascript:` ve `data:` hiçbir zaman bağlantı olmaz. - Kayıtlı olmayan `{...}` ve HTML etiketleri metin olarak ele alınır; HTML yalnızca `::html` üzerinden girer ve beyaz listeden geçer.

## Önbellekleme

- Yönerge ayrıştırma ve şablon genişletme sonuçları içerik karmasına göre önbelleğe alınır, varsayılan olarak bir saat; şablon sürümü önbellek anahtarına girer. - İşleme sonuçları ve bağlantı çözümleme ayrı ayrı önbelleğe alınır, varsayılan olarak bir saat; bağlam önbellek anahtarına girer. - Etiketleriniz kullanıcı / istek başına farklı içerik döndürüyorsa, `nomencode.render.cache.ttl` öğesinden `0` döndürün veya kendi bağlamınızı `nomencode.render.cache.key` öğesine ekleyin.
