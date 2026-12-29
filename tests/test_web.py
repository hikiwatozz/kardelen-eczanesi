"""Windows'ta geçici MariaDB + PHP. Mevcut sunucuya veya local.php'ye ihtiyaç duymaz."""
import csv
import io
import http.cookiejar
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
import subprocess
import tempfile
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request
from datetime import timedelta
from contextlib import ExitStack

from python.tarih_motoru import turkiye_tarihi
from test_kopru import KOK, PHP, PYTHON
from test_tarih import ORNEKLER


def bos_port():
    with socket.socket() as soket:
        soket.bind(("127.0.0.1", 0))
        return soket.getsockname()[1]


def hazir_bekle(islem, port, log):
    for _ in range(150):
        if islem.poll() is not None:
            break
        try:
            with socket.create_connection(("127.0.0.1", port), timeout=0.1):
                return
        except OSError:
            time.sleep(0.1)
    raise RuntimeError(log.read_text(errors="replace")[-1200:])


def kapat(islem):
    if islem.poll() is None:
        islem.terminate()
        islem.wait(timeout=10)


class Yonlendirme(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


@unittest.skipUnless(os.name == "nt" and os.getenv("MARIADB_BIN") and os.getenv("PHP_BIN"),
                     "Windows test ortamında MARIADB_BIN ve PHP_BIN gerekli")
class WebTesti(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        alan = ExitStack()
        cls.addClassCleanup(alan.close)
        (KOK / "var").mkdir(exist_ok=True)
        gecici = Path(alan.enter_context(tempfile.TemporaryDirectory(dir=KOK / "var")))
        binler = Path(os.environ["MARIADB_BIN"]).resolve()
        veri = gecici / "data"
        db_port = bos_port()
        sifre = secrets.token_hex(20)
        log = gecici / "test.log"
        cikti = alan.enter_context(log.open("wb"))
        kur = subprocess.run([binler / "mysql_install_db.exe", f"--datadir={veri}",
                              f"--port={db_port}", f"--password={sifre}"],
                             cwd=gecici, capture_output=True, timeout=45)
        if kur.returncode:
            raise RuntimeError((kur.stdout + kur.stderr).decode(errors="replace").replace(sifre, "***")[-800:])
        db = subprocess.Popen([binler / "mysqld.exe", "--no-defaults", "--console",
                               f"--basedir={binler.parent}", f"--datadir={veri}", f"--tmpdir={gecici}",
                               "--bind-address=127.0.0.1", f"--port={db_port}", "--skip-name-resolve",
                               "--innodb-buffer-pool-size=32M", "--max-connections=12"],
                              cwd=gecici, stdout=cikti, stderr=cikti)
        alan.callback(kapat, db)
        hazir_bekle(db, db_port, log)
        istemci = ["--no-defaults", "--protocol=tcp", "-h127.0.0.1", f"-P{db_port}", "-uroot"]
        cls.mysql = [binler / "mysql.exe", *istemci, "--default-character-set=utf8mb4", "-BN"]
        cls.ortam = dict(os.environ, MYSQL_PWD=sifre)
        # Veri değişikliği yalnızca bizim başlattığımız sunucuda yapılır.
        if Path(cls.sql("SELECT @@datadir")).resolve() != veri.resolve():
            raise RuntimeError("Beklenmeyen veri dizini")

        def durdur():
            if db.poll() is None:
                subprocess.run([binler / "mysqladmin.exe", *istemci, "shutdown"],
                               env=cls.ortam, capture_output=True, timeout=20)
                db.wait(timeout=10)
        alan.callback(durdur)
        cls.sql("CREATE DATABASE kardelen_test CHARACTER SET utf8mb4")
        cls.mysql.append("kardelen_test")
        cls.sql((KOK / "database/schema.sql").read_text(encoding="utf-8"))
        cls.dizin = gecici
        cls.cli_env = dict(os.environ, TEST_PASS=sifre, TEST_PY=PYTHON)
        shutil.copytree(KOK / "cli", gecici / "cli")
        web = gecici / "web"
        shutil.copytree(KOK / "public", web / "projeler/kardelen")
        shutil.copytree(KOK / "app", gecici / "app", ignore=shutil.ignore_patterns("config"))
        (gecici / "app/config").mkdir()
        cls.betik = gecici / "python/tarih_motoru.py"
        cls.betik.parent.mkdir()
        shutil.copyfile(KOK / "python/tarih_motoru.py", cls.betik)
        (gecici / "app/config/local.php").write_text(
            "<?php return ['user'=>'root','password'=>getenv('TEST_PASS'),"
            f"'dsn'=>'mysql:host=127.0.0.1;port={db_port};dbname=kardelen_test;charset=utf8mb4',"
            "'python'=>getenv('TEST_PY'),'timeout'=>5,'secure_cookie'=>false];", encoding="utf-8")
        port = bos_port()
        cls.url = f"http://127.0.0.1:{port}/projeler/kardelen/index.php"
        php = subprocess.Popen([*PHP, "-d", f"session.save_path={gecici}", "-S",
                                f"127.0.0.1:{port}", "-t", str(web)], cwd=gecici,
                               env=dict(os.environ, KARDELEN_ROOT=str(gecici), TEST_PASS=sifre, TEST_PY=PYTHON),
                               stdout=cikti, stderr=cikti)
        alan.callback(kapat, php)
        hazir_bekle(php, port, log)
        cls.log = log

    @classmethod
    def sql(cls, sql, hata=False):
        p = subprocess.run(cls.mysql, input=sql.encode(), capture_output=True, env=cls.ortam, timeout=10)
        if bool(p.returncode) != hata:
            raise AssertionError(p.stderr.decode(errors="replace")[:300] or "SQL hata vermeliydi")
        return p.stdout.decode().strip()

    @classmethod
    def demo(cls, hata=False):
        p = subprocess.run([*PHP, str(cls.dizin / "cli/demo.php")], cwd=cls.dizin,
                           env=cls.cli_env, capture_output=True, timeout=15)
        if bool(p.returncode) != hata:
            raise AssertionError(p.stderr.decode(errors="replace")[:300] or "Demo hata vermeliydi")
        return p.stdout.decode()

    def csv_al(self, **params):
        url = self.url + "?" + urllib.parse.urlencode(dict(csv=1, **params))
        with self.tarayici.open(url, timeout=10) as sonuc:
            self.assertEqual(sonuc.headers.get_content_type(), "text/csv")
            icerik = sonuc.read()
            self.assertTrue(icerik.startswith(b"\xef\xbb\xbf"))
            self.assertIn(self.bugun.isoformat(), sonuc.headers["Content-Disposition"])
            satirlar = list(csv.reader(io.StringIO(icerik.decode("utf-8-sig")), delimiter=";"))
        self.assertEqual(satirlar[0], ["İlaç adı", "Parti numarası", "Raf kodu", "Kutu sayısı", "SKT",
                                       "Kalan gün", "Durum", "Açıklama", "Depoya ayrılma zamanı"])
        self.assertTrue(all(len(s) == 9 for s in satirlar))
        return satirlar[1:]

    def setUp(self):
        self.sql("TRUNCATE TABLE ilac_partileri")
        self.cerez = http.cookiejar.CookieJar()
        self.tarayici = urllib.request.build_opener(urllib.request.ProxyHandler({}), Yonlendirme(),
                                                    urllib.request.HTTPCookieProcessor(self.cerez))
        self.csrf = re.search('name="csrf" value="([a-f0-9]+)"', self.get()).group(1)
        self.bugun = turkiye_tarihi()
        self.form = dict(islem="ekle", ilac_adi="Çiçek İlacı", parti_no="İŞ-01",
                         son_kullanma_tarihi=str(self.bugun), kutu_sayisi="14", raf_kodu="R-1")

    def istek(self, url, kod, veri=None):
        try:
            sonuc = self.tarayici.open(url, veri, timeout=10)
        except urllib.error.HTTPError as hata:
            sonuc = hata
        with sonuc:
            html = sonuc.read().decode()
            self.assertEqual(sonuc.code, kod, self.log.read_text(errors="replace")[-700:])
            if kod == 303:
                self.assertEqual(sonuc.headers["Location"], "index.php")
            return html

    def get(self, kod=200, **params):
        return self.istek(self.url + "?" + urllib.parse.urlencode(params), kod)

    def post(self, kod=303, **params):
        veri = urllib.parse.urlencode(dict(csrf=self.csrf) | params).encode()
        self.istek(self.url, kod, veri)

    def ekle(self, **params):
        self.post(**(self.form | params))

    def test_pdo_sayisal_turlerinin_http_esdegerligi(self):
        self.demo()
        # Geçici uygulama kopyasında hem gerçek PDO tipini hem uçtan uca yanıtı kontrol et.
        dosya = self.dizin / "app/database/baglanti.php"
        asil = dosya.read_bytes()
        gorunumler = []
        try:
            for bayrak, tur in [("false", "integer"), ("true", "string")]:
                kontrol = f"""
    $db->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, {bayrak});
    $ham = $db->query('SELECT id,kutu_sayisi,depoda FROM ilac_partileri LIMIT 1')->fetch();
    foreach ($ham as $sayi) {{
        if (gettype($sayi) !== '{tur}') throw new RuntimeException('Beklenmeyen PDO türü');
    }}
    return $db;"""
                self.assertIn(b"return $db;", asil)
                dosya.write_bytes(asil.replace(b"return $db;", kontrol.encode()))
                gorunumler.append((self.get(), self.get(ekran="detay", id=1), self.get(ekran="depo"),
                                   self.csv_al(ekran="ilaclar"), self.csv_al(ekran="depo")))
        finally:
            dosya.write_bytes(asil)
        self.assertEqual(gorunumler[0], gorunumler[1])
        ana, _, _, aktif, depo = gorunumler[0]
        self.assertIn("Aktif parti<strong>95</strong>", ana)
        self.assertEqual((len(aktif), len(depo)), (95, 5))
        gunler = [int(s[5]) for s in aktif]
        self.assertEqual(gunler, sorted(gunler))

    def test_sema(self):
        self.assertEqual(self.sql("SHOW COLUMNS FROM ilac_partileri LIKE 'son_kullanma_tarihi'").split()[1], "date")
        for kutu, depo in [(0, 0), (-2, 0), (1, 1)]:
            self.sql("INSERT INTO ilac_partileri (ilac_adi,parti_no,son_kullanma_tarihi,kutu_sayisi,depoda)"
                     f" VALUES ('Test','A','2026-01-01',{kutu},{depo})", hata=True)

    def test_otomatik_tarih(self):
        self.ekle()
        html = self.get(bugun="2000-01-01", filtre="bugun")
        self.assertIn(f'datetime="{self.bugun}"', html)
        self.assertIn("İŞ-01", html)

    def test_alt_dizin_ve_ozel_dosyalar(self):
        kok = self.url.rsplit("/", 1)[0]
        self.assertIn("Kardelen Eczanesi", self.istek(kok + "/", 200))
        self.assertIn("window.print()", self.istek(kok + "/assets/js/yazdir.js", 200))
        self.istek(kok + "/app/config/local.php", 404)
        self.istek(kok + "/database/schema.sql", 404)
        self.istek(kok + "/python/tarih_motoru.py", 404)

    def test_ornekler_ve_siralama(self):
        for ad, no, skt, kutu in ORNEKLER:
            self.ekle(ilac_adi=ad, parti_no=no, son_kullanma_tarihi=skt, kutu_sayisi=kutu)
        html = self.get(ekran="ilaclar")
        self.assertIn("3 parti", html)
        self.assertIn("Toplam kutu<strong>22</strong>", self.get())
        self.assertLess(html.index("C510"), html.index("B077"))
        self.assertLess(html.index("B077"), html.index("A231"))

    def test_ayni_ilac_ve_tekrar(self):
        self.ekle()
        self.ekle(parti_no="İŞ-02")
        self.ekle(ilac_adi="  çiçek ilacı ")
        self.assertIn("zaten kayıtlı", self.get())
        self.assertEqual(self.sql("SELECT COUNT(*) FROM ilac_partileri"), "2")
        self.ekle(id=2, islem="duzenle")
        self.assertIn("zaten kayıtlı", self.get())

    def test_gecersiz_form(self):
        for sayi in ("-1", "0", "1.2", "1e2", "abc", "2147483648", ""):
            self.ekle(kutu_sayisi=sayi)
        self.ekle(son_kullanma_tarihi="2026-02-29")
        self.ekle(ilac_adi=" ")
        self.ekle(parti_no="a" * 61)
        self.assertEqual(self.sql("SELECT COUNT(*) FROM ilac_partileri"), "0")

    def test_duzenle_goruntule(self):
        self.ekle()
        self.ekle(id=1, islem="duzenle", kutu_sayisi=9, aciklama="Üst raf", raf_kodu="A-7")
        html = self.get(ekran="detay", id=1)
        for deger in ("Üst raf", "A-7", "<dd>9</dd>", "Bugün doluyor"):
            self.assertIn(deger, html)
        self.get(id=999, kod=400)

    def test_depo_geri_ve_yeniden_hesaplama(self):
        self.ekle()
        self.post(islem="ayir", id=1, onay="evet")
        self.assertNotIn("İŞ-01", self.get())
        self.assertIn("Aktif parti<strong>0</strong>", self.get())
        self.assertIn("Toplam kutu<strong>0</strong>", self.get())
        self.assertIn("İŞ-01", self.get(filtre="depo"))
        self.assertEqual(self.sql("SELECT depoya_ayrilma_zamani IS NOT NULL FROM ilac_partileri"), "1")
        self.ekle(id=1, islem="duzenle", son_kullanma_tarihi=str(self.bugun - timedelta(days=1)))
        self.post(islem="geri", id=1, onay="evet")
        self.assertIn("İŞ-01", self.get(filtre="gecmis"))
        self.assertNotIn("İŞ-01", self.get(filtre=60))
        self.assertEqual(self.sql("SELECT depoya_ayrilma_zamani IS NULL FROM ilac_partileri"), "1")

    def test_silme_onayi_ve_csrf(self):
        self.ekle()
        self.post(islem="sil", id=1, onay="evet", csrf="yanlis", kod=403)
        self.post(islem="sil", id=1)
        self.assertIn("Silme onayı gerekli", self.get())
        self.assertIn("İŞ-01", self.get(islem="sil", id=1, onay="evet"))
        self.post(islem="sil", id=1, onay="evet")
        self.assertEqual(self.sql("SELECT COUNT(*) FROM ilac_partileri"), "0")

    def test_metin_ve_oturum(self):
        self.ekle(ilac_adi="<script>alert(1)</script>", aciklama="</textarea><img>")
        html = self.get(id=1)
        self.assertIn("&lt;script&gt;", html)
        self.assertNotIn("</textarea><img>", html)
        self.assertNotIn("İŞ-01", self.get(arama="' OR 1=1 --"))
        self.assertNotIn("<script>", self.get(arama="<script>"))
        cerez = next(iter(self.cerez))
        self.assertTrue(cerez.has_nonstandard_attr("HttpOnly"))
        self.assertEqual(cerez.path, "/projeler/kardelen/")
        self.assertEqual(cerez.get_nonstandard_attr("SameSite"), "Lax")
        self.get(kod=400, filtre="bilinmeyen")

    def test_filtre_arama_sayfa_ve_yazdirma(self):
        gunler = [61, -1, 60, 0, *range(1, 21)]
        for gun in gunler:
            self.ekle(parti_no=f"ŞX{gun:02}", son_kullanma_tarihi=str(self.bugun + timedelta(days=gun)))
        self.ekle(ilac_adi="Başka", parti_no="A777")
        secim = dict(arama="çiçek ilacı", filtre=60, yon="azalan")
        ilk = self.get(**secim)
        self.assertIn("22 parti", ilk)
        ozet = self.get()
        self.assertIn("Aktif parti<strong>25</strong>", ozet)
        self.assertIn("Toplam kutu<strong>350</strong>", ozet)
        self.assertEqual(re.findall(r'class="batch">ŞX(\d+)</td>', ilk), ["60", *[f"{i:02}" for i in range(20, 6, -1)]])
        ikinci = self.get(**secim, sayfa=2)
        self.assertEqual(re.findall(r'class="batch">ŞX(\d+)</td>', ikinci), ["06", "05", "04", "03", "02", "01", "00"])
        self.assertEqual(self.get(**secim, yazdir=1, sayfa=2).count('class="batch">ŞX'), 22)
        self.assertIn("ŞX01", self.get(arama="şx01", filtre="kritik"))
        self.assertNotIn("ŞX01", self.get(arama="şx01", filtre="takipte"))

    def test_sorted_ekran_etkisi(self):
        self.ekle(parti_no="ERKEN")
        self.ekle(parti_no="GEC", son_kullanma_tarihi=str(self.bugun + timedelta(days=1)))
        normal = self.get()
        self.assertLess(normal.index("ERKEN"), normal.index("GEC"))
        # Yalnızca geçici kopyada sorted sonucunu tersine çevir.
        asil = self.betik.read_bytes()
        try:
            self.betik.write_bytes(b"import builtins\nsorted = lambda *a, **kw: builtins.sorted(*a, **kw)[::-1]\n" + asil)
            ters = self.get()
            self.assertGreater(ters.index("ERKEN"), ters.index("GEC"))
        finally:
            self.betik.write_bytes(asil)

    def test_motor_yoksa_hata(self):
        gecici = self.betik.with_suffix(".kapali")
        self.betik.rename(gecici)
        try:
            html = self.get(kod=503)
            self.assertIn("Stok bilgileri", html)
            self.assertNotIn("python", html.lower())
            self.assertIn("Kardelen:", self.log.read_text(errors="replace"))
        finally:
            gecici.rename(self.betik)

    def test_depo_onayi_zorunlu(self):
        self.ekle()
        self.post(islem="ayir", id=1)
        self.assertEqual(self.sql("SELECT depoda FROM ilac_partileri"), "0")
        self.post(islem="ayir", id=1, onay="evet")
        self.post(islem="geri", id=1)
        self.assertEqual(self.sql("SELECT depoda FROM ilac_partileri"), "1")

    def test_panel_ve_araliklar(self):
        for gun in (-1, 0, 1, 7, 8, 30, 31, 35, 43, 50, 60, 61):
            self.ekle(parti_no=f"S{gun}", son_kullanma_tarihi=str(self.bugun + timedelta(days=gun)))
        html = self.get()
        self.assertIn("60 gün içinde<strong>10</strong>", html)
        self.assertIn("Süresi geçmiş<strong>1</strong>", html)
        self.assertEqual(html.count('class="batch"'), 8)
        self.assertEqual(html.count('class="priority-item"'), 3)
        self.assertEqual(re.findall(r'</i>[^<]+<b>(\d+)</b>', html), ["1", "1", "2", "2", "5", "1"])
        for filtre, adet in [(7, 3), (30, 5), (60, 10), ("gecmis", 10)]:
            html = self.get(ekran="yaklasan", filtre=filtre)
            self.assertEqual(html.count('class="batch"'), adet)
            self.assertNotIn(">S-1<", html)
            self.assertNotIn(">S61<", html)

    def test_bos_ekranlar(self):
        self.assertIn("Henüz aktif stokta parti yok", self.get())
        self.assertIn("Arama sonucu bulunamadı", self.get(ekran="ilaclar", arama="Çiçek"))
        self.assertIn("Depoya ayrılan parti yok", self.get(ekran="depo"))
        self.assertIn("Süresi geçen parti yok", self.get(ekran="gecmis"))

    def test_form_degerleri_korunur(self):
        self.ekle()
        self.ekle(aciklama="Üst raf <not>", raf_kodu="R-55")
        html = self.get(ekran="ekle")
        for deger in ("zaten kayıtlı", "Üst raf &lt;not&gt;", "R-55", "İŞ-01", "Çiçek İlacı"):
            self.assertIn(deger, html)

    def test_demo_kurulum_ve_tekrar(self):
        self.assertIn("100 kurgusal", self.demo())
        self.assertEqual(self.sql("SELECT COUNT(*), SUM(depoda) FROM ilac_partileri"), "100\t5")
        for ad, no, skt, kutu in ORNEKLER:
            self.assertEqual(self.sql("SELECT ilac_adi,son_kullanma_tarihi,kutu_sayisi,depoda "
                                      f"FROM ilac_partileri WHERE parti_no='{no}'"), f"{ad}\t{skt}\t{kutu}\t0")
        veri = self.sql("SELECT * FROM ilac_partileri ORDER BY id")
        self.assertIn("boş değil", self.demo())
        self.get()
        self.assertEqual(self.sql("SELECT * FROM ilac_partileri ORDER BY id"), veri)
        self.istek(self.url.rsplit("/", 1)[0] + "/cli/demo.php", 404)

    def test_demo_rollback(self):
        # Yirminci satırda zorunlu hata. Önceki satırlar da geri alınmalı.
        self.sql("CREATE TRIGGER test_hata BEFORE INSERT ON ilac_partileri FOR EACH ROW "
                 "SET NEW.kutu_sayisi=IF(NEW.parti_no='K020',-1,NEW.kutu_sayisi)")
        try:
            self.demo(hata=True)
            self.assertEqual(self.sql("SELECT COUNT(*) FROM ilac_partileri"), "0")
        finally:
            self.sql("DROP TRIGGER test_hata")

    def test_demo_mevcut_kayit(self):
        self.ekle()
        self.assertIn("boş değil", self.demo())
        self.assertEqual(self.sql("SELECT parti_no FROM ilac_partileri"), "İŞ-01")

    def test_demo_sinirlar_ve_panel(self):
        self.demo()
        gunler = [int(s[5]) for s in self.csv_al(ekran="ilaclar")]
        self.assertTrue({-1, 0, 1, 7, 8, 30, 31, 60, 61}.issubset(gunler))
        html = self.get()
        self.assertEqual(re.findall(r'class="counter">(\d+)', html), ["55", "15"])
        self.assertEqual(re.findall(r'</i>[^<]+<b>(\d+)</b>', html), ["15", "3", "12", "20", "20", "25"])
        self.assertEqual(html.count('class="priority-item"'), 4)
        self.assertEqual(len(self.csv_al(ekran="yaklasan", filtre=7)), 15)
        self.assertEqual(len(self.csv_al(ekran="yaklasan", filtre=30)), 35)

    def test_rapor_tum_sayfalar(self):
        self.demo()
        once = self.sql("SELECT * FROM ilac_partileri ORDER BY id")
        for ekran, adet in [("ilaclar", 95), ("yaklasan", 55), ("gecmis", 15), ("depo", 5)]:
            secim = dict(ekran=ekran, sayfa=2)
            tablo = self.csv_al(**secim)
            html = self.get(**secim, yazdir=1)
            self.assertEqual(len(tablo), adet)
            self.assertEqual(html.count('class="square"'), adet)
            self.assertIn(f"{sum(int(s[3]) for s in tablo)} kutu", html)
            self.assertEqual(re.findall(r'class="batch">([^<]+)</td>', html), [s[1] for s in tablo])
            self.assertTrue(all(bool(s[8]) == (ekran == "depo") for s in tablo))
        self.assertEqual(self.sql("SELECT * FROM ilac_partileri ORDER BY id"), once)

    def test_rapor_filtre_sira_ve_arama(self):
        self.demo()
        for kod, alt, ust, adet in [("gecmis", -9999999, -1, 15), ("bugun", 0, 0, 3),
                                   ("kritik", 1, 7, 12), ("yaklasiyor", 8, 30, 20),
                                   ("takipte", 31, 60, 20), ("uzak", 61, 9999999, 25)]:
            secim = dict(ekran="ilaclar", filtre=kod, yon="azalan")
            veri = self.csv_al(**secim)
            self.assertEqual(len(veri), adet)
            gunler = [int(s[5]) for s in veri]
            self.assertTrue(all(alt <= g <= ust for g in gunler))
            self.assertEqual(gunler, sorted(gunler, reverse=True))
            self.assertEqual(re.findall(r'class="batch">([^<]+)</td>', self.get(**secim, yazdir=1)),
                             [s[1] for s in veri])
        secim = dict(ekran="yaklasan", filtre=60, arama="K0", yon="azalan", sayfa=2)
        veri = self.csv_al(**secim)
        self.assertTrue(all("K0" in s[1] for s in veri))
        self.assertGreater(len(veri), 15)
        self.assertEqual(re.findall(r'class="batch">([^<]+)</td>', self.get(**secim)),
                         [s[1] for s in veri[15:30]])
        self.assertEqual(re.findall(r'class="batch">([^<]+)</td>', self.get(**secim, yazdir=1)),
                         [s[1] for s in veri])

    def test_csv_kacis_ve_formul(self):
        self.ekle(ilac_adi="=2+3", parti_no="+TEST", raf_kodu="-AA", aciklama="\u200b@TEST")
        self.ekle(parti_no="Ç-123", aciklama='Çiçek; "üst raf"\nİkinci satır')
        veri = self.csv_al(ekran="ilaclar")
        self.assertEqual(veri[0][0:3], ["'=2+3", "'+TEST", "'-AA"])
        self.assertEqual(veri[0][7], "'\u200b@TEST")
        self.assertEqual(veri[1][0], "Çiçek İlacı")
        self.assertEqual(veri[1][7], 'Çiçek; "üst raf"\nİkinci satır')

    def test_bos_rapor(self):
        self.assertEqual(self.csv_al(ekran="depo"), [])
        self.assertIn("0 kutu", self.get(ekran="gecmis", yazdir=1))
        self.assertIn("uygun kayıt bulunamadı", self.get(ekran="ilaclar", arama="yok", yazdir=1))
        self.get(ekran="genel", csv=1, kod=400)
        self.get(ekran="ilaclar", csv=1, yazdir=1, kod=400)
