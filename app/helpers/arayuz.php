<?php
declare(strict_types=1);

const SAYFALAR = [
    'genel' => ['Genel Bakış', 'Stok durumunu ve yaklaşan son kullanma tarihlerini takip edin.', 'grid'],
    'ilaclar' => ['Tüm İlaçlar', 'Aktif stoktaki ilaç partilerini görüntüleyin ve yönetin.', 'pill'],
    'yaklasan' => ['Tarihi Yaklaşanlar', 'Önümüzdeki 60 gün içinde son kullanma tarihi dolacak ilaç partileri.', 'clock'],
    'gecmis' => ['Süresi Geçenler', 'Son kullanma tarihi geçen partileri kontrol edin ve depoya ayırın.', 'alert'],
    'depo' => ['Depoya Ayrılanlar', 'Aktif stoktan ayrılan ilaç partilerini görüntüleyin ve yönetin.', 'archive'],
    'ekle' => ['İlaç Ekle', 'Stok takibine yeni bir ilaç partisi ekleyin.', 'plus-circle'],
    'duzenle' => ['İlaç Düzenle', 'Seçtiğiniz ilaç partisinin bilgilerini güncelleyin.', 'edit'],
    'detay' => ['İlaç Detayı', 'İlaç partisine ait stok ve tarih bilgileri.', 'pill'],
];

function ikon(string $ad, int $boy = 20): string
{
    static $yollar = [
        'grid' => 'M3 4Q3 3 4 3H9Q10 3 10 4V9Q10 10 9 10H4Q3 10 3 9ZM14 4Q14 3 15 3H20Q21 3 21 4V9Q21 10 20 10H15Q14 10 14 9ZM3 15Q3 14 4 14H9Q10 14 10 15V20Q10 21 9 21H4Q3 21 3 20ZM14 15Q14 14 15 14H20Q21 14 21 15V20Q21 21 20 21H15Q14 21 14 20Z',
        'pill' => 'M4.3 11.9L12 4.2A5.5 5.5 0 0 1 19.8 12L12 19.8A5.5 5.5 0 0 1 4.3 11.9ZM8 8L16 16',
        'clock' => 'M21.5 12A9.5 9.5 0 1 1 2.5 12A9.5 9.5 0 1 1 21.5 12M12 6.5V12L15.5 14.2',
        'alert' => 'M10.3 4.2Q12 1.2 13.7 4.2L22 18Q23.4 21 20 21H4Q.6 21 2 18ZM12 9V13M12 17V17.2',
        'archive' => 'M3 3H21Q22 3 22 4V7Q22 8 21 8H3Q2 8 2 7V4Q2 3 3 3ZM4 8V19Q4 21 6 21H18Q20 21 20 19V8M10 12H14',
        'plus-circle' => 'M21.5 12A9.5 9.5 0 1 1 2.5 12A9.5 9.5 0 1 1 21.5 12M8 12H16M12 8V16',
        'plus' => 'M5 12H19M12 5V19',
        'calendar' => 'M5 5H19Q21 5 21 7V19Q21 21 19 21H5Q3 21 3 19V7Q3 5 5 5ZM3 10H21M7 3V7M17 3V7M7 14H7.2M12 14H12.2M17 14H17.2M7 17H7.2M12 17H12.2',
        'box' => 'M12 2L21 7V17L12 22L3 17V7ZM3 7L12 12L21 7M12 12V22M7.5 4.5L16.5 9.5V13',
        'layers' => 'M2 7L12 2L22 7L12 12ZM2 12L12 17L22 12M2 17L12 22L22 17',
        'arrow' => 'M4 12H20M14 6L20 12L14 18',
        'right' => 'M9 6L15 12L9 18',
        'left' => 'M15 6L9 12L15 18',
        'menu' => 'M3 5H21M3 12H21M3 19H21',
        'close' => 'M6 6L18 18M6 18L18 6',
        'search' => 'M17 10A7 7 0 1 1 3 10A7 7 0 1 1 17 10M15 15L21 21',
        'eye' => 'M2 12Q12 -3 22 12Q12 27 2 12ZM15 12A3 3 0 1 1 9 12A3 3 0 1 1 15 12',
        'edit' => 'M4 15L16 3Q17 2 18 3L21 6Q22 7 21 8L9 20L3 21ZM14 5L19 10',
        'trash' => 'M3 6H21M9 6V3H15V6M5 6L6 20Q6 21 8 21H16Q18 21 18 20L19 6M10 10V17M14 10V17',
        'undo' => 'M4 4V10H10M4 10A8.5 8.5 0 1 1 6 18',
        'check' => 'M4 13L9 18L20 6',
        'info' => 'M21.5 12A9.5 9.5 0 1 1 2.5 12A9.5 9.5 0 1 1 21.5 12M12 11V16M12 7.5V7.6',
        'sort' => 'M7 20V4L3 8M7 4L11 8M17 4V20L13 16M17 20L21 16',
        'filter' => 'M3 5H21M6 12H18M9 19H15',
        'download' => 'M12 3V15M7 10L12 15L17 10M3 15V19Q3 21 5 21H19Q21 21 21 19V15',
        'print' => 'M6 9V3H18V9M6 17H3V9H21V17H18M6 14H18V21H6ZM17 11.5H18',
    ];
    return '<svg aria-hidden="true" width="' . $boy . '" height="' . $boy .
        '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
        stroke-linecap="round" stroke-linejoin="round"><path d="' . $yollar[$ad] . '"/></svg>';
}

function tarih(string $iso): string
{
    return implode('.', array_reverse(explode('-', $iso)));
}

function zaman(string $utc): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('d.m.Y H:i');
}

function uzunTarih(string $iso): string
{
    $aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $gun = new DateTimeImmutable($iso, new DateTimeZone('Europe/Istanbul'));
    return $gun->format('j') . ' ' . $aylar[$gun->format('n')] . ' ' . $gun->format('Y') . ', ' . $gunler[$gun->format('w')];
}

function sure(int $gun): string
{
    return match (true) {
        $gun < 0 => abs($gun) . ' gün geçti',
        $gun === 0 => 'Bugün',
        default => $gun . ' gün kaldı',
    };
}

function rozet(array $satir): string
{
    $kod = $satir['depoda'] ? 'depo' : $satir['durum'];
    $ad = $satir['depoda'] ? 'Depoya ayrıldı' : $satir['etiket'];
    return '<span class="badge ' . h($kod) . '">' . h($ad) . '</span>';
}

function islemButonu(array $satir, string $islem, bool $yazi = false): string
{
    [$ad, $ikon] = match ($islem) {
        'ayir' => ['Depoya ayır', 'archive'],
        'geri' => ['Aktif listeye geri al', 'undo'],
        'sil' => ['Sil', 'trash'],
    };
    $kisa = ['geri' => 'Geri al', 'ayir' => 'Depoya ayır', 'sil' => 'Sil'][$islem];
    return '<button type="button" class="' . ($yazi ? 'btn' : 'icon-btn') . ($islem === 'sil' ? ' red' : '') .
        '" data-action="' . $islem . '" data-id="' . $satir['id'] . '" data-name="' . h($satir['ilac_adi']) .
        '" data-batch="' . h($satir['parti_no']) . '" aria-label="' . $ad . ' · ' . h($satir['ilac_adi'] . ' ' . $satir['parti_no']) .
        '" title="' . $ad . '">' . ikon($ikon, 17) . ($yazi ? $ad : '<span>' . $kisa . '</span>') . '</button>';
}
