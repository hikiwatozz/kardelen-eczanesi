<?php
declare(strict_types=1);

const DURUMLAR = ['gecmis', 'bugun', 'kritik', 'yaklasiyor', 'takipte', 'uzak'];
const FILTRELER = [
    'aktif' => 'Tüm aktif stok', '7' => '0–7 gün', '30' => '0–30 gün', '60' => '0–60 gün',
    'gecmis' => 'Süresi geçmiş', 'bugun' => 'Bugün doluyor', 'kritik' => 'Kritik',
    'yaklasiyor' => 'Yaklaşıyor', 'takipte' => 'Takipte', 'uzak' => '60 günden fazla',
    'depo' => 'Depoya ayrılanlar',
];

function gecerliTarih(string $tarih): bool
{
    return preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D', $tarih, $es)
        && checkdate((int)$es[2], (int)$es[3], (int)$es[1]);
}

function metin(mixed $deger, int $sinir, bool $zorunlu = true): string
{
    if (!is_string($deger) || !mb_check_encoding($deger, 'UTF-8')) {
        throw new DomainException('Geçerli bir metin girin.');
    }
    $deger = preg_replace('/^\s+|\s+$/u', '', $deger);
    if (($zorunlu && $deger === '') || mb_strlen($deger, 'UTF-8') > $sinir
        || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $deger)) {
        throw new DomainException("Zorunlu alanları ve $sinir karakter sınırını kontrol edin.");
    }
    return $deger;
}

function pozitif(mixed $deger, string $alan, int $ust = 2147483647): int
{
    if (!is_string($deger) || !preg_match('/^[1-9]\d{0,9}$/D', $deger) || (int)$deger > $ust) {
        throw new DomainException("$alan için 1 ile $ust arasında bir tam sayı girin.");
    }
    return (int)$deger;
}

function partiVerisi(array $form): array
{
    $tarih = $form['son_kullanma_tarihi'] ?? null;
    if (!is_string($tarih) || !gecerliTarih($tarih)) {
        throw new DomainException('Geçerli bir son kullanma tarihi girin.');
    }
    $raf = metin($form['raf_kodu'] ?? '', 40, false);
    $not = metin($form['aciklama'] ?? '', 1000, false);
    return [
        metin($form['ilac_adi'] ?? '', 150),
        metin($form['parti_no'] ?? '', 60),
        $tarih, pozitif($form['kutu_sayisi'] ?? null, 'Kutu sayısı'),
        $raf === '' ? null : $raf, $not === '' ? null : $not,
    ];
}

function listeSecimi(array $sorgu): array
{
    $filtre = $sorgu['filtre'] ?? 'aktif';
    $yon = $sorgu['yon'] ?? 'artan';
    if (!is_string($filtre) || !isset(FILTRELER[$filtre]) || !in_array($yon, ['artan', 'azalan'], true)) {
        throw new DomainException('Geçersiz liste seçimi.');
    }
    $arama = metin($sorgu['arama'] ?? '', 150, false);
    $sayfa = pozitif($sorgu['sayfa'] ?? '1', 'Sayfa');
    return compact('filtre', 'yon', 'arama', 'sayfa');
}
