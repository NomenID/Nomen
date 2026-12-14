<h1>TOTP QR: QR kodunu yerelde çizme</h1>

İki adımlı doğrulama ayar sayfasındaki QR kodunu bu eklenti**tarayıcıda** çizer. Kurulu değilse ayar sayfası yalnızca anahtar metnini gösterir ve kullanıcı elle girer.

Neden ayrı bir eklenti: eskiden `otpauth://` adresi üçüncü taraf bir QR hizmetinin URL'sine yerleştiriliyordu — yani doğrulama anahtarı karşı tarafa gönderiliyordu. Artık anahtar sitenin dışına çıkmaz.

## Kurulum

Paketle birlikte gelir ve varsayılan olarak etkindir; **hiçbir yapılandırma gerekmez**, tablo oluşturmak da gerekmez.

## Nasıl çalışır

Eklenti küresel bir nesne sağlar:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

Çekirdeğin ayar sayfası (Vue bileşeni `TotpSection`) `{size, path}` aldığında `<svg>` çizer; alamazsa «QR kodu yüklenemedi, lütfen anahtarı elle girin»e düşer. Yani:

- Eklenti devre dışı → işlev düşer, hata vermez.
- Eklenti yüklenemez → aynı.
- Uygulamayı değiştirmek istiyorsanız (ör. WebAssembly tabanlı QR kitaplığı) → yalnızca bu arayüzü koruyun.

Yalnızca `/settings` ve `/recovery/secure` sayfalarında yüklenmek üzere kaydedilir; başka yerde yüklenmez.

## Uygulama notları

Kodlayıcı yerleşiktir (`assets/qr.js`): bayt modu, M düzeltme düzeyi, 1–10 sürümleri, otomatik maske seçimi. Dış bağımlılık yok, ağ isteği yok ve `window` dışında hiçbir şey okumaz.

## Tuzaklar

- **Diğer sayfalarda `qr.js` dosyasını elle yüklemeyin**: küresel bir nesne kaydeder; tekrar tekrar yüklemek anlamsızdır.
- **Anahtarı `console.log` içine yazmayın**: QR hata ayıklarken en kolay yapılan hatadır; tarayıcı konsolu ekran görüntüsü alınabilir ve eklentiler okuyabilir.
- **Koyu tema**: QR kodunun beyaz zemin üzerinde taranması gerekir; zemin rengini çekirdek zaten halleder; stili kendiniz değiştirirken zemini koyulaştırmayın.
- **Anahtar uzunluğu sürümü belirler**: çok uzun anahtarlar (\>32 bayt) daha yüksek sürüm kullanır; `qr.js` 10. sürüme kadar destekler; daha uzunları çizilemez.

## Kontrol listesi

- [ ] `/settings` içinde QR kodu çıkıyor
- [ ] Telefonla tarama, onu doğrulayıcı uygulamaya ekliyor
- [ ] Eklenti devre dışı bırakıldıktan sonra sayfa hata vermiyor (elle girişe düşer)
- [ ] Anahtar sayfadan konsola yazdırılmıyor
