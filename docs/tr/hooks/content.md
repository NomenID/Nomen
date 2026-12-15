# Hook'lar: İçerik ve Site API'si

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturmanız yeterlidir. Elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu Gruptaki Hook'lar

| Hook | Tür | Parametreler | Zamanlama |
|---|---|---|---|
| `activity.levels` | filter | levels | Etkinlik günlüğü yazılmadan / görüntülenmeden önce; eklenti 「eylem adı => white\|blue\|amber\|red」 ile kendi renklerini ekler |
| `api.request` | filter | params | `/nomen-api` parametreleri (`$_GET` + `$_POST`) birleştirilip tür filtrelemesi yapıldıktan sonra, format / action doğrulamasından önce; parametreler değiştirilebilir veya action'a göre dallara ayrılabilir |
| `api.response` | filter | data | `/nomen-api` normal yanıtı JSON olarak kodlanmadan önce; hata yanıtları (`api.error`) buradan geçmez |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api` siteinfo'su derlendikten sonra |
| `app.shell.props` | filter | props, userId, page | Uygulama alanı SPA kabuğu tam props kümesini (viewer / brand / footerHtml / csrf / locales / page) oluşturduktan sonra; `/api/app/*` ve ilk yükleme bunu paylaşır; `page`, geçerli sayfanın page / data dizisidir. null olmayan dönüş, tüm props'u değiştirir |
| `asset.base_url` | filter | base, kind, config | `Assets::url()` bir varlık türü için temeli belirlerken; `base`, `config/assets.php` ve `asset.kinds` üzerinden hesaplanan önektir (boş dize = siteye göreli yol), `config` yüklenen yapılandırma dizisidir. Temeli geçersiz kılmak için null olmayan bir değer döndürün |
| `asset.deleted` | run | kind, file, context | yerel bir eski dosya gerçekten silindikten sonra; şu anda avatar değişikliğinde tetiklenir, `context` user_id içerir |
| `asset.kinds` | filter | kinds | yüklenen varlık türleri tablosu okunurken; `kinds` tür => sitenin varsayılan öneki eşlemesidir (varsayılan avatars / develops / recovery); eklentiler tür ekleyebilir veya önekini değiştirebilir |
| `asset.stored` | run | kind, file, context | yüklenen bir dosya yazıldıktan sonra; `file` `/assets/<kind>/` yoluna görelidir (kurtarma ekleri `istek kimliği/dosya adı` biçiminde), `context` kaynak bilgisini taşır (avatar için user_id / previous; kurtarma eklerinde request_id / name) |
| `asset.url` | filter | url, kind, path, context | yüklenen bir varlığın URL'si üretilirken (avatar, uygulama / oturum açma simgeleri, hesap kurtarma ekleri); `url` bileştirilmiş nihai adrestir, `kind` `avatars` / `develops` / `recovery` değerlerinden biridir, `path` `/assets/<kind>/` yoluna görelidir, `context` `base` değerini içerir (harici önek, boş dize = siteye göreli). Nihai URL'yi değiştirmek için null olmayan bir değer döndürün |
| `bot.action` | filter | actions | Bu sitenin BotKey eylem listesi derlendikten sonra; eklenti eylem kaydedebilir, değiştirebilir veya kaldırabilir |
| `bot.action.approval` | filter | needs, action, key, input | Bir eylemin onay gerektirip gerektirmediğine karar verilmeden önce; true döndürmek onayı zorunlu kılar, false doğrudan yürütülür (destructive eylemler de doğrudan yürütülür) |
| `bot.approval.decide` | run | approval, approved | Kullanıcı bir BotKey onayını onayladıktan veya reddettikten sonra |
| `bot.approval.ttl` | filter | seconds, key, scope, action | Onay olayı oluşturulurken; geçerlilik süresi ayarlanabilir, çekirdek 60–3600 saniye ile sınırlar |
| `bot.clients` | filter | clients | 「OAuth istemcisi → anahtar düzenlenebilen platformlar」 eşlemesi okunurken; eklenti, site yapılandırmasını değiştirmek zorunda kalmadan kendi istemcilerini ekleyebilir |
| `bot.event` | run | event | BotKey olayı yazıldıktan sonra; `event` ham dizidir (ham anahtar hariç) |
| `bot.key.create` | filter | plan, user, clientId | BotKey oluşturulmadan önce; `plan` name / platforms / expires_at / full_access içerir, eklenti sıkılaştırabilir veya reddetmek için istisna fırlatabilir, değişiklik sonrası çekirdek yeniden doğrular |
| `bot.key.created` | run | key, user | BotKey veritabanına yazıldıktan sonra; `key` veritabanı satırıdır (ham anahtar hariç), eklenti bu adımda bildirim gönderebilir veya senkronize edebilir |
| `bot.key.deleted` | run | key, userId | İptal edilmiş / süresi dolmuş BotKey silindikten sonra; etkinlik günlüğü ve onay kayıtları yine de korunur |
| `bot.key.revoked` | run | key | BotKey iptal edildikten sonra |
| `bot.key.updated` | run | key, before, userId | BotKey'in adı / platformu / izinleri değiştirildikten sonra; `before` değişiklikten önceki publicRow'dur |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | Anahtarın bir kaynak üzerinde işlem yapıp yapamayacağı doğrulanırken; sites dışı kaynak türleri (proje / depo / kanal) bu uzantıyı kullanır |
| `bot.resources` | filter | items, audience, user, meta | Anahtar düzenleme sayfası bir platformun kaynak listesini derlerken; dizi döndürülürse (boş olabilir) eklenti devralır, yalnızca null döndürülürse site yapılandırmasındaki provider kullanılır |
| `bot.scopes` | filter | audiences | BotKey'in audience / scope kataloğu derlendikten sonra; eklenti ekosistem sitelerinin scope'larını ekleyebilir veya label / risk değiştirebilir |
| `bot.verify` | filter | result, key, client | Kaynak sitesinin BotKey doğrulama yanıtı derlenip döndürülmeden önce; eklenti kararı değiştirebilir (IP aralığı, risk seviyesi) |
| `brand.data` | filter | data | `Brand::all()` ilk kez `config/brand.php` dosyasını yükledikten sonra; `data` tam marka yapılandırma dizisidir, dizi döndürmek değiştirir; yalnızca bir kez süzülür ve önbelleğe alınır |
| `error.page` | filter | html, code, message, id | Bağımsız hata sayfası HTML'i oluşturduktan sonra ve çıktıdan önce (`ErrorPage::show()` / yakalanmamış istisna / ölümcül hata); `id` yalnızca hata ayıklama dışı modda 5xx için bulunur. Bir dize döndürmek sayfanın tüm HTML'ini değiştirir |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()` grup kararını hesapladıktan sonra; eklenti kararı değiştirebilir (IP aralığına veya site bayrağına göre), sonucu ezen bir boolean döndürür |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()` grupları veritabanından okuduktan sonra ve izinleri değerlendirmeden önce; `groups` grup adları listesidir (anonim yalnızca `*` taşır); eklentiler harici kaynaklara göre grup ekleyebilir/çıkarabilir (kurumsal SSO eşlemesi, IP aralığı kimliği vb.); bir dizi döndürmek değiştirir; geçersiz grup adları yok sayılır |
| `http.headers` | filter | headers, kind | Yanıt gönderilmeden önce; `kind` `view` / `json` / `redirect` değerindedir. `ad => değer` dizisi döndürür, değer yine dizi ise aynı adla birden çok başlık gönderilir. Yalnızca başlık ekleyin, durum kodunu değiştirmeyin |
| `login.methods` | filter | methods | Giriş sayfası giriş yöntemlerini derlerken; eklenti kendi giriş yöntemini kaydetmek için giriş döndürür (id / label hazır etiket metni / url giriş noktası / logo isteğe bağlı / by eklentinin görünen adı), giriş sayfası bunu ayrı bir seçenek olarak oluşturur ve varsayılan yöntem olarak ayarlanabilir |
| `nomencode.cache.key` | filter | key, text, context | NomenCode ayrıştırılmadan önce; özel önbellek anahtarı döndürür, varsayılan olarak direktif tablosu ve içerik karmasından üretilir |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode ayrıştırılmadan önce; önbellek saniyesi döndürür, 0 bu sefer önbelleğe alınmayacağını belirtir. `context` çağıran tarafın gönderdiği bağlamdır |
| `nomencode.directives` | filter | directives | NomenCode direktif tablosu derlenirken; `name => ['bare' => bool, 'strip' => bool]` veya name listesi döndürür, yalnızca kayıtlı direktifler ayrıştırılır |
| `nomencode.functions` | filter | functions | NomenCode fonksiyon tablosu derlenirken; `name => callable` döndürür, eklenti yerleşik `{name:arg\|arg}` fonksiyonları ekleyebilir |
| `nomencode.link` | filter | url, target, context | Yerleşik iç bağlantı `{link:目标}` ayrıştırılırken; URL dizesi döndürür, null döndürmek çözümlenemediği anlamına gelir (kırmızı bağlantı olarak oluşturulur) |
| `nomencode.link.cache.key` | filter | key, target, context | İç bağlantı ayrıştırma önbellek anahtarı; bağlam ayrıştırma sonucunu etkiliyorsa onu anahtara ekleyin |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | İç bağlantı ayrıştırma önbelleği; saniye döndürür, 0 bu sefer önbelleğe alınmayacağını belirtir |
| `nomencode.parse` | filter | parsed, context | NomenCode ayrıştırması tamamlandıktan veya önbelleğe isabet edildikten sonra; `text` / `directives` yapısı döndürür, sonuç yeniden yazılabilir |
| `nomencode.render` | filter | html, context | NomenCode HTML olarak oluşturulduktan sonra, döndürülmeden önce; sonucun tamamı değiştirilebilir |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode oluşturma önbellek anahtarı; bağlam çıktıyı etkiliyorsa onu anahtara ekleyin |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode oluşturma önbelleği; saniye döndürür, 0 bu sefer önbelleğe alınmayacağını belirtir |
| `nomencode.tags` | filter | tags | NomenCode etiket tablosu derlenirken; `name => callable` döndürür, eklenti yerleşik `{name}...{/name}` etiketleri ekleyebilir |
| `nomencode.template` | filter | template, name, context | `{{名称\|参数}}` genişletilirken şablon gövdesi alınır; parametreler şablon adı ve bağlamdır, gövde kaynağı olarak bir dize döndürür, null döndürmek böyle bir şablonun olmadığını gösterir (orijinal metin korunur) |
| `nomencode.template.signature` | filter | signature | Şablon gövdesi değiştiğinde eski ayrıştırma / oluşturma önbelleklerini geçersiz kılar; geçerli şablon sürümünü temsil eden bir dize döndürür |
| `pages.admin.editor.extras` | filter | html, page | Pages eklentisinin panelindeki Markdown düzenleyicisinin altına, dönen değer olduğu gibi çıktılanır; düzenleyiciye ek form parçaları eklemek için kullanılır |
| `pages.content.before_save` | filter | data, existing, isNew | Pages eklentisi veritabanına yazmadan önce, alanlar değiştirilebilir |
| `pages.content.deleted` | run | pageId, page, userId | Pages eklentisi silmeden önce |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages eklentisi kaydettikten sonra |
| `permissions.changed` | run | event, context | İzin kuralları / rol uygulaması / özel gruplar / kullanıcı grubu üyeliği değişiklikleri veritabanına yazıldıktan sonra; `event` `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` değerlerinden biridir ve `context` ilgili group, ability, allowed, label, user_id, actor_id gibi alanları taşır; eklentiler buna göre önbelleği temizleyebilir veya harici sistemlerle eşitleyebilir |
| `plugin.disabled` | run | slug, manifest | Eklenti devre dışı bırakma tamamlanıp enabled listesi geri yazıldıktan sonra; veriler ve ayarlar hâlâ yerinde |
| `plugin.enabled` | run | slug, manifest, firstTime | Eklenti etkinleştirme tamamlanıp enabled listesi geri yazıldıktan sonra; `firstTime` ilk kurulum olup olmadığını belirtir |
| `plugin.installed` | run | slug, manifest | Eklenti ilk kez etkinleştirilip install callback'i çalıştıktan sonra (`plugins enable`; her istekte değil) |
| `plugin.settings.saved` | run | slug, changed, before | Eklenti ayarları başarıyla yazıldıktan sonra; `changed` yalnızca gerçekten değişen anahtarları içerir, `before` kaydetmeden önceki tam değerdir |
| `plugin.uninstalled` | run | slug, purge | Eklenti kaldırma işleminden sonra; `purge` true ise bu sitenin yapılandırma dosyası silinmiş demektir |
| `plugin.upgraded` | run | slug, from, to, manifest | Eklenti sürüm numarası değişip migration ve upgrade callback'leri çalıştıktan sonra (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | Yönetici kurtarma talebini incelerken (onaylama / reddetme / bağlantıyı yeniden gönderme) işlem yapılmadan önce; `context` action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent içerir |
| `recovery.submit.pre` | filter | screen, context | Kurtarma itirazı veritabanına yazılıp bildirim gönderilmeden önce; `context` user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent içerir. block, itiraz sayfasına geri döner ve doldurulan içerik korunur |
| `response.html` | filter | html, layout | Sayfa düzeni oluşturulup `Url::filterHtml` çalıştıktan sonra, çıktıdan önce; analiz betiği enjekte etmek, sitedeki bağlantıları değiştirmek gibi tüm sayfa işlemleri için uygundur |
| `response.json` | filter | data, status, context | `Response::json()` kodlamadan ve çıktı vermeden önce; Response üzerinden geçen tüm JSON API'leri (/api/app/*, yönetim API'leri, yükleme yanıtları, doğrulama kodları dâhil) buradan geçer. `context` method / path / ajax içerir; null olmayan dönüş yanıt verisini değiştirir; durum kodu burada değiştirilmez |
| `response.minify` | filter | enabled, layout | Sayfa HTML'i gönderilmeden önce; false döndürmek etiketler arasındaki boşluk ve girinti sıkıştırmasını atlar, `pre` / `textarea` / `script` / `style` içindeki içerik etkilenmez |
| `response.redirect` | filter | url, status, context | `Response::redirect()` Location başlığını göndermeden önce; `url` zaten `Url::to()` işleminden geçmiştir ve `context` method / path / ajax içerir. Boş olmayan bir dize döndürmek son yönlendirme adresini değiştirir |
| `robots.txt` | filter | body | `/robots.txt` gönderilmeden önce; tam içerik döndürür |
| `schedule.budget` | filter | budget | `schedule run` başlarken; bu heartbeat'ın kullanabileceği saniye sayısını döndürür, alt sınır 5 saniye |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()` görevi kuyruk tablosuna yazdıktan sonra; `rowId` kuyruk satırı id'sidir |
| `schedule.handlers` | filter | handlers | Tek seferlik kuyruk görevleri çalıştırılmadan önce; `id => callable(payload)` döndürür, yalnızca kayıtlı görevler `Schedule::soon()` ile bir sonraki dakikaya kuyruğa alınabilir |
| `schedule.run.after` | run | lines | `schedule run` bittiğinde; `lines` bu sefer yazdırılacak günlük satırlarıdır |
| `schedule.run.before` | run | budget | `schedule run` başlarken, herhangi bir görev çalıştırılmadan önce; `budget` bu seferki zaman bütçesidir |
| `schedule.task.after` | run | id, source, status, error, seconds | Normal veya kuyruk görevi çalıştıktan sonra; `status` `ok` / `skipped` / `error` değerindedir |
| `schedule.task.before` | run | id, source, payload | Normal veya kuyruk görevi çalıştırılmadan önce; `source` `task` / `queue` değerindedir, false döndürmek bu görevi atlar |
| `schedule.tasks` | filter | tasks | Zamanlanmış görev listesi derlenirken (`schedule run`, paneldeki ayarlar sayfası); eklentinin kendi görevlerini kaydetmek için girişler döndürür, id `slug.name` olarak kullanılır, aralık `every` (saniye) veya `daily_at` (HH:MM) olarak yazılır, `run` bir callback'tir |
| `site.settings.get` | filter | value, key, default | `Settings::get()` tek bir site ayarını okurken; `value` veritabanı değeri veya varsayılandır, `key` ayar adıdır, `default` iletilen varsayılan değerdir; null olmayan dönüş sonucu değiştirir |
| `sitemap.xml` | filter | xml | `/sitemap.xml` gönderilmeden önce; tam XML döndürür |
| `sudo.commands` | filter | commands, actorId | sudo terminal komut tablosu derlenirken (paneldeki terminal, `php bin/nomen sudo`); kendi komutlarını eklemek için 「komut adı => giriş」 döndürür, girişin `run`'ı `(Commander $shell, array $args, array $flags)` şeklindedir, `actorId` geçerli hesaptır |
| `update.completed` | run | from, to, info | Otomatik güncelleme başarılı olduktan sonraki ilk normal site isteği (eklentiler yeni kodla başlatılmıştır); güncelleme süreci içinde tetiklenmez, bir güncellemede yalnızca bir kez tetiklenir |
| `update.preflight` | filter | reason, offer, current | Otomatik güncelleme paketi indirip doğruladıktan ve dosyaların üzerine yazmadan önce; boş olmayan bir dize döndürmek bu güncellemeyi durdurur (bu noktada eklenti hâlâ eski koddadır, dosyalar ve veritabanı eksiksizdir, durdurmak güvenlidir) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Yükleme doğrulaması gerçek MIME'ı denetlemeden önce (avatar kind=avatars, uygulama / giriş simgeleri kind=develops, kurtarma ekleri kind=recovery); izin verilen MIME dizisini döndürün; boş dizi veya dizi olmayan değer varsayılanı kullanır |
| `upload.max_bytes` | filter | bytes, kind, context | Yüklenen dosya boyutu üst sınırı denetlenmeden önce; `bytes` varsayılan / yapılandırılmış üst sınırdır (avatar ve simgeler 2MB, kurtarma ekleri `config/recovery.php` dosyasını okur); geçersiz kılmak için pozitif bir tamsayı döndürün; 0 veya sayı olmayan değer varsayılanı kullanır |
| `view.data` | filter | data, template, layout | `Response::view()` şablonu işlemeden önce; `data` şablon değişkenleri dizisidir, eklenebilir/silinip değiştirilebilir; dönen değer dizi değilse özgün verilerle işlenir |

## Tetiklenme Noktaları

### activity.levels

- Tür: filter
- Parametreler: levels
- Zamanlama: Etkinlik günlüğü yazılmadan / görüntülenmeden önce; eklenti 「eylem adı => white|blue|amber|red」 ile kendi renklerini ekler
- Tetiklenme noktaları:
  - `src/ActivityLog.php` (filter)

### api.request

- Tür: filter
- Parametreler: params
- Zamanlama: `/nomen-api` parametreleri (`$_GET` + `$_POST`) birleştirilip tür filtrelemesi yapıldıktan sonra, format / action doğrulamasından önce; parametreler değiştirilebilir veya action'a göre dallara ayrılabilir
- Tetiklenme noktaları:
  - `src/Api.php` (filter)

### api.response

- Tür: filter
- Parametreler: data
- Zamanlama: `/nomen-api` normal yanıtı JSON olarak kodlanmadan önce; hata yanıtları (`api.error`) buradan geçmez
- Tetiklenme noktaları:
  - `src/Api.php` (filter)

### api.siteinfo

- Tür: filter
- Parametreler: info, siprops, params
- Zamanlama: `/nomen-api` siteinfo'su derlendikten sonra
- Tetiklenme noktaları:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Tür: filter
- Parametreler: props, userId, page
- Zamanlama: Uygulama alanı SPA kabuğu tam props kümesini (viewer / brand / footerHtml / csrf / locales / page) oluşturduktan sonra; `/api/app/*` ve ilk yükleme bunu paylaşır; `page`, geçerli sayfanın page / data dizisidir. null olmayan dönüş, tüm props'u değiştirir
- Tetiklenme noktaları:
  - `src/AppData.php` (filter)

### asset.base_url

- Tür: filter
- Parametreler: base, kind, config
- Zamanlama: `Assets::url()` bir varlık türü için temeli belirlerken; `base`, `config/assets.php` ve `asset.kinds` üzerinden hesaplanan önektir (boş dize = siteye göreli yol), `config` yüklenen yapılandırma dizisidir. Temeli geçersiz kılmak için null olmayan bir değer döndürün
- Tetiklenme noktaları:
  - `src/Assets.php` (filter)

### asset.deleted

- Tür: run
- Parametreler: kind, file, context
- Zamanlama: yerel bir eski dosya gerçekten silindikten sonra; şu anda avatar değişikliğinde tetiklenir, `context` user_id içerir
- Tetiklenme noktaları:
  - `src/Assets.php` (run)

### asset.kinds

- Tür: filter
- Parametreler: kinds
- Zamanlama: yüklenen varlık türleri tablosu okunurken; `kinds` tür => sitenin varsayılan öneki eşlemesidir (varsayılan avatars / develops / recovery); eklentiler tür ekleyebilir veya önekini değiştirebilir
- Tetiklenme noktaları:
  - `src/Assets.php` (filter)

### asset.stored

- Tür: run
- Parametreler: kind, file, context
- Zamanlama: yüklenen bir dosya yazıldıktan sonra; `file` `/assets/<kind>/` yoluna görelidir (kurtarma ekleri `istek kimliği/dosya adı` biçiminde), `context` kaynak bilgisini taşır (avatar için user_id / previous; kurtarma eklerinde request_id / name)
- Tetiklenme noktaları:
  - `src/Assets.php` (run)

### asset.url

- Tür: filter
- Parametreler: url, kind, path, context
- Zamanlama: yüklenen bir varlığın URL'si üretilirken (avatar, uygulama / oturum açma simgeleri, hesap kurtarma ekleri); `url` bileştirilmiş nihai adrestir, `kind` `avatars` / `develops` / `recovery` değerlerinden biridir, `path` `/assets/<kind>/` yoluna görelidir, `context` `base` değerini içerir (harici önek, boş dize = siteye göreli). Nihai URL'yi değiştirmek için null olmayan bir değer döndürün
- Tetiklenme noktaları:
  - `src/Assets.php` (filter)

### bot.action

- Tür: filter
- Parametreler: actions
- Zamanlama: Bu sitenin BotKey eylem listesi derlendikten sonra; eklenti eylem kaydedebilir, değiştirebilir veya kaldırabilir
- Tetiklenme noktaları:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Tür: filter
- Parametreler: needs, action, key, input
- Zamanlama: Bir eylemin onay gerektirip gerektirmediğine karar verilmeden önce; true döndürmek onayı zorunlu kılar, false doğrudan yürütülür (destructive eylemler de doğrudan yürütülür)
- Tetiklenme noktaları:
  - `src/BotActions.php` (filter, 2 yerde)

### bot.approval.decide

- Tür: run
- Parametreler: approval, approved
- Zamanlama: Kullanıcı bir BotKey onayını onayladıktan veya reddettikten sonra
- Tetiklenme noktaları:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Tür: filter
- Parametreler: seconds, key, scope, action
- Zamanlama: Onay olayı oluşturulurken; geçerlilik süresi ayarlanabilir, çekirdek 60–3600 saniye ile sınırlar
- Tetiklenme noktaları:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Tür: filter
- Parametreler: clients
- Zamanlama: 「OAuth istemcisi → anahtar düzenlenebilen platformlar」 eşlemesi okunurken; eklenti, site yapılandırmasını değiştirmek zorunda kalmadan kendi istemcilerini ekleyebilir
- Tetiklenme noktaları:
  - `src/BotScopes.php` (filter)

### bot.event

- Tür: run
- Parametreler: event
- Zamanlama: BotKey olayı yazıldıktan sonra; `event` ham dizidir (ham anahtar hariç)
- Tetiklenme noktaları:
  - `src/BotEvents.php` (run)

### bot.key.create

- Tür: filter
- Parametreler: plan, user, clientId
- Zamanlama: BotKey oluşturulmadan önce; `plan` name / platforms / expires_at / full_access içerir, eklenti sıkılaştırabilir veya reddetmek için istisna fırlatabilir, değişiklik sonrası çekirdek yeniden doğrular
- Tetiklenme noktaları:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Tür: run
- Parametreler: key, user
- Zamanlama: BotKey veritabanına yazıldıktan sonra; `key` veritabanı satırıdır (ham anahtar hariç), eklenti bu adımda bildirim gönderebilir veya senkronize edebilir
- Tetiklenme noktaları:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Tür: run
- Parametreler: key, userId
- Zamanlama: İptal edilmiş / süresi dolmuş BotKey silindikten sonra; etkinlik günlüğü ve onay kayıtları yine de korunur
- Tetiklenme noktaları:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Tür: run
- Parametreler: key
- Zamanlama: BotKey iptal edildikten sonra
- Tetiklenme noktaları:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Tür: run
- Parametreler: key, before, userId
- Zamanlama: BotKey'in adı / platformu / izinleri değiştirildikten sonra; `before` değişiklikten önceki publicRow'dur
- Tetiklenme noktaları:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Tür: filter
- Parametreler: allowed, key, resource, audience
- Zamanlama: Anahtarın bir kaynak üzerinde işlem yapıp yapamayacağı doğrulanırken; sites dışı kaynak türleri (proje / depo / kanal) bu uzantıyı kullanır
- Tetiklenme noktaları:
  - `src/BotScopes.php` (filter)

### bot.resources

- Tür: filter
- Parametreler: items, audience, user, meta
- Zamanlama: Anahtar düzenleme sayfası bir platformun kaynak listesini derlerken; dizi döndürülürse (boş olabilir) eklenti devralır, yalnızca null döndürülürse site yapılandırmasındaki provider kullanılır
- Tetiklenme noktaları:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Tür: filter
- Parametreler: audiences
- Zamanlama: BotKey'in audience / scope kataloğu derlendikten sonra; eklenti ekosistem sitelerinin scope'larını ekleyebilir veya label / risk değiştirebilir
- Tetiklenme noktaları:
  - `src/BotScopes.php` (filter)

### bot.verify

- Tür: filter
- Parametreler: result, key, client
- Zamanlama: Kaynak sitesinin BotKey doğrulama yanıtı derlenip döndürülmeden önce; eklenti kararı değiştirebilir (IP aralığı, risk seviyesi)
- Tetiklenme noktaları:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Tür: filter
- Parametreler: data
- Zamanlama: `Brand::all()` ilk kez `config/brand.php` dosyasını yükledikten sonra; `data` tam marka yapılandırma dizisidir, dizi döndürmek değiştirir; yalnızca bir kez süzülür ve önbelleğe alınır
- Tetiklenme noktaları:
  - `src/Brand.php` (filter)

### error.page

- Tür: filter
- Parametreler: html, code, message, id
- Zamanlama: Bağımsız hata sayfası HTML'i oluşturduktan sonra ve çıktıdan önce (`ErrorPage::show()` / yakalanmamış istisna / ölümcül hata); `id` yalnızca hata ayıklama dışı modda 5xx için bulunur. Bir dize döndürmek sayfanın tüm HTML'ini değiştirir
- Tetiklenme noktaları:
  - `src/ErrorPage.php` (filter)

### gate.check

- Tür: filter
- Parametreler: allowed, ability, userId, context
- Zamanlama: `Gate::userCan()` grup kararını hesapladıktan sonra; eklenti kararı değiştirebilir (IP aralığına veya site bayrağına göre), sonucu ezen bir boolean döndürür
- Tetiklenme noktaları:
  - `src/Gate.php` (filter)

### gate.groups

- Tür: filter
- Parametreler: groups, userId
- Zamanlama: `Gate::userGroups()` grupları veritabanından okuduktan sonra ve izinleri değerlendirmeden önce; `groups` grup adları listesidir (anonim yalnızca `*` taşır); eklentiler harici kaynaklara göre grup ekleyebilir/çıkarabilir (kurumsal SSO eşlemesi, IP aralığı kimliği vb.); bir dizi döndürmek değiştirir; geçersiz grup adları yok sayılır
- Tetiklenme noktaları:
  - `src/Gate.php` (filter)

### http.headers

- Tür: filter
- Parametreler: headers, kind
- Zamanlama: Yanıt gönderilmeden önce; `kind` `view` / `json` / `redirect` değerindedir. `ad => değer` dizisi döndürür, değer yine dizi ise aynı adla birden çok başlık gönderilir. Yalnızca başlık ekleyin, durum kodunu değiştirmeyin
- Tetiklenme noktaları:
  - `src/Response.php` (filter)

### login.methods

- Tür: filter
- Parametreler: methods
- Zamanlama: Giriş sayfası giriş yöntemlerini derlerken; eklenti kendi giriş yöntemini kaydetmek için giriş döndürür (id / label hazır etiket metni / url giriş noktası / logo isteğe bağlı / by eklentinin görünen adı), giriş sayfası bunu ayrı bir seçenek olarak oluşturur ve varsayılan yöntem olarak ayarlanabilir
- Tetiklenme noktaları:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Tür: filter
- Parametreler: key, text, context
- Zamanlama: NomenCode ayrıştırılmadan önce; özel önbellek anahtarı döndürür, varsayılan olarak direktif tablosu ve içerik karmasından üretilir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Tür: filter
- Parametreler: ttl, context
- Zamanlama: NomenCode ayrıştırılmadan önce; önbellek saniyesi döndürür, 0 bu sefer önbelleğe alınmayacağını belirtir. `context` çağıran tarafın gönderdiği bağlamdır
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Tür: filter
- Parametreler: directives
- Zamanlama: NomenCode direktif tablosu derlenirken; `name => ['bare' => bool, 'strip' => bool]` veya name listesi döndürür, yalnızca kayıtlı direktifler ayrıştırılır
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Tür: filter
- Parametreler: functions
- Zamanlama: NomenCode fonksiyon tablosu derlenirken; `name => callable` döndürür, eklenti yerleşik `{name:arg|arg}` fonksiyonları ekleyebilir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Tür: filter
- Parametreler: url, target, context
- Zamanlama: Yerleşik iç bağlantı `{link:目标}` ayrıştırılırken; URL dizesi döndürür, null döndürmek çözümlenemediği anlamına gelir (kırmızı bağlantı olarak oluşturulur)
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Tür: filter
- Parametreler: key, target, context
- Zamanlama: İç bağlantı ayrıştırma önbellek anahtarı; bağlam ayrıştırma sonucunu etkiliyorsa onu anahtara ekleyin
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Tür: filter
- Parametreler: ttl, target, context
- Zamanlama: İç bağlantı ayrıştırma önbelleği; saniye döndürür, 0 bu sefer önbelleğe alınmayacağını belirtir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Tür: filter
- Parametreler: parsed, context
- Zamanlama: NomenCode ayrıştırması tamamlandıktan veya önbelleğe isabet edildikten sonra; `text` / `directives` yapısı döndürür, sonuç yeniden yazılabilir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Tür: filter
- Parametreler: html, context
- Zamanlama: NomenCode HTML olarak oluşturulduktan sonra, döndürülmeden önce; sonucun tamamı değiştirilebilir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Tür: filter
- Parametreler: key, text, context
- Zamanlama: NomenCode oluşturma önbellek anahtarı; bağlam çıktıyı etkiliyorsa onu anahtara ekleyin
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Tür: filter
- Parametreler: ttl, context
- Zamanlama: NomenCode oluşturma önbelleği; saniye döndürür, 0 bu sefer önbelleğe alınmayacağını belirtir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Tür: filter
- Parametreler: tags
- Zamanlama: NomenCode etiket tablosu derlenirken; `name => callable` döndürür, eklenti yerleşik `{name}...{/name}` etiketleri ekleyebilir
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Tür: filter
- Parametreler: template, name, context
- Zamanlama: `{{名称|参数}}` genişletilirken şablon gövdesi alınır; parametreler şablon adı ve bağlamdır, gövde kaynağı olarak bir dize döndürür, null döndürmek böyle bir şablonun olmadığını gösterir (orijinal metin korunur)
- Tetiklenme noktaları:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Tür: filter
- Parametreler: signature
- Zamanlama: Şablon gövdesi değiştiğinde eski ayrıştırma / oluşturma önbelleklerini geçersiz kılar; geçerli şablon sürümünü temsil eden bir dize döndürür
- Tetiklenme noktaları:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Tür: filter
- Parametreler: html, page
- Zamanlama: Pages eklentisinin panelindeki Markdown düzenleyicisinin altına, dönen değer olduğu gibi çıktılanır; düzenleyiciye ek form parçaları eklemek için kullanılır
- Not: Bu, Pages eklentisinin kendi hook'udur; çekirdek tetiklemez. Pages etkin değilse bu hook yoktur.
- Tetiklenme noktaları: Pages eklentisi tarafında tetiklenir; kaynak kendi deposundadır

### pages.content.before_save

- Tür: filter
- Parametreler: data, existing, isNew
- Zamanlama: Pages eklentisi veritabanına yazmadan önce, alanlar değiştirilebilir
- Tetiklenme noktaları: Pages eklentisi tarafında tetiklenir; kaynak kendi deposundadır

### pages.content.deleted

- Tür: run
- Parametreler: pageId, page, userId
- Zamanlama: Pages eklentisi silmeden önce
- Tetiklenme noktaları: Pages eklentisi tarafında tetiklenir; kaynak kendi deposundadır

### pages.content.saved

- Tür: run
- Parametreler: pageId, data, isNew, userId
- Zamanlama: Pages eklentisi kaydettikten sonra
- Tetiklenme noktaları: Pages eklentisi tarafında tetiklenir; kaynak kendi deposundadır

### permissions.changed

- Tür: run
- Parametreler: event, context
- Zamanlama: İzin kuralları / rol uygulaması / özel gruplar / kullanıcı grubu üyeliği değişiklikleri veritabanına yazıldıktan sonra; `event` `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` değerlerinden biridir ve `context` ilgili group, ability, allowed, label, user_id, actor_id gibi alanları taşır; eklentiler buna göre önbelleği temizleyebilir veya harici sistemlerle eşitleyebilir
- Tetiklenme noktaları:
  - `src/Permissions.php` (run, 8 nokta)

### plugin.disabled

- Tür: run
- Parametreler: slug, manifest
- Zamanlama: Eklenti devre dışı bırakma tamamlanıp enabled listesi geri yazıldıktan sonra; veriler ve ayarlar hâlâ yerinde
- Tetiklenme noktaları:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Tür: run
- Parametreler: slug, manifest, firstTime
- Zamanlama: Eklenti etkinleştirme tamamlanıp enabled listesi geri yazıldıktan sonra; `firstTime` ilk kurulum olup olmadığını belirtir
- Tetiklenme noktaları:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Tür: run
- Parametreler: slug, manifest
- Zamanlama: Eklenti ilk kez etkinleştirilip install callback'i çalıştıktan sonra (`plugins enable`; her istekte değil)
- Tetiklenme noktaları:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Tür: run
- Parametreler: slug, changed, before
- Zamanlama: Eklenti ayarları başarıyla yazıldıktan sonra; `changed` yalnızca gerçekten değişen anahtarları içerir, `before` kaydetmeden önceki tam değerdir
- Tetiklenme noktaları:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Tür: run
- Parametreler: slug, purge
- Zamanlama: Eklenti kaldırma işleminden sonra; `purge` true ise bu sitenin yapılandırma dosyası silinmiş demektir
- Tetiklenme noktaları:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Tür: run
- Parametreler: slug, from, to, manifest
- Zamanlama: Eklenti sürüm numarası değişip migration ve upgrade callback'leri çalıştıktan sonra (`plugins upgrade`)
- Tetiklenme noktaları:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Tür: filter
- Parametreler: screen, context
- Zamanlama: Yönetici kurtarma talebini incelerken (onaylama / reddetme / bağlantıyı yeniden gönderme) işlem yapılmadan önce; `context` action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent içerir
- Tetiklenme noktaları:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Tür: filter
- Parametreler: screen, context
- Zamanlama: Kurtarma itirazı veritabanına yazılıp bildirim gönderilmeden önce; `context` user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent içerir. block, itiraz sayfasına geri döner ve doldurulan içerik korunur
- Tetiklenme noktaları:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Tür: filter
- Parametreler: html, layout
- Zamanlama: Sayfa düzeni oluşturulup `Url::filterHtml` çalıştıktan sonra, çıktıdan önce; analiz betiği enjekte etmek, sitedeki bağlantıları değiştirmek gibi tüm sayfa işlemleri için uygundur
- Tetiklenme noktaları:
  - `src/Response.php` (filter)

### response.json

- Tür: filter
- Parametreler: data, status, context
- Zamanlama: `Response::json()` kodlamadan ve çıktı vermeden önce; Response üzerinden geçen tüm JSON API'leri (/api/app/*, yönetim API'leri, yükleme yanıtları, doğrulama kodları dâhil) buradan geçer. `context` method / path / ajax içerir; null olmayan dönüş yanıt verisini değiştirir; durum kodu burada değiştirilmez
- Tetiklenme noktaları:
  - `src/Response.php` (filter)

### response.minify

- Tür: filter
- Parametreler: enabled, layout
- Zamanlama: Sayfa HTML'i gönderilmeden önce; false döndürmek etiketler arasındaki boşluk ve girinti sıkıştırmasını atlar, `pre` / `textarea` / `script` / `style` içindeki içerik etkilenmez
- Tetiklenme noktaları:
  - `src/Response.php` (filter)

### response.redirect

- Tür: filter
- Parametreler: url, status, context
- Zamanlama: `Response::redirect()` Location başlığını göndermeden önce; `url` zaten `Url::to()` işleminden geçmiştir ve `context` method / path / ajax içerir. Boş olmayan bir dize döndürmek son yönlendirme adresini değiştirir
- Tetiklenme noktaları:
  - `src/Response.php` (filter)

### robots.txt

- Tür: filter
- Parametreler: body
- Zamanlama: `/robots.txt` gönderilmeden önce; tam içerik döndürür
- Tetiklenme noktaları:
  - `public/index.php` (filter)

### schedule.budget

- Tür: filter
- Parametreler: budget
- Zamanlama: `schedule run` başlarken; bu heartbeat'ın kullanabileceği saniye sayısını döndürür, alt sınır 5 saniye
- Tetiklenme noktaları:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Tür: run
- Parametreler: id, payload, dueAt, rowId
- Zamanlama: `Schedule::soon()` görevi kuyruk tablosuna yazdıktan sonra; `rowId` kuyruk satırı id'sidir
- Tetiklenme noktaları:
  - `src/Schedule.php` (run)

### schedule.handlers

- Tür: filter
- Parametreler: handlers
- Zamanlama: Tek seferlik kuyruk görevleri çalıştırılmadan önce; `id => callable(payload)` döndürür, yalnızca kayıtlı görevler `Schedule::soon()` ile bir sonraki dakikaya kuyruğa alınabilir
- Tetiklenme noktaları:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Tür: run
- Parametreler: lines
- Zamanlama: `schedule run` bittiğinde; `lines` bu sefer yazdırılacak günlük satırlarıdır
- Tetiklenme noktaları:
  - `src/Schedule.php` (run)

### schedule.run.before

- Tür: run
- Parametreler: budget
- Zamanlama: `schedule run` başlarken, herhangi bir görev çalıştırılmadan önce; `budget` bu seferki zaman bütçesidir
- Tetiklenme noktaları:
  - `src/Schedule.php` (run)

### schedule.task.after

- Tür: run
- Parametreler: id, source, status, error, seconds
- Zamanlama: Normal veya kuyruk görevi çalıştıktan sonra; `status` `ok` / `skipped` / `error` değerindedir
- Tetiklenme noktaları:
  - `src/Schedule.php` (run, 2 yerde)

### schedule.task.before

- Tür: run
- Parametreler: id, source, payload
- Zamanlama: Normal veya kuyruk görevi çalıştırılmadan önce; `source` `task` / `queue` değerindedir, false döndürmek bu görevi atlar
- Tetiklenme noktaları:
  - `src/Schedule.php` (run, 2 yerde)

### schedule.tasks

- Tür: filter
- Parametreler: tasks
- Zamanlama: Zamanlanmış görev listesi derlenirken (`schedule run`, paneldeki ayarlar sayfası); eklentinin kendi görevlerini kaydetmek için girişler döndürür, id `slug.name` olarak kullanılır, aralık `every` (saniye) veya `daily_at` (HH:MM) olarak yazılır, `run` bir callback'tir
- Tetiklenme noktaları:
  - `src/Schedule.php` (filter)

### site.settings.get

- Tür: filter
- Parametreler: value, key, default
- Zamanlama: `Settings::get()` tek bir site ayarını okurken; `value` veritabanı değeri veya varsayılandır, `key` ayar adıdır, `default` iletilen varsayılan değerdir; null olmayan dönüş sonucu değiştirir
- Tetiklenme noktaları:
  - `src/Settings.php` (filter)

### sitemap.xml

- Tür: filter
- Parametreler: xml
- Zamanlama: `/sitemap.xml` gönderilmeden önce; tam XML döndürür
- Tetiklenme noktaları:
  - `public/index.php` (filter)

### sudo.commands

- Tür: filter
- Parametreler: commands, actorId
- Zamanlama: sudo terminal komut tablosu derlenirken (paneldeki terminal, `php bin/nomen sudo`); kendi komutlarını eklemek için 「komut adı => giriş」 döndürür, girişin `run`'ı `(Commander $shell, array $args, array $flags)` şeklindedir, `actorId` geçerli hesaptır
- Tetiklenme noktaları:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Tür: run
- Parametreler: from, to, info
- Zamanlama: Otomatik güncelleme başarılı olduktan sonraki ilk normal site isteği (eklentiler yeni kodla başlatılmıştır); güncelleme süreci içinde tetiklenmez, bir güncellemede yalnızca bir kez tetiklenir
- Tetiklenme noktaları:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Tür: filter
- Parametreler: reason, offer, current
- Zamanlama: Otomatik güncelleme paketi indirip doğruladıktan ve dosyaların üzerine yazmadan önce; boş olmayan bir dize döndürmek bu güncellemeyi durdurur (bu noktada eklenti hâlâ eski koddadır, dosyalar ve veritabanı eksiksizdir, durdurmak güvenlidir)
- Tetiklenme noktaları:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Tür: filter
- Parametreler: mimes, kind, context
- Zamanlama: Yükleme doğrulaması gerçek MIME'ı denetlemeden önce (avatar kind=avatars, uygulama / giriş simgeleri kind=develops, kurtarma ekleri kind=recovery); izin verilen MIME dizisini döndürün; boş dizi veya dizi olmayan değer varsayılanı kullanır
- Tetiklenme noktaları:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Tür: filter
- Parametreler: bytes, kind, context
- Zamanlama: Yüklenen dosya boyutu üst sınırı denetlenmeden önce; `bytes` varsayılan / yapılandırılmış üst sınırdır (avatar ve simgeler 2MB, kurtarma ekleri `config/recovery.php` dosyasını okur); geçersiz kılmak için pozitif bir tamsayı döndürün; 0 veya sayı olmayan değer varsayılanı kullanır
- Tetiklenme noktaları:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Tür: filter
- Parametreler: data, template, layout
- Zamanlama: `Response::view()` şablonu işlemeden önce; `data` şablon değişkenleri dizisidir, eklenebilir/silinip değiştirilebilir; dönen değer dizi değilse özgün verilerle işlenir
- Tetiklenme noktaları:
  - `src/Response.php` (filter)
