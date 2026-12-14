# Kanca: ana sayfa

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin; elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki kancalar

| Kanca | Tür | Bağımsız değişkenler | Ne zaman |
|---|---|---|---|
| `homepage.links` | filter | links | ana sayfanın altındaki bağlantı grubu; eklenen öğe `by` (eklentinin görünen adı) taşıyorsa, yönetimdeki «Ana sayfa» düzenleyicisi onu «X tarafından barındırılıyor» olarak işaretler |
| `homepage.sections` | filter | sections, home | ana sayfanın varsayılan içerik blokları; eklentiler bir HTML parçası dizisi döndürür |

## Tetikleme noktaları

### homepage.links

- Tür: filter
- Bağımsız değişkenler: links
- Ne zaman: ana sayfanın altındaki bağlantı grubu; eklenen öğe `by` (eklentinin görünen adı) taşıyorsa, yönetimdeki «Ana sayfa» düzenleyicisi onu «X tarafından barındırılıyor» olarak işaretler
- Tetikleme noktaları:
  - `src/Homepage.php` (filter)

### homepage.sections

- Tür: filter
- Bağımsız değişkenler: sections, home
- Ne zaman: ana sayfanın varsayılan içerik blokları; eklentiler bir HTML parçası dizisi döndürür
- Tetikleme noktaları:
  - `templates/home.php` (filter)
