# Kardelen Eczanesi

[Canlı demo](https://keremkuvvetli.com/projeler/kardelen-eczanesi/) parola korumalıdır. Giriş bilgileri depoda tutulmaz.

Kardelen Eczanesi, bir mahalle eczanesinin son kullanma tarihlerini parti bazında takip etmesi için geliştirilmiş Türkçe bir okul projesidir. Çalışanlar her hafta bütün rafları tek tek taramak yerine önce süresi geçen ve yakında dolacak partileri belirleyip kontrol listesini rafa götürebilir.

## Neler yapılabilir?

- İlaç adı, parti numarası, son kullanma tarihi ve kutu sayısıyla kayıt oluşturun. İsterseniz raf kodu ve açıklama ekleyin. Aynı ilacın farklı partilerini ayrı izleyin.
- Genel Bakış'ta aktif parti ve kutu sayılarını görün. Halka grafikte bir tarih aralığı seçerek ilgili kayıtları açın.
- İlaç adına veya parti numarasına göre arayın, durumu filtreleyin ve tarih sırasını değiştirin. Listeler sayfa başına 15 parti gösterir.
- Süresi geçenleri ayrı inceleyin. Depoya ayırdığınız partiler aktif stoktan çıkar. Geri aldığınızda durumları o günün tarihine göre hesaplanır.
- Dört liste ekranında **Yazdır** ile A4 raf kontrol listesini açın veya **Excel için indir** ile CSV alın. Her iki çıktı da filtreye uyan tüm sayfaları kapsar.

## Tarih motoru

MariaDB son kullanma tarihini `DATE` sütununda saklar. PHP, PDO ile okuduğu partileri tek bir JSON isteğinde [Python motoruna](python/tarih_motoru.py) gönderir. Python, `date.fromisoformat()` ile tarihleri takvim günlerine dönüştürür. `turkiye_tarihi()` geçerli UTC anını `Europe/Istanbul` saat dilimine çevirir. Saat dilimi verisi bulunmazsa UTC+03 kullanılır.

`(skt - bugun).days` kalan gün sayısını verir. Durum her liste isteğinde yeniden hesaplanır.

| Kalan gün | Durum |
| --- | --- |
| 0'dan az | Süresi geçmiş |
| 0 | Bugün doluyor |
| 1–7 | Kritik |
| 8–30 | Yaklaşıyor |
| 31–60 | Takipte |
| 61 ve üzeri | 60 günden fazla |

Grafik dilimleri bu altı ayrı grubu gösterir. Hızlı filtreler ise bugün dahil 0–7, 0–30 ve 0–60 gün aralıklarını kapsar. Örneğin 8 gün sonra dolacak bir parti **Yaklaşıyor** grubunda ve hem 30 hem 60 günlük listede görünür.

`hesapla()` içindeki `sorted()` filtrelenmiş kayıtları gerçek `date` değerlerine göre sıralar. Tarihler eşitse küçük kayıt numarası önce gelir. PHP bu sırayı koruyarak sayfayı seçer. [Teknik işleyiş ve sınırlar](docs/isleyis.md)

## Teknolojiler ve klasörler

PHP 8.4, PDO MySQL, mbstring, Python 3.11 veya uyumlu sürüm, MariaDB, HTML5, CSS ve JavaScript kullanılır. Python standart kütüphaneyle çalışır. [Inter yazı tipi ve lisansı](public/assets/fonts/OFL.txt) proje içindedir.

| Dizin | İçerik |
| --- | --- |
| `public/` | Web giriş noktası, stiller, JavaScript, SVG ve fontlar |
| `app/` | Yapılandırma, PDO bağlantısı, servisler, doğrulama ve görünümler |
| `python/` | Tarih, filtreleme, sıralama ve stok özeti |
| `database/` ve `cli/` | SQL şeması ve isteğe bağlı demo kurucusu |
| `tests/` ve `docs/` | Otomatik testler ve teknik açıklamalar |

## Yerel kurulum

1. PHP'de PDO MySQL, mbstring, oturumlar ve `proc_open` desteğini etkinleştirin. Python çalıştırılabilir dosyasının tam yolunu belirleyin.
2. Projeye özel boş bir MariaDB veritabanı oluşturun. Veritabanını seçip [schema.sql](database/schema.sql) dosyasını bir kez içe aktarın. Uygulama hesabına bu veritabanında SELECT, INSERT, UPDATE ve DELETE yetkilerini verin.
3. [Örnek yapılandırmayı](app/config/example.php) aynı dizine `local.php` adıyla kopyalayın. DSN, kullanıcı, parola ve Python yolunu girin. Yalnızca yerel HTTP testi için `secure_cookie` değerini `false` yapın. Özel ayarları Git'e eklemeyin.
4. Proje kökünde `php -S 127.0.0.1:8080 -t public` çalıştırıp [yerel uygulamayı](http://127.0.0.1:8080/) açın.

Web köküne yalnızca `public/` içeriği konur. Kaynak koddan ayrı bir web kökü kullanıyorsanız `KARDELEN_ROOT` ortam değişkenine özel proje dizininin mutlak yolunu verin. Sembolik bağlantı gerekmez. Uygulama kendi kullanıcı yönetimini içermez.

### v1.0.1 ve cPanel

PDO sürücüsü sayısal alanları metin olarak döndürebilir. PHP hem liste hem detay okumasında kimliği, kutu sayısını ve depo durumunu doğrular. Böylece Python'a JSON üzerinden tam sayılar ulaşır. Geçersiz değerler reddedilir. Tarih motorunun kuralları değişmez.

Ayrı dağıtım paketinde LiteSpeed için önce boş bir `index.php` hazırlanır. cPanel Directory Privacy etkinleştirildikten sonra HTTPS üzerinden kimliksiz 401 ve kimlikli 200 yanıtları doğrulanır. Ardından statik dosyalar ve en son uygulama girişi yayımlanır. İlk kurulum için paketin `KURULUM.md` belgesini izleyin. [Sürüm notları](CHANGELOG.md)

## Kurgusal demo verileri

Şemayı ve ayarları hazırladıktan sonra isterseniz proje kökünde `php cli/demo.php` çalıştırın. [Kurucu](cli/demo.php) yalnızca boş tabloya 100 parti ekler. Tablo doluysa değişiklik yapmaz. Hata durumunda işlemi geri alır.

İlk kurulumda 95 parti aktif, 5 parti depodadır. Öğretmenin verdiği üç kayıt sabittir. Diğer 97 partinin tarihleri kurulum gününe göre bir kez belirlenir. Örnek stoklar eğitim amaçlıdır ve hasta, reçete veya kişisel veri içermez.

## Testler

Proje kökünde ilk komut yalnızca tarih motorunu, ikincisi ortamın desteklediği tüm testleri çalıştırır.

```sh
python -B -m unittest discover -s tests -p test_tarih.py
python -B -m unittest discover -s tests
```

Köprü testleri için PHP 8.4 komut satırından erişilebilir olmalıdır. Windows'taki tam test için `PHP_BIN` değişkenini taşınabilir `php.exe` yoluna, `MARIADB_BIN` değişkenini `mysql_install_db.exe`, `mysqld.exe`, `mysql.exe` ve `mysqladmin.exe` içeren dizine ayarlayın.

HTTP testleri bu iki değişkenin tanımlı olduğu Windows ortamında geçici bir MariaDB ve PHP sunucusu başlatır. Ayrı veri dizinini doğrular, test sonunda kaldırır ve projenin özel ayarlarını kullanmaz. Diğer ortamlarda HTTP testleri atlanır.
