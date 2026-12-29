# Aşama 1A çalışma akışı

## Bir liste isteği nasıl işlenir?

1. `public/index.php` oturumu açar. `app/helpers/dogrulama.php` arama metni, filtre, yön ve sayfa numarasını doğrular.
2. `app/services/Stok.php` PDO ile partileri okur. Python'a ID, ad, parti numarası, son kullanma tarihi, kutu sayısı ve depo durumu gider. Raf kodu ve yalnızca CSV için okunan açıklama PHP tarafında kalır.
3. `app/services/TarihMotoru.php` komut dizisinde yalnızca yapılandırılan Python yolunu, sabit seçenekleri ve betik yolunu kullanır. Tek JSON belgesi standart girdiye yazılır. Geçici dosyalar doğrudan standart akışlara bağlanır ve çağrı sonunda kapanır.
4. Python, UTC anını `Europe/Istanbul` saat dilimine çevirir. IANA verisi yoksa güncel sabit UTC+03 ofsetini kullanır. Referans tarihi yalnızca doğrudan fonksiyon testleri verebilir.
5. `date.fromisoformat()` ile dönüştürülen tarihten bugün çıkarılır. Ortaya çıkan `timedelta` değerinin `.days` alanı kalan gündür. Depodaki satırlar aktif özete girmez.

| Kalan gün | Durum |
| --- | --- |
| 0'dan az | Süresi geçmiş |
| 0 | Bugün doluyor |
| 1–7 | Kritik |
| 8–30 | Yaklaşıyor |
| 31–60 | Takipte |
| 61 ve üzeri | 60 günden fazla |

6. Python, seçili durum veya gün aralığıyla ad ya da parti aramasını birlikte uygular. `sorted()` anahtarının ilk öğesi gerçek bir tarih nesnesidir. Aynı tarihli satırlar ID artan sırada kalır. PHP, JSON yanıtını doğrular ve dönen sırayı koruyarak sayfayı seçer.
7. `app/views/stok.php` metinleri HTML için kodlar. Yazdırma görünümünde tüm eşleşmeler aynı sırayla gelir.

## Veri değiştirme

Yalnızca POST işlem yapar. Formun oturum belirteci kontrol edilir. Uygulama boş metni, geçersiz tarihleri ve pozitif tam sayı olmayan kutu değerlerini reddeder. SQL benzersizlik kuralı aynı ilaç ve parti çiftinin ikinci kez eklenmesini engeller. Depo durumu ve zamanı tek UPDATE içinde değişir. Silme, depoya ayırma ve geri alma ayrıca açık onay gerektirir. İşlemden sonra tarayıcı 303 yanıtıyla listeye yönlendirilir.

## İşletim sınırları

- Her listede depo dahil en fazla 5.000 kayıt işlenir. JSON girdi sınırı 4 MiB, çıktı sınırı 8 MiB, teknik hata akışı sınırı 8 KiB ve varsayılan zaman aşımı 5 saniyedir. Sınır aşıldığında liste eksik gösterilmez. İstek hata verir.
- Python başlatılamazsa, süreyi aşarsa, hata kodu döndürürse veya yanıt doğrulanamazsa teknik bilgi PHP hata günlüğüne yazılır. Kullanıcı genel bir hata iletisi alır. PHP tarafında yedek tarih hesabı yoktur.
- SQL zaman damgaları UTC'dir. Son kullanma tarihi saat içermeyen bir takvim günüdür. Durum ve kalan gün veritabanına kaydedilmez.
- `tests/test_tarih.py` sıralama anahtarının türünü denetler. `tests/test_web.py` geçici bir motor kopyasında yalnızca `sorted()` çıktısını ters çevirir ve HTTP yanıtındaki sıranın değiştiğini doğrular.

## Aşama 1B arayüzü

- `ekran` parametresi genel, ilaclar, yaklasan, gecmis, depo, ekle, detay ve duzenle seçeneklerinden birini alır. PHP sabit görünüm dosyalarını kullanır. Listeye dönerken arama, filtre, yön ve sayfa korunur.
- Genel Bakış, 60 günlük artan listeyi ve tüm aktif stok özetini tek istekte alır. İlk sekiz kayıt alt tabloda görünür. Python'ın hesapladığı 7 günlük parti sayısıyla sınırlanan ilk dört kayıt öncelikli kontrole girer. Grafiğin altı dilimi birbirini dışlayan durumların sayılarını kullanır. Yüzdeler bağımsız olarak bir ondalığa yuvarlanır.
- Liste sayfalarında 15 kayıt gösterilir. PHP, SKT alanını yalnızca gösterimde GG.AA.YYYY biçimine çevirir. Depo zamanı UTC'den İstanbul saatine çevrilir. Kalan gün ve sınıflandırma Python'dan gelir.
- Hatalı ekleme veya düzenlemede altı form değeri kısa süreyle oturumda tutulur ve yönlendirme sonrasında okunup temizlenir. Silme ve depo işlemleri için yerel HTML dialog öğesi ve sunucuda onay denetimi birlikte kullanılır.
- CSS değişkenleri, mobil menü ve hareket azaltma kuralları `public/assets/css/temel.css` içindedir. `public/assets/js/arayuz.js` etkileşimleri yönetir. Python ve SQL şeması Aşama 1A'daki haliyle korunmuştur.

## Aşama 1C raporları ve demo

`cli/demo.php` yalnızca boş tabloda çalışır. InnoDB işlemi içinde ilk satırı kilitli okumayla kontrol eder. Üç sabit kaydı Python'a birlikte gönderir, İstanbul gününü ve kayıtların hangi gruplara girdiğini alır. Her grup için kalan sayıyı hesaplar ve günleri aralığın iki ucu dahil dağıtır. Kurulum sayfa istekleriyle tetiklenmez.

Grafik ve açıklamaları, `ilaclar` ekranının tekil durum kodlarını kullanır. Gün aralıklarını Python belirler. Sol menünün sayaçları aynı yanıttaki 60 günlük ve süresi geçmiş parti sayılarıdır.

`yazdir=1` ve `csv=1` dört liste ekranında ayrı GET seçenekleridir. İkisi de doğrulanmış liste seçimini ve `Stok::liste` yöntemini kullanır. Yalnızca son adımda 15 satırlık sayfa kesiti atlanır. PHP, A4 kutu toplamını eşleşen satırlardan hesaplar. CSV'de serbest metin alanları formül başlangıçlarına karşı korunur. PHP'nin `fputcsv` işlevi çift tırnak, ayraç ve çok satırlı metinleri işler. Rapor dosyaları sunucuda saklanmaz.
