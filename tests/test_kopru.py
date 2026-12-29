"""PHP CLI ile gerçek proc_open çağrıları. Windows'ta yalnızca taşınabilir PHP kullanılır."""
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
from datetime import timedelta

from python.tarih_motoru import turkiye_tarihi
from test_tarih import parti

KOK = Path(__file__).resolve().parents[1]
PYTHON = sys.executable
PHP = [os.environ.get("PHP_BIN", "php")]
if os.name == "nt" and "PHP_BIN" in os.environ:
    PHP += ["-n", "-d", "extension_dir=" + str(Path(PHP[0]).parent / "ext"),
            "-d", "extension=mbstring", "-d", "extension=pdo_mysql"]


class KopruTesti(unittest.TestCase):
    def stok_sonuclari(self, listeler):
        p = subprocess.run([*PHP, "tests/stok.php", PYTHON], cwd=KOK,
                           input=json.dumps(listeler).encode(), capture_output=True, timeout=20)
        self.assertEqual(p.returncode, 0, p.stderr.decode(errors="replace"))
        return json.loads(p.stdout)

    def test_stok_sayi_metin_ve_karisik(self):
        sayilar = [parti(10, 5, 14), parti(2, 5, 3), parti(1, 1, 2), parti(4, 0, 5, 1)]
        metin = [dict(s, id=str(s["id"]), kutu_sayisi=str(s["kutu_sayisi"]),
                      depoda=str(s["depoda"])) for s in sayilar]
        karisik = [sayilar[0], metin[1], dict(metin[2], depoda=0), dict(sayilar[3], depoda="1")]
        ilk, ikinci, ucuncu = self.stok_sonuclari([sayilar, metin, karisik])
        self.assertEqual(ilk, ikinci)
        self.assertEqual(ilk, ucuncu)
        self.assertEqual([s["id"] for s in ilk["liste"]], [1, 2, 10])
        self.assertEqual(ilk["ozet"]["aktif"], {"parti": 3, "kutu": 19})
        for s in ikinci["liste"]:
            for alan in ("id", "kutu_sayisi", "depoda"):
                self.assertIs(type(s[alan]), int)

    def test_stok_ust_sinirlar(self):
        s = parti(1, 0) | {"id": "4294967295", "kutu_sayisi": "2147483647"}
        sonuc = self.stok_sonuclari([[s]])[0]["liste"][0]
        self.assertEqual((sonuc["id"], sonuc["kutu_sayisi"]), (4294967295, 2147483647))

    def test_stok_gecersiz_degerler(self):
        ortak = [None, False, True, "", " ", " 1", "1\n", "1.0", 1.0, "3x", "1e2", -1, "-1", "9" * 40]
        hatalar = {"id": [0, "0", 4294967296, "4294967296"],
                   "kutu_sayisi": [0, "0", 2147483648, "2147483648"], "depoda": [2, "2", "01"]}
        durumlar = [(alan, v) for alan, ozel in hatalar.items() for v in ortak + ozel]
        sonuclar = self.stok_sonuclari([[parti(1, 0) | {alan: v}] for alan, v in durumlar])
        for (alan, deger), sonuc in zip(durumlar, sonuclar, strict=True):
            with self.subTest(alan=alan, deger=deger):
                self.assertEqual(sonuc, "Geçersiz stok alanı: " + alan)

    def calistir(self, veri, kod=None, sure=5):
        with tempfile.TemporaryDirectory() as dizin:
            betik = KOK / "python/tarih_motoru.py"
            if kod is not None:
                betik = Path(dizin) / "deneme.py"
                betik.write_text(kod, encoding="utf-8")
            sonuc = subprocess.run([*PHP, "tests/motor.php", PYTHON, str(betik), str(sure)],
                                   cwd=KOK, input=json.dumps(veri).encode(),
                                   capture_output=True, timeout=12)
            return sonuc.returncode, (sonuc.stderr or sonuc.stdout).decode("utf-8")

    def test_buyuk_toplu_cagri(self):
        # Yalnızca bellekte, boru tamponunu aşan bir ileti üret.
        bugun = turkiye_tarihi()
        kayitlar = [parti(i, 0) | {"son_kullanma_tarihi": str(bugun - timedelta(days=i))}
                    for i in range(1, 1001)]
        kod, metin = self.calistir(kayitlar)
        self.assertEqual(kod, 0, metin[:150])
        veri = json.loads(metin)
        self.assertEqual([s["id"] for s in veri["kayitlar"]], list(range(1000, 0, -1)))
        self.assertEqual(veri["kayitlar"][0]["etiket"], "Süresi geçmiş")

    def test_motor_cikis_kodu(self):
        kod, metin = self.calistir([], "raise SystemExit(17)")
        self.assertEqual(kod, 1)
        self.assertIn("17", metin)

    def test_gecersiz_json(self):
        self.assertEqual(self.calistir([], "print('bozuk')")[0], 1)

    def test_gecersiz_yapi(self):
        self.assertEqual(self.calistir([], "print('{}')")[0], 1)

    def test_zaman_asimi(self):
        kod, metin = self.calistir([], "import time; time.sleep(15)", 0.3)
        self.assertEqual(kod, 1)
        self.assertIn("zaman", metin)

    def test_girdi_siniri(self):
        self.assertIn("girdi", self.calistir(["a" * 4194304])[1])

    def test_cikti_siniri(self):
        self.assertIn("sınırı", self.calistir([], "print('x' * 8388609)")[1])

    def test_hata_siniri(self):
        self.assertIn("sınırı", self.calistir([], "import sys; sys.stderr.write('x' * 9000)")[1])

    def test_gercek_motor_gecersiz_tarih(self):
        kod, metin = self.calistir([parti(1, 2) | {"son_kullanma_tarihi": "2026-02-30"}])
        self.assertEqual(kod, 1)
        self.assertIn("ValueError", metin)
