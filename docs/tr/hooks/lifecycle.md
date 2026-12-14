# Hook'lar: İstekler ve yönlendirme

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemelerin üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki hook'lar

| Hook | Tür | Bağımsız değişkenler | Zaman |
|---|---|---|---|
| `request.before` | run | method, path | rota eşleştirmesinden önce (temel yol zaten kaldırılmış, `?page=` kalıpları da normalleştirilmiştir); `false` döndürmek, eklentinin kendisinin bir yanıt çıktıladığı ve eşleştirmenin durduğu anlamına gelir. Bakım sayfaları, IP engelleme ve tüm site yönlendirmeleri için uygundur |
| `route.not_found` | run | method, path | hiçbir rota eşleşmediğinde birleşik 404'ten önce; `false` döndürmek, eklentinin bunu işlediği anlamına gelir (özel kalıcı bağlantılar, eski adres yönlendirmeleri vb.) |

## Çağrı noktaları

### request.before

- Tür: run
- Bağımsız değişkenler: method, path
- Zaman: rota eşleştirmesinden önce (temel yol zaten kaldırılmış, `?page=` kalıpları da normalleştirilmiştir); `false` döndürmek, eklentinin kendisinin bir yanıt çıktıladığı ve eşleştirmenin durduğu anlamına gelir. Bakım sayfaları, IP engelleme ve tüm site yönlendirmeleri için uygundur
- Çağrı noktaları:
  - `src/Router.php` (run)

### route.not_found

- Tür: run
- Bağımsız değişkenler: method, path
- Zaman: hiçbir rota eşleşmediğinde birleşik 404'ten önce; `false` döndürmek, eklentinin bunu işlediği anlamına gelir (özel kalıcı bağlantılar, eski adres yönlendirmeleri vb.)
- Çağrı noktaları:
  - `src/Router.php` (run)
