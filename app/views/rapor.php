<?php
$baslik = SAYFALAR[$ekran][0];
$an = new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul'));
$kutu = array_sum(array_column($sonuc['liste'], 'kutu_sayisi'));
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kardelen Eczanesi · <?= h($baslik) ?> · Raf kontrol listesi</title>
    <link rel="icon" href="assets/images/kardelen.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/temel.css">
    <link rel="stylesheet" href="assets/css/rapor.css">
    <script src="assets/js/yazdir.js" defer></script>
</head>
<body class="print">
<nav class="paper-tools">
    <a class="btn" href="<?= adres($donus) ?>"><?= ikon('left', 16) ?>Listeye dön</a>
    <button class="btn primary" id="yazdir"><?= ikon('print', 18) ?>Yazdır / PDF kaydet</button>
</nav>
<main id="icerik" class="paper">
    <div class="paper-head">
        <img src="assets/images/kardelen.svg" width="52" height="52" alt="">
        <div><strong>Kardelen Eczanesi</strong><h1>Raf Kontrol Listesi</h1></div>
        <div class="issued">Oluşturma zamanı<br><strong><?= $an->format('d.m.Y · H:i') ?></strong></div>
    </div>
    <div class="paper-summary">
        <h2><?= h($baslik) ?></h2>
        <strong><?= $sonuc['toplam'] ?> parti</strong>
        <strong><?= $kutu ?> kutu</strong>
    </div>
    <p class="criteria">
        <b>Filtre</b> <?= h(filtreAdi($secim['filtre'])) ?>
        <b>Arama</b> <?= h($secim['arama'] !== '' ? $secim['arama'] : 'Tümü') ?>
        <b>SKT sırası</b> <?= $secim['yon'] === 'artan' ? 'Önce en erken' : 'Önce en geç' ?>
    </p>
    <table aria-label="Raf kontrol listesi">
        <colgroup><col><col><col><col><col><col><col><col></colgroup>
        <thead><tr>
            <th aria-label="Kontrol">✓</th><th>İlaç adı</th><th>Parti no</th><th>Raf</th>
            <th>Kutu</th><th>SKT</th><th>Kalan süre</th><th>Durum</th>
        </tr></thead>
        <tbody>
        <?php foreach ($sonuc['liste'] as $satir): ?>
            <tr>
                <td><span class="square"></span></td>
                <td><?= h($satir['ilac_adi']) ?></td>
                <td class="batch"><?= h($satir['parti_no']) ?></td>
                <td><?= h($satir['raf_kodu'] ?? '—') ?></td>
                <td><?= $satir['kutu_sayisi'] ?></td>
                <td><?= tarih($satir['son_kullanma_tarihi']) ?></td>
                <td><?= sure($satir['gun']) ?></td>
                <td><?= h(raporDurumu($satir)) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$sonuc['toplam']): ?><tr><td colspan="8">Seçilen ölçütlere uygun kayıt bulunamadı.</td></tr><?php endif ?>
        </tbody>
    </table>
    <div class="signatures">
        <span>Kontrol eden</span><span>Kontrol tarihi</span><span>İmza</span>
    </div>
</main>
</body>
</html>
