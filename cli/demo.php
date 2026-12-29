<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/helpers/dogrulama.php';
require __DIR__ . '/../app/database/baglanti.php';
require __DIR__ . '/../app/services/TarihMotoru.php';

function demoPartileri(TarihMotoru $motor): array
{
    $sabit = [
        ['Parol 500 mg', 'A231', '2026-12-12', 14, 'A-01'],
        ['Augmentin 1 g', 'B077', '2026-11-20', 6, 'B-04'],
        ['Majezik', 'C510', '2026-10-01', 2, 'C-07'],
    ];
    $satirlar = [];
    $kayitlar = [];
    foreach ($sabit as $i => [$ad, $no, $skt, $kutu, $raf]) {
        $kayitlar[] = ['id' => $i + 1, 'ilac_adi' => $ad, 'parti_no' => $no,
            'son_kullanma_tarihi' => $skt, 'kutu_sayisi' => $kutu, 'depoda' => 0];
        $satirlar[] = [$ad, $no, $skt, $kutu, $raf, 'Öğretmen örneği', 0];
    }
    // Sabit partileri kurulum günündeki gerçek gruplarından düş.
    $veri = $motor->hesapla($kayitlar, 'aktif', '', 'artan');
    $bugun = new DateTimeImmutable($veri['bugun'], new DateTimeZone('Europe/Istanbul'));
    $gruplar = [
        'gecmis' => [15, -45, -1], 'bugun' => [3, 0, 0],
        'kritik' => [12, 1, 7], 'yaklasiyor' => [20, 8, 30],
        'takipte' => [20, 31, 60], 'uzak' => [25, 61, 365],
        'depo' => [5, -60, -4],
    ];
    $adlar = [
        'İnci Tablet', 'Çınar Şurup', 'Papatya Krem', 'Duru Damla', 'Yaprak Jel',
        'Nilüfer Tablet', 'Güneş Sprey', 'Kuzey Kapsül', 'Akasya Krem', 'Özen Şurup',
        'Mercan Tablet', 'Lale Damla', 'Ihlamur Jel', 'Safir Kapsül', 'Bulut Sprey',
        'Nergis Krem', 'Yonca Tablet', 'İpek Şurup', 'Göksu Damla', 'Menekşe Jel',
        'Umut Kapsül', 'Deniz Merhem', 'Çiğdem Tablet', 'Şafak Sprey', 'Bahar Şurup',
        'Defne Damla', 'Gümüş Krem', 'Zümrüt Jel', 'Mavi Kapsül', 'Fidan Tablet',
    ];
    foreach ($gruplar as $kod => [$hedef, $alt, $ust]) {
        $adet = $hedef - ($veri['ozet'][$kod]['parti'] ?? 0);
        for ($i = 0; $i < $adet; ++$i) {
            // Aralığın iki ucunu da dahil et. Tarihler sadece burada üretilir.
            $gun = $alt + (int)round(($ust - $alt) * $i / max(1, $adet - 1));
            $skt = $bugun->modify("$gun days")->format('Y-m-d');
            $n = count($satirlar);
            $ad = $adlar[($n * 7) % count($adlar)];
            $no = sprintf('K%03d', $n + 1);
            $raf = sprintf('%s-%02d', 'ABCDEF'[$n % 6], 1 + intdiv($n, 6) % 12);
            $satirlar[] = [$ad, $no, $skt, 1 + ($n * 17) % 36, $raf, 'Kurgusal stok örneği', (int)($kod === 'depo')];
        }
    }
    if (count($satirlar) !== 100) {
        throw new RuntimeException('Beklenmeyen demo kayıt sayısı.');
    }
    return $satirlar;
}

try {
    $ayar = require __DIR__ . '/../app/config/local.php';
    $db = baglanti($ayar);
    $db->beginTransaction();
    if ($db->query('SELECT id FROM ilac_partileri LIMIT 1 FOR UPDATE')->fetchColumn() !== false) {
        $db->rollBack();
        echo "Tablo boş değil. Hiçbir kayıt değiştirilmedi.\n";
        exit(0);
    }
    $satirlar = demoPartileri(new TarihMotoru($ayar['python'], $ayar['timeout']));
    $ekle = $db->prepare('INSERT INTO ilac_partileri
        (ilac_adi, parti_no, son_kullanma_tarihi, kutu_sayisi, raf_kodu, aciklama, depoda, depoya_ayrilma_zamani)
        VALUES (?, ?, ?, ?, ?, ?, ?, IF(? = 1, UTC_TIMESTAMP(), NULL))');
    foreach ($satirlar as $satir) {
        $ekle->execute([...$satir, $satir[6]]);
    }
    $db->commit();
    echo "100 kurgusal parti eklendi. 95 aktif, 5 depoda.\n";
} catch (Throwable $hata) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Kurulum tamamlanamadı. ' . get_class($hata) . ' (' . $hata->getCode() . ")\n");
    exit(1);
}
