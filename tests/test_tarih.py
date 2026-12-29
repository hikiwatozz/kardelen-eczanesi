import unittest
from datetime import date, datetime, timedelta, timezone
from unittest.mock import patch
from zoneinfo import ZoneInfoNotFoundError

from python import tarih_motoru as motor

BUGUN = date(2026, 11, 20)
ORNEKLER = [
    ("Parol 500 mg", "A231", "2026-12-12", 14),
    ("Augmentin 1 g", "B077", "2026-11-20", 6),
    ("Majezik", "C510", "2026-10-01", 2),
]


def parti(i, gun, kutu=1, depo=0):
    return dict(id=i, ilac_adi="İlaç Çiçeği", parti_no=f"Ş{i}",
                son_kullanma_tarihi=(BUGUN + timedelta(days=gun)).isoformat(),
                kutu_sayisi=kutu, depoda=depo)


def liste(kayitlar, **secim):
    return motor.hesapla(kayitlar, bugun=BUGUN, **secim)["kayitlar"]


class TarihTesti(unittest.TestCase):
    def test_durum_sinirlari(self):
        sinirlar = {-1: "gecmis", 0: "bugun", 1: "kritik", 7: "kritik",
                    8: "yaklasiyor", 30: "yaklasiyor", 31: "takipte",
                    60: "takipte", 61: "uzak"}
        satirlar = liste([parti(i, g) for i, g in enumerate(reversed(sinirlar), 1)])
        self.assertEqual([(s["gun"], s["durum"]) for s in satirlar], list(sinirlar.items()))

    def test_araliklar(self):
        gunler = [-1, 0, 1, 7, 8, 30, 31, 60, 61]
        kayitlar = [parti(i, g) for i, g in enumerate(gunler, 1)]
        for aralik, son in [("7", 4), ("30", 6), ("60", 8)]:
            with self.subTest(aralik=aralik):
                self.assertEqual([s["gun"] for s in liste(kayitlar, filtre=aralik)], gunler[1:son])
        self.assertEqual([s["gun"] for s in liste(kayitlar, filtre="gecmis")], [-1])

    def test_ogretmen_kayitlari(self):
        kayitlar = [dict(id=i, ilac_adi=ad, parti_no=no, son_kullanma_tarihi=skt,
                         kutu_sayisi=kutu, depoda=0)
                    for i, (ad, no, skt, kutu) in enumerate(ORNEKLER, 1)]
        veri = motor.hesapla(kayitlar, bugun=BUGUN)
        self.assertEqual([s["gun"] for s in veri["kayitlar"]], [-50, 0, 22])
        self.assertEqual(veri["ozet"]["aktif"], {"parti": 3, "kutu": 22})
        self.assertEqual(veri["ozet"]["60"], {"parti": 2, "kutu": 20})

    def test_ay_sonu(self):
        self.assertEqual(motor.kalan_gun(date(2026, 5, 1), date(2026, 4, 30)), 1)

    def test_yil_gecisi(self):
        self.assertEqual(motor.kalan_gun(date(2027, 1, 1), date(2026, 12, 31)), 1)

    def test_artik_yil(self):
        self.assertEqual(motor.kalan_gun(date(2024, 3, 1), date(2024, 2, 28)), 2)

    def test_gecersiz_tarih(self):
        for deger in ("2025-02-29", "2026-04-31", "20261225", "2026-W07-1", ""):
            with self.assertRaises(ValueError):
                liste([parti(1, 0) | {"son_kullanma_tarihi": deger}])

    def test_istanbul_gece_yarisi(self):
        an = datetime(2026, 12, 31, 21, tzinfo=timezone.utc)
        self.assertEqual(motor.turkiye_tarihi(an), date(2027, 1, 1))
        self.assertEqual(motor.turkiye_tarihi(an - timedelta(seconds=1)), date(2026, 12, 31))

    def test_windows_bolge_verisi_yok(self):
        with patch.object(motor, "ZoneInfo", side_effect=ZoneInfoNotFoundError):
            an = datetime(2026, 1, 1, 16, tzinfo=timezone(timedelta(hours=-5)))
            self.assertEqual(motor.turkiye_tarihi(an), date(2026, 1, 2))

    def test_sorted_tarih_nesnesi_ve_sonucu(self):
        kayitlar = [parti(1, 20), parti(2, 0), parti(3, 10)]

        def izlenen_sorted(veri, *, key, reverse):
            self.assertTrue(all(type(key(s)[0]) is date for s in veri))
            return sorted(veri, key=key, reverse=not reverse)

        with patch.object(motor, "sorted", side_effect=izlenen_sorted, create=True) as iz:
            self.assertEqual([s["id"] for s in liste(kayitlar)], [1, 3, 2])
            iz.assert_called_once()
        self.assertEqual([s["id"] for s in liste(kayitlar)], [2, 3, 1])

    def test_esit_tarihler(self):
        for yon in ("artan", "azalan"):
            self.assertEqual([s["id"] for s in liste([parti(8, 3), parti(2, 3)], yon=yon)], [2, 8])

    def test_bos_liste(self):
        veri = motor.hesapla([])
        self.assertEqual(veri["kayitlar"], [])
        self.assertTrue(all(v == {"parti": 0, "kutu": 0} for v in veri["ozet"].values()))

    def test_depo_ve_ozet(self):
        kayitlar = [parti(1, 1, 4), parti(2, 0, 7, 1), parti(3, 61, 8)]
        veri = motor.hesapla(kayitlar, filtre="depo", bugun=BUGUN)
        self.assertEqual([s["id"] for s in veri["kayitlar"]], [2])
        self.assertEqual(veri["ozet"]["aktif"], {"parti": 2, "kutu": 12})
        self.assertEqual(veri["ozet"]["7"], {"parti": 1, "kutu": 4})

    def test_turkce_arama(self):
        kayitlar = [parti(1, 1), parti(2, 9)]
        self.assertEqual(len(liste(kayitlar, arama="ilaç çiçeĞİ")), 2)
        self.assertEqual(liste(kayitlar, arama="ş2")[0]["id"], 2)
        self.assertEqual(liste(kayitlar, arama="ş2", filtre="kritik"), [])

    def test_gecersiz_kutu(self):
        for kutu in (-2, 0, 1.5, "7", True):
            with self.assertRaises(ValueError):
                liste([parti(1, 1, kutu)])
