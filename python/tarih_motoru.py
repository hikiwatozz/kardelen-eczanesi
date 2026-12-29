"""Tek JSON isteği alır. Tarih ve sıralama kararlarının tamamı burada verilir."""
import json
import sys
from datetime import date, datetime, timedelta, timezone
from zoneinfo import ZoneInfo, ZoneInfoNotFoundError

DURUMLAR = {
    "gecmis": "Süresi geçmiş",
    "bugun": "Bugün doluyor",
    "kritik": "Kritik",
    "yaklasiyor": "Yaklaşıyor",
    "takipte": "Takipte",
    "uzak": "60 günden fazla",
}
ARALIKLAR = {"7": 7, "30": 30, "60": 60}
MAKS_GIRDI = 4 * 1024 * 1024
MAKS_CIKTI = 8 * 1024 * 1024


def turkiye_tarihi(an: datetime | None = None) -> date:
    try:
        bolge = ZoneInfo("Europe/Istanbul")
    except ZoneInfoNotFoundError:
        # IANA verisi olmayan Windows kurulumlarında Türkiye'nin güncel sabit ofseti.
        bolge = timezone(timedelta(hours=3))
    if an is None:
        an = datetime.now(timezone.utc)
    if an.tzinfo is None:
        raise ValueError("Saat dilimi gerekli")
    return an.astimezone(bolge).date()


def kalan_gun(skt: date, bugun: date) -> int:
    return (skt - bugun).days


def durum(gun: int) -> str:
    if gun < 0:
        return "gecmis"
    if gun == 0:
        return "bugun"
    if gun <= 7:
        return "kritik"
    if gun <= 30:
        return "yaklasiyor"
    if gun <= 60:
        return "takipte"
    return "uzak"


def arama_metni(metin: str) -> str:
    return metin.translate(str.maketrans("Iİ", "ıi")).lower()


def hesapla(kayitlar: list, filtre="aktif", arama="", yon="artan",
            bugun: date | None = None) -> dict:
    if filtre not in (*DURUMLAR, *ARALIKLAR, "aktif", "depo") or yon not in ("artan", "azalan"):
        raise ValueError("Geçersiz liste seçimi")
    bugun = bugun or turkiye_tarihi()
    sorgu = arama_metni(arama.strip())
    ozet = {k: {"parti": 0, "kutu": 0} for k in ("aktif", *DURUMLAR, *ARALIKLAR)}
    sonuc = []
    for kayit in kayitlar:
        iso = kayit["son_kullanma_tarihi"]
        skt = date.fromisoformat(iso)
        if skt.isoformat() != iso:
            raise ValueError("YYYY-MM-DD bekleniyor")
        gun = kalan_gun(skt, bugun)
        kod = durum(gun)
        kutu = kayit["kutu_sayisi"]
        if type(kutu) is not int or kutu <= 0 or kayit["depoda"] not in (0, 1):
            raise ValueError("Geçersiz stok")
        # Özet, arama ve sayfalama öncesindeki tüm aktif stok içindir.
        if kayit["depoda"]:
            gruplar = ["depo"]
        else:
            gruplar = ["aktif", kod]
            gruplar.extend(k for k, sinir in ARALIKLAR.items() if 0 <= gun <= sinir)
            for grup in gruplar:
                ozet[grup]["parti"] += 1
                ozet[grup]["kutu"] += kutu
        if filtre not in gruplar:
            continue
        if sorgu and not any(sorgu in arama_metni(kayit[k]) for k in ("ilac_adi", "parti_no")):
            continue
        sonuc.append({"id": kayit["id"], "tarih": skt, "gun": gun,
                      "durum": kod, "etiket": DURUMLAR[kod]})

    # Tarihler date nesnesidir. Eşit tarihte küçük ID her iki yönde de önce gelir.
    def anahtar(satir):
        kimlik = satir["id"]
        return satir["tarih"], kimlik if yon == "artan" else -kimlik

    sirali = sorted(sonuc, key=anahtar, reverse=yon == "azalan")
    for satir in sirali:
        del satir["tarih"]
    return {"bugun": bugun.isoformat(), "ozet": ozet, "kayitlar": sirali}


def main() -> int:
    try:
        veri = sys.stdin.buffer.read(MAKS_GIRDI + 1)
        if len(veri) > MAKS_GIRDI:
            raise ValueError("Girdi çok büyük")
        istek = json.loads(veri.decode("utf-8"))
        # Normal çağrıda dışarıdan referans tarihi kabul edilmez.
        sonuc = hesapla(istek["kayitlar"], istek["filtre"], istek["arama"], istek["yon"])
        cikti = json.dumps(sonuc, ensure_ascii=False).encode("utf-8")
        if len(cikti) > MAKS_CIKTI:
            raise ValueError("Çıktı çok büyük")
        sys.stdout.buffer.write(cikti)
        return 0
    except (ValueError, TypeError, KeyError, AttributeError, OverflowError) as hata:
        sys.stderr.buffer.write(f"Tarih motoru: {type(hata).__name__}\n".encode())
        return 1


if __name__ == "__main__":
    sys.exit(main())
