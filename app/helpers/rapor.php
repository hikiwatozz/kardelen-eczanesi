<?php
declare(strict_types=1);

const RAPORLAR = [
    'ilaclar' => 'tum-ilaclar', 'yaklasan' => 'yaklasanlar',
    'gecmis' => 'suresi-gecenler', 'depo' => 'depoya-ayrilanlar',
];

function filtreAdi(string $filtre): string
{
    return match ($filtre) {
        'kritik' => 'Kritik · 1–7 gün', 'yaklasiyor' => 'Yaklaşıyor · 8–30 gün',
        'takipte' => 'Takipte · 31–60 gün', 'uzak' => '61+ gün',
        default => FILTRELER[$filtre],
    };
}

function raporDurumu(array $satir): string
{
    return $satir['depoda'] ? 'Depoya ayrıldı' : $satir['etiket'];
}

function csvMetni(?string $metin): string
{
    $metin ??= '';
    // Başta görünmeyen karakterler olsa bile formül benzeri metni sabitle.
    if (preg_match('/^[\p{Z}\p{C}]*[=+@\-＝＋＠－]|^[\t\r\n]/u', $metin)) {
        return "'" . $metin;
    }
    return $metin;
}

function csvIndir(string $ekran, array $sonuc): never
{
    $ad = 'kardelen-' . RAPORLAR[$ekran] . '-' . $sonuc['bugun'] . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $ad . '"');
    $cikti = fopen('php://output', 'wb');
    fwrite($cikti, "\xEF\xBB\xBF");
    $yaz = static fn(array $alanlar) => fputcsv($cikti, $alanlar, ';', '"', '', "\r\n");
    $yaz(['İlaç adı', 'Parti numarası', 'Raf kodu', 'Kutu sayısı', 'SKT',
          'Kalan gün', 'Durum', 'Açıklama', 'Depoya ayrılma zamanı']);
    foreach ($sonuc['liste'] as $satir) {
        // Negatif kalan gün sayısal kalır. Serbest metinler ayrı korunur.
        $yaz([csvMetni($satir['ilac_adi']), csvMetni($satir['parti_no']), csvMetni($satir['raf_kodu']),
            $satir['kutu_sayisi'], tarih($satir['son_kullanma_tarihi']), $satir['gun'],
            raporDurumu($satir), csvMetni($satir['aciklama']),
            $satir['depoda'] ? zaman($satir['depoya_ayrilma_zamani']) : '']);
    }
    fclose($cikti);
    exit;
}
