<?php
[$baslik, $aciklama] = SAYFALAR[$ekran];
$aktif = $ekran === 'ekle' ? 'ekle' : $listeEkrani;
$ozet = $sonuc['ozet'];
$liste = $sonuc['liste'];
$depo = $secim['filtre'] === 'depo';
$bugun = $sonuc['bugun'];
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($baslik) ?> · Kardelen Eczanesi</title>
    <link rel="icon" href="assets/images/kardelen.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/temel.css">
    <script src="assets/js/arayuz.js" defer></script>
</head>
<body>
<a class="skip" href="#icerik">İçeriğe geç</a>
<header class="mobile-bar">
    <button type="button" class="icon-btn" id="menu-open" aria-controls="menu" aria-expanded="false" aria-label="Menüyü aç"><?= ikon('menu', 24) ?></button>
    <a href="index.php"><img src="assets/images/kardelen.svg" width="38" alt="">Kardelen Eczanesi</a>
</header>
<div class="shade" hidden></div>
<aside id="menu" aria-label="Ana menü">
    <a href="index.php" class="brand">
        <img src="assets/images/kardelen.svg" width="54" height="54" alt="">
        <span>Kardelen<small>Eczanesi</small></span>
    </a>
    <button type="button" id="menu-close" class="icon-btn" aria-label="Menüyü kapat"><?= ikon('close') ?></button>
    <nav>
        <?php foreach (array_slice(SAYFALAR, 0, 6) as $kod => [$ad, , $ikon]): ?>
            <a href="<?= adres(['ekran' => $kod]) ?>" <?= $aktif === $kod ? 'aria-current="page"' : '' ?>>
                <?= ikon($ikon, 21) ?><span><?= h($ad) ?></span>
                <?php if (in_array($kod, ['yaklasan', 'gecmis'], true)): ?>
                    <small class="counter"><?= $ozet[$kod === 'yaklasan' ? '60' : 'gecmis']['parti'] ?></small>
                <?php endif ?>
            </a>
        <?php endforeach ?>
    </nav>
    <div class="side-bottom">
        <img src="assets/images/cicek.svg" alt="" width="208" height="176">
        <footer>Stok Takip Sistemi <span>v1.0</span></footer>
    </div>
</aside>
<main id="icerik">
    <div class="page-head">
        <div>
            <h1><?= h($baslik) ?></h1>
            <p><?= h($aciklama) ?></p>
        </div>
        <div class="head-actions">
            <time datetime="<?= h($bugun) ?>"><?= ikon('calendar', 18) ?><?= uzunTarih($bugun) ?></time>
            <?php if (in_array($ekran, ['genel', 'ilaclar', 'yaklasan', 'gecmis'], true)): ?>
                <a class="btn primary" href="<?= adres(['ekran' => 'ekle']) ?>"><?= ikon('plus') ?>İlaç Ekle</a>
            <?php endif ?>
        </div>
    </div>
    <?php if ($bildirim): ?>
        <div class="notice <?= $bildirim['hata'] ? 'bad' : 'good' ?>" role="<?= $bildirim['hata'] ? 'alert' : 'status' ?>">
            <?= ikon($bildirim['hata'] ? 'alert' : 'check') ?><strong><?= h($bildirim['mesaj']) ?></strong>
            <button class="icon-btn" type="button" data-dismiss aria-label="Bildirimi kapat"><?= ikon('close') ?></button>
        </div>
    <?php endif ?>
    <?php
    if ($ekran === 'genel') {
        require __DIR__ . '/genel.php';
    } elseif (in_array($ekran, ['ekle', 'duzenle', 'detay'], true)) {
        require __DIR__ . '/parti.php';
    } else {
        require __DIR__ . '/liste.php';
    }
    ?>
</main>
<dialog id="onay" aria-labelledby="onay-baslik" aria-describedby="onay-bilgi">
    <form method="post" action="<?= adres($mevcut) ?>">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id">
        <input type="hidden" name="islem">
        <button type="button" class="icon-btn dismiss" aria-label="Kapat"><?= ikon('close') ?></button>
        <span class="symbol"><?= ikon('alert', 24) ?></span>
        <h2 id="onay-baslik"></h2>
        <strong id="onay-kayit"></strong>
        <p id="onay-bilgi"></p>
        <div class="form-actions">
            <button type="button" class="btn dismiss" autofocus>Vazgeç</button>
            <button class="btn primary" type="submit" name="onay" value="evet"></button>
        </div>
    </form>
</dialog>
</body>
</html>
