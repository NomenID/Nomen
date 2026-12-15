<h1>İzin modeli</h1>

Nomen'de «kim neyi yapabilir» bir **gruplar + yetenekler** sistemidir: belirleme yalnızca yeteneği sorar, rolü sormaz. Bunları karıştıran biri kolayca «giriş yapmak görmeye yeter» ya da «eklentiler yönetim sayfalarına istediği gibi dokunabilir» sanır.

Üç referans sisteminden birer nokta alındı: yetenek belirleme WordPress'ten (`current_user_can`), grup birleştirme MediaWiki'den (`$wgGroupPermissions`) ve eklenti bildirimi Flarum'dan (uzantı ability'sini kendisi kaydeder).

## Üç katmanlı yapı

| Katman | Nerede durur | Kim değiştirir |
| --- | --- | --- |
| Yetenek ability | kodda kayıtlı, örn. `users.manage` | çekirdek ve eklentiler |
| Grup group | Yerleşik gruplar `config/permissions.php` içinde bildirilir, yönetim panelinde oluşturulan gruplar `permission_groups` içinde saklanır; kural geçersiz kılmaları `group_rules` tablosuna yazılır | Site sahibi |
| Kullanıcının grupları | `user_groups` tablosu | yönetim panelindeki kullanıcı ayrıntı sayfası / CLI |

Bir kullanıcı aynı anda birden çok grupta olabilir; yetenekler birleşir. Varsayılan gruplar `config/permissions.php` içindedir:

- `*`: örtük grup, tüm istekte bulunanlar (giriş yapmayanlar dahil). Buraya hassas yetenekler koymayın.
- `user`: örtük grup; giriş yapmış ve durumu normal olan her hesap otomatik olarak içindedir.
- `administrator`: yöneticiler, varsayılan olarak `*` (eklentilerin ileride kaydedecekleri dahil tüm yetenekler).

`users.role` hâlâ var, ama yalnızca uyumluluk anlık görüntüsü olarak: belirleme gruplara dayanır; migrasyon çalıştırılmamış eski veritabanlarında `role = 'admin'`, `administrator` grubunda sayılır. `user:promote` / `user:demote` ve yönetim panelindeki «Yönetici verme» iki tarafı birden değiştirir.

