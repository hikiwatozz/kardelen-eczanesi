<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; img-src 'self'; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

// Yerleşik PHP sunucusu bulunamayan alt yolları da index.php'ye iletebilir.
$yol = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
$istekYolu = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
if (!in_array($istekYolu, [$yol, $yol . 'index.php'], true)) {
    http_response_code(404);
    exit('Sayfa bulunamadı.');
}

function h(mixed $deger): string
{
    return htmlspecialchars((string)$deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adres(array $secim): string
{
    return h('index.php?' . http_build_query($secim));
}

function yonlendir(string $mesaj, array $hedef, bool $hata = false): never
{
    $_SESSION['bildirim'] = compact('mesaj', 'hata');
    if ($hata && in_array($_POST['islem'] ?? '', ['ekle', 'duzenle'], true)) {
        foreach (['ilac_adi', 'parti_no', 'kutu_sayisi', 'son_kullanma_tarihi', 'raf_kodu', 'aciklama'] as $alan) {
            $deger = $_POST[$alan] ?? '';
            $_SESSION['taslak'][$alan] = is_string($deger) ? mb_substr($deger, 0, 2000) : '';
        }
    }
    header('Location: index.php' . ($hedef ? '?' . http_build_query($hedef) : ''), true, 303);
    exit;
}

function teknikHata(Throwable $hata): void
{
    error_log('Kardelen: ' . get_class($hata) . ' ' . $hata->getMessage());
}

try {
    // Ayrı web kökünde KARDELEN_ROOT özel uygulama dizininin tam yoludur.
    $kok = getenv('KARDELEN_ROOT') ?: dirname(__DIR__);
    require $kok . '/app/helpers/dogrulama.php';
    require $kok . '/app/database/baglanti.php';
    require $kok . '/app/services/TarihMotoru.php';
    require $kok . '/app/services/Stok.php';
    require $kok . '/app/helpers/arayuz.php';
    require $kok . '/app/helpers/rapor.php';
    $ayar = require $kok . '/app/config/local.php';

    session_name('kardelen_sid');
    if (!session_start([
        'use_strict_mode' => 1, 'use_only_cookies' => 1,
        'cookie_httponly' => 1, 'cookie_secure' => $ayar['secure_cookie'],
        'cookie_samesite' => 'Lax', 'cookie_path' => $yol,
    ])) {
        throw new RuntimeException('Oturum başlatılamadı.');
    }
    $csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $yontem = $_SERVER['REQUEST_METHOD'];
    if (!in_array($yontem, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        exit('Yöntem desteklenmiyor.');
    }
    if ($yontem === 'POST' && (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf']))) {
        http_response_code(403);
        hataEkrani('Form doğrulanamadı. Sayfayı yenileyip tekrar deneyin.');
    }

    $stok = new Stok(baglanti($ayar), new TarihMotoru($ayar['python'], $ayar['timeout']));
    $secim = listeSecimi($_GET);
    $yazdir = ($_GET['yazdir'] ?? '') === '1';
    $csv = ($_GET['csv'] ?? '') === '1';
    $ekran = $_GET['ekran'] ?? (isset($_GET['id']) ? 'duzenle' :
        (isset($_GET['filtre']) || isset($_GET['arama']) || $yazdir || $csv ? 'ilaclar' : 'genel'));
    if (!is_string($ekran) || !isset(SAYFALAR[$ekran])) {
        throw new DomainException('Sayfa bulunamadı.');
    }
    if (($csv || $yazdir) && (!isset(RAPORLAR[$ekran]) || ($csv && $yazdir) || $yontem !== 'GET')) {
        throw new DomainException('Geçersiz rapor seçimi.');
    }
    $kayit = in_array($ekran, ['detay', 'duzenle'], true)
        ? $stok->getir(pozitif($_GET['id'] ?? null, 'Kayıt numarası', 4294967295)) : null;
    $kaynak = $_GET['kaynak'] ?? 'ilaclar';
    $listeEkrani = in_array($ekran, ['ekle', 'detay', 'duzenle'], true)
        ? (in_array($kaynak, ['genel', 'ilaclar', 'yaklasan', 'gecmis', 'depo'], true) ? $kaynak : 'ilaclar')
        : $ekran;
    $secim['filtre'] = match ($listeEkrani) {
        'genel' => '60',
        'yaklasan' => in_array($secim['filtre'], ['7', '30', '60'], true) ? $secim['filtre'] : '60',
        'gecmis', 'depo' => $listeEkrani,
        default => $secim['filtre'],
    };
    if ($listeEkrani === 'genel') {
        $secim = ['filtre' => '60', 'yon' => 'artan', 'arama' => '', 'sayfa' => 1];
    }
    $donus = ['ekran' => $listeEkrani] + $secim;
    $baglam = ['kaynak' => $listeEkrani] + $secim;
    $mevcut = ['ekran' => $ekran] + ($kayit ? ['id' => $kayit['id']] : []) + $baglam;
    if ($yontem === 'POST') {
        $hedef = isset($_GET['ekran']) ? $donus : [];
        $hataHedefi = isset($_GET['ekran']) ? $mevcut : [];
        try {
            yonlendir($stok->degistir($_POST), $hedef);
        } catch (DomainException $hata) {
            yonlendir($hata->getMessage(), $hataHedefi, true);
        } catch (Throwable $hata) {
            teknikHata($hata);
            yonlendir('İşlem tamamlanamadı. Lütfen tekrar deneyin.', $hataHedefi, true);
        }
    }
    $bildirim = $_SESSION['bildirim'] ?? null;
    $taslak = $_SESSION['taslak'] ?? [];
    unset($_SESSION['bildirim'], $_SESSION['taslak']);
    session_write_close();
    $istek = $secim;
    if ($kayit) {
        $istek['filtre'] = $kayit['depoda'] ? 'depo' : 'aktif';
        $istek['arama'] = '';
    }
    $sonuc = $stok->liste($istek, $yazdir || $csv, $kayit['id'] ?? null, $csv);
    if ($csv) {
        csvIndir($ekran, $sonuc);
    }
    if ($yazdir) {
        require $kok . '/app/views/rapor.php';
        exit;
    }
    require $kok . '/app/views/stok.php';
} catch (DomainException $hata) {
    http_response_code(400);
    hataEkrani($hata->getMessage());
} catch (Throwable $hata) {
    teknikHata($hata);
    http_response_code(503);
    hataEkrani('Stok bilgileri şu anda alınamıyor. Lütfen daha sonra tekrar deneyin.');
}

function hataEkrani(string $mesaj): never
{
    echo '<!doctype html><html lang="tr"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kardelen Eczanesi | Uyarı</title><link rel="stylesheet" href="assets/css/temel.css">
    <body class="error-page"><main class="panel"><img width="56" src="assets/images/kardelen.svg" alt="">
    <h1>Kardelen Eczanesi</h1><p role="alert">' . h($mesaj) . '</p>
    <a class="btn primary" href="index.php">Genel bakışa dön</a></main></body></html>';
    exit;
}
