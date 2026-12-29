# Sürüm geçmişi

## v1.0.1 — cPanel uyumluluğu

- PDO sayısal alanları metin olarak döndürdüğünde ana sayfada oluşan HTTP 503 hatası giderildi. PHP liste ve detay okumalarında `id`, `kutu_sayisi` ve `depoda` değerlerini sınırlarıyla doğrulayıp tam sayıya dönüştürür. Python doğrulaması, tarih türleri ve `sorted()` sıralaması korunur.
- Dağıtım paketinde LiteSpeed'in boş dizinde 403 döndürmesi için önlem alındı. Parola denetiminden önce boş bir `index.php` hazırlanır.
- Web erişimini cPanel Directory Privacy ve Authorized Users yönetir. Yayın aracı cPanel'in `.htaccess` dosyasını değiştirmez. HTTPS ve 401/200 kontrollerinden sonra önce statik dosyaları, ardından gerçek girişi yayımlar.
- Regresyon testleri tam sayı, metin, karışık ve geçersiz değerleri kapsar. İzole MariaDB testinde `PDO::ATTR_STRINGIFY_FETCHES` açık ve kapalıyken ana sayfa, detay, depo ve CSV sonuçları karşılaştırılır.

## v1.0

Parti ve depo takibi, Python ile son kullanma tarihi hesaplama, durum filtreleri, gösterge paneli, A4 raf kontrol listesi, CSV çıktısı ve 100 kurgusal kayıtla ilk kurulum.