## Belirleme

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // herhangi birinin geçmesi yeterlidir
```

Kurallar sırasıyla şöyledir:

1. Kullanıcının tüm grupları birleştirilir; **herhangi bir grup yeteneği açıkça reddederse reddedilir**, aksi hâlde herhangi bir grup izin verirse geçer.
1. Hiçbir grup bu yetenekten söz etmiyor → varsayılan red.
1. Checker kayıtlı yetenekler, grup belirlemesini geçtikten sonra checker'dan da geçer («bu kayıt benim mi?»).
1. `gate.check` filtre hook'u eklentilere son bir oy verir.

Belirleme sonucu istek başına önbelleğe alınır, oturuma girmez: **grup veya kural değişikliği mevcut oturumda anında geçerli olur**, yeniden giriş gerekmez.

## Görüntüleme ve gizlilik

Görüntüleme de bir izindir; okuma ve yazma ayrıdır:

| Yetenek | Ne görür / ne yapabilir |
| --- | --- |
| `users.view` | Kullanıcı listesi ve temel bilgiler |
| `users.view.private` | E-posta, doğum günü, ülke/bölge, cinsiyet, giriş / etkinlik IP'si; ayrıca giriş yöntemleri, yetkili uygulamalar, kurtarma kayıtları ve aile ilişkileri |
| `users.manage` | Hesap oluşturma, etkinleştirme/devre dışı bırakma, parola sıfırlama, teslimat anahtarı, iki adımlı doğrulama politikası |
| `users.groups` | Kullanıcının gruplarını ve administrator kimliğini değiştirme |
| `permissions.manage` | İzin ızgarasını ve özel grupları görüntüleme ve değiştirme |

Kullanıcı listesi ve ayrıntıları `users.view`, `users.manage` veya `users.groups` yeteneklerinden birini gerektirir; `users.view.private` yoksa sunucu gizlilik alanlarını doğrudan çıkarır ve e-posta araması da kullanılamaz. Günlükler yine ayrı olarak `logs.view` gerektirir; genel bakıştaki günlükler, çevrimiçi kullanıcılar, site sağlığı, Redis ve istatistik kartları da kendi yeteneklerine göre gösterilir.

## Rota middleware'i

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Ara yazılımı olmayan rotalar herkese açıktır ve anonim olarak erişilebilir. Ara yazılım adı yanlış yazılırsa 500 verir, varsayılan olarak geçirmez. `can:pages.view|pages.manage` yeteneklerden herhangi birinin geçmesinin yeterli olduğu anlamına gelir.

Yönetim panelinin kendi API'leri yeteneğe göre ayrıldı: kullanıcı listesi ve ayrıntıları `users.view`, `users.manage` veya `users.groups` gerektirir; günlükler sayfası `logs.view`, ayarlar sayfası `settings.manage`, izinler sayfası `permissions.manage` gerektirir… `/admin` kabuğu yalnızca `admin.access` ister. `administrator` grubu `*` olduğundan yöneticiler eskisiyle aynı şeyleri görür.

## Site API'si

`Api::action/list/meta/prop` işlevinin üçüncü parametresi:

| access | kim |
| --- | --- |
| `public` | anonim okunabilir |
| `admin` | `admin.access`: yönetici oturumu veya bir **yöneticinin** OAuth Bearer token'ı |
| yetenek adı, örn. `users.manage` | oturum veya token kullanıcısı bu yeteneğe sahiptir |

access adı yanlış yazılırsa 500 döner, asla varsayılan geçiş olmaz.

## OAuth / OIDC kapsamları

| scope | ne verir |
| --- | --- |
| `openid` | `sub` (uygulama düzeyinde kimlik) |
| `profile` | görünen ad, avatar |
| `email` | doğrulanmış e-posta |

**Kapsam uygulamanın görmesi içindir, kullanıcının göreceği bir izin değildir**; bu yetenek sisteminden bağımsız (ortogonal) bir boyuttur. Onay sayfasında kullanıcı tam olarak bu öğeleri görür; «kullanıcı parolasını değiştirebilir mi» gibi şeyler kapsamın konusu değildir.

`sub` uygulama başına üretilir (`user_app_subjects`), yani aynı kullanıcı farklı uygulamalarda farklı bir kimliktir — uygulamalar bununla hesapları birbirine bağlayamaz.

## Eklentiler: yetenek bildirin, yöneticileri kendiniz yargılamayın

Eklentiler kendi yeteneklerini kaydeder (`boot()` içinde çağrılır):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

«Yalnızca kendi içeriğinizle işlem yapmak» için hazır `Permissions::owns()` kullanın, closure yazmayın. Kaynağın yazarını alana göre karşılaştırır ve yönetim hakkı olanları da geçirebilir:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

İkinci parametreye bir yönetim yeteneği adı konduğunda, sahibi başkalarının içeriğini de düzenleyebilir; boş bırakılırsa yalnızca yazarın kendisi kabul edilir. `owns()` hem dizileri hem nesneleri kabul eder.

Sonra:

```php
Gate::can('pages.edit', $page)
```

Bu sütun yönetim panelinin «İzinler» sayfasında otomatik görünür; site yöneticisi hangi gruba verirse o grup kullanabilir — **eklenti çekirdeği değiştirmek zorunda değildir, yönetim panelinde anahtar eklemesi de gerekmez**.

Eklentiler kendi kaynaklarının aidiyetini yine kendileri doğrulamalıdır. `Gate` «bu tür şeylere dokunabilir miyim» yanıtını verir, «bu kayıt senin mi» değil — ikincisi ya checker ile ya da sorguda `WHERE user_id = :me` ile yapılır:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Yetki aşımının en yaygın yazım şekli** önce id'yi alıp aidiyeti doğrulamadan silmektir. Yukarıdaki kodun anahtarı `$row['user_id'] !== $userId` satırıdır.

Eklentilerin izin sistemine bağlanma giriş noktaları:

- Yönetim sayfası `ability` değerini belirtir (manifest dosyasında `adminPages.<slug>.ability` veya `Admin::page()['ability']`); menüler, API rotaları ve denetleyiciler buna göre engellenir.
- Özel sayfaların `access` değerine `can:bookmarks.manage` (veya `can:a|b`) yazılabilir; oturum açma ve yönetici denetimini kendiniz yazmanız gerekmez.
- Kodda «herhangi bir yetenek» için `Gate::canAny()` / `Gate::userCanAny()`, işlem sınırları için `Permissions::canManageTarget()` / `canGrantGroup()` kullanın.
- `gate.groups` filtre kancası, değerlendirmeden önce kullanıcıya grup ekler/çıkarır (SSO eşlemesi, harici dizinler); `permissions.changed` kural, rol, özel grup ve üyelik değişikliklerinden sonra tetiklenir; önbelleği temizlemek veya harici sistemlerle eşitlemek için kullanılır.
- Özel gruplar ve kurallar yönetim API'leriyle veya `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` çağrılarıyla yönetilebilir (geçerli işlemi yapanın id'sini geçirin; doğrulama yönetim paneliyle aynıdır).

## Önceden tanımlı roller

Site yöneticisinin yetenekleri tek tek işaretlemesi gerekmez. `config/permissions.php` içindeki `roles` bölümü sık kullanılan kombinasyonlara ad verir (örn. `moderator` = kullanıcı yönetimi + kurtarma incelemesi + log görme); yönetim panelinin «İzinler» sayfasında grup + rol seçip tek tıkla uygulanır.

Uygulama, rolün yeteneklerini tek tek o grubun allow kuralları olarak yazar; **yalnızca ekler, asla silmez** — uyguladıktan sonra tek bir madde yine ayrıca değiştirilebilir. Tabloyla aynı doğrulamadan geçer: örtük gruplar ve superadmin grubu geçerli değildir, korumalı yetenekler vermek için hâlâ sudo gerekir. Rol tanımını değiştirmek yalnızca sonraki uygulamaları etkiler, önceden uygulanmış grupları geriye dönük değiştirmez.

## Özel gruplar

Yönetim panelindeki «İzinler» sayfasında özel gruplar oluşturulabilir, yeniden adlandırılabilir ve silinebilir (`permission_groups` içinde saklanır); yerleşik gruplar hâlâ yapılandırmada tanımlanır. Yalnızca boş gruplar silinebilir; yerleşik gruplar ve `superadmin` silinemez; kurallar her zamanki gibi `group_rules` tablosuna yazılır.

## Yetki devri sınırları

Yönetici, doğal olarak izin yöneticisi değildir; her işlem hem yeteneğin hem de kapsamın aynı anda sağlanmasını gerektirir:

- İzin ızgarasını değiştirmek `permissions.manage` gerektirir. Yalnızca hâlihazırda sahip olduğunuz yetenekleri verebilirsiniz (joker karakterler kayıtlı yeteneklere açılıp tek tek denetlenir); kendi grubunuzun dışındaki yeteneklerin kurallarını değiştiremezsiniz; korumalı yetenekler yine yalnızca `sudo.access` kabul eder.
- Grup değiştirmek `users.groups` gerektirir. Yalnızca kendi kapsayabildiğiniz grupları ekleyebilirsiniz; sizden daha yüksek yetenekli hesapları değiştiremezsiniz (süper yöneticiler hariç) ve kendi grubunuzu değiştiremezsiniz; son root kaldırılamaz.
- Değiştirilen hedef hesap (parola sıfırlama, iki adımlı doğrulama politikası, devre dışı bırakma vb.) işlemi yapanın izinlerinden yüksek olamaz; yöneticileri silmek yine `users.delete.any` gerektirir.

## Kullanıcı ne görür

«Ayarlar → Neler yapabilirim» bölümünde kullanıcı, gruplarına göre aldığı yetenek listesini görür ve hesabının bu sitede neler yapabileceğini bilir. Aidiyet belirlemesi olan yetenekler «yalnızca kendi içeriğin» olarak işaretlenir, ayrıntılar açılmaz; korumalı yetenekler gösterilmez.

## Komut satırı

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

Yönetim panelindeki tablo, `administrator` grubunu «hiçbir şeye izin yok» yapmaya izin verir — site yöneticisinin özgürlüğü budur. Gerçekten kilitlenirseniz son komutla kurtulun.

## Aileler ve reşit olmayanlar

`guardians` özelliği açıldığında **ilişkiler** katmanı eklenir; bu bir yetenek değildir:

- Reşit olmayan hesaplar bir aile grubuna aittir; veliler çocuğun bilgilerinin bir kısmını görebilir ve çocuk adına onay verebilir.
- Çocuğun hesabının kendi doğrulama e-postası yoksa, velinin onayı (`consent_at`) da doğrulama kapısından geçmiş sayılır.
- Bu ilişkiler `family_members` içinde durur; `FamilyHelper` içinde hazır kontrol işlevleri vardır.

Eklentide «yalnızca velilerin görebildiği» bir şey için `FamilyHelper` kullanın; ilişkileri belirlemek için kendi SQL'inizi yazmayın.

## Bu değildir

- **Hook'lar izin değildir**. `false` döndüren bir `run` hook'u sonraki callback'leri kesebilir, ama «bu kişi giriş yapabilir mi» belirlemesinde kullanılamaz.
- **Temalar izin değildir**. Tema yalnızca görünümü belirler; şablondaki verileri kontrolör verir; tema bir düğmeyi gizleyebilir ama uç noktayı gizleyemez.
- **Menü gizlemek izin değildir**. `menu => false` yalnızca yan çubukta göstermez; adres yine erişilebilirdir; engellemek için middleware veya `access` gerekir.
- **`users.role` bir izin kaynağı değildir**. Uyumluluk anlık görüntüsüdür; belirleme gruplara bakar; ikisi uyuşmazsa grupların ve `role`'un birleşimi geçerlidir.

## Kontrol listesi

- [ ] Veri değiştiren her rotada `auth` (veya daha katısı) vardır
- [ ] Her POST `Csrf::verify()` çağırır
- [ ] id ile her veri alma işleminde aidiyet doğrulanır
- [ ] Yönetim uç noktaları middleware kullanır (`can:xxx` / `admin`), fonksiyon içine elle `if (!isAdmin()) return 404;` yazılmaz
- [ ] Gizlilik alanlarını görüntüleme API'si ayrıca `users.view.private` gerektirir; «yönetim paneline girebilen görür» değildir
- [ ] İzin verme işlemleri, işlemi yapanın bu yeteneğe sahip olup olmadığını ve hedef hesabın kendisinden yüksek olup olmadığını denetler; yalnızca menüye veya rol adına bakmaz
- [ ] Eklentinin yeni özellikleri yetenek kaydeder, site yöneticisinin kendisinin ayarlamasına bırakmaz
- [ ] Özel kaynağa yetkisiz erişimde 403 değil 404 döner
