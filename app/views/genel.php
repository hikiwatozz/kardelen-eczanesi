<?php
$toplam = $ozet['aktif']['parti'];
$gecmis = $ozet['gecmis']['parti'];
$kartlar = [
    ['ilaclar', 'pill', 'mint', 'Aktif parti', $toplam],
    ['ilaclar', 'box', 'blue', 'Toplam kutu', $ozet['aktif']['kutu']],
    ['yaklasan', 'clock', 'orange', '60 gün içinde', $ozet['60']['parti']],
    ['gecmis', 'alert', 'rose', 'Süresi geçmiş', $gecmis],
];
$gruplar = ['gecmis' => 'Süresi geçmiş', 'bugun' => 'Bugün doluyor', 'kritik' => '1–7 gün',
    'yaklasiyor' => '8–30 gün', 'takipte' => '31–60 gün', 'uzak' => '61+ gün'];
$oncelik = array_slice($liste, 0, min(4, $ozet['7']['parti']));
?>
<section class="stats" aria-label="Aktif stok özeti">
<?php foreach ($kartlar as [$hedef, $ikon, $renk, $ad, $sayi]): ?>
    <a class="panel stat" href="<?= adres(['ekran' => $hedef]) ?>"
        aria-label="<?= h($ad) ?> · <?= $sayi ?> <?= $ikon === 'box' ? 'kutu' : 'parti' ?> · <?= h(SAYFALAR[$hedef][0]) ?>">
        <span class="symbol <?= $renk ?>"><?= ikon($ikon, 24) ?></span>
        <span><?= h($ad) ?><strong><?= number_format($sayi, 0, ',', '.') ?></strong></span>
    </a>
<?php endforeach ?>
</section>
<div class="insights">
    <section class="panel distribution">
        <h2>Son Kullanma Tarihi Dağılımı</h2>
        <div class="plot">
            <div class="ring">
                <svg role="group" aria-label="Duruma göre filtrele" viewBox="0 0 120 120" fill="none" stroke-width="15">
                    <?php if (!$toplam): ?><circle cx="60" cy="60" r="51" stroke="#e8eef1"/><?php endif ?>
                    <?php $konum = 0;
                    foreach ($gruplar as $kod => $ad):
                        $adet = $ozet[$kod]['parti'];
                        if (!$adet) continue;
                        $pay = 100 * $adet / $toplam;
                        $bosluk = $adet === $toplam ? 0 : min(.55, $pay * .15); ?>
                        <a href="<?= adres(['ekran' => 'ilaclar', 'filtre' => $kod]) ?>" tabindex="0"
                            aria-label="<?= h($ad) ?> · <?= $adet ?> parti">
                            <title><?= h($ad) ?> · <?= $adet ?> parti</title>
                            <circle cx="60" cy="60" r="51" class="<?= $kod ?>" pathLength="100"
                            stroke-dasharray="<?= $pay - $bosluk ?> 100"
                            transform="rotate(<?= $konum * 3.6 - 90 ?> 60 60)"/>
                        </a>
                    <?php $konum += $pay; endforeach ?>
                </svg>
                <span><strong><?= $toplam ?></strong>Aktif parti</span>
            </div>
            <div class="legend">
                <?php foreach ($gruplar as $kod => $ad):
                    $adet = $ozet[$kod]['parti'];
                    $yuzde = $toplam ? round(100 * $adet / $toplam, 1) : 0; ?>
                    <a href="<?= adres(['ekran' => 'ilaclar', 'filtre' => $kod]) ?>">
                        <i class="<?= $kod ?>"></i><?= $ad ?><b><?= $adet ?></b>
                        <span>%<?= str_replace('.', ',', (string)$yuzde) ?></span>
                    </a>
                <?php endforeach ?>
            </div>
        </div>
        <?php if (!$toplam): ?><p>Henüz aktif stokta parti yok.</p><?php endif ?>
    </section>
    <section class="panel priority">
        <div class="section-head">
            <h2>Öncelikli Kontrol</h2>
            <a class="link" href="?ekran=yaklasan&amp;filtre=7">Tümünü gör <?= ikon('arrow', 16) ?></a>
        </div>
        <?php if (!$oncelik): ?>
            <div class="empty"><?= ikon('check', 26) ?><p>Bugün ve önümüzdeki 7 gün içinde süresi dolacak parti yok.</p></div>
        <?php endif ?>
        <?php foreach ($oncelik as $satir): ?>
            <a class="priority-item" href="<?= adres(['ekran' => 'detay', 'id' => $satir['id']] + $baglam) ?>">
                <span class="mini"><?= ikon('pill', 17) ?></span>
                <strong><?= h($satir['ilac_adi']) ?></strong>
                <time><?= tarih($satir['son_kullanma_tarihi']) ?></time>
                <span class="badge <?= h($satir['durum']) ?>"><?= sure($satir['gun']) ?></span>
            </a>
        <?php endforeach ?>
    </section>
</div>
<?php if ($gecmis): ?>
<a class="notice expired" href="?ekran=gecmis">
    <?= ikon('alert', 19) ?><span><strong><?= $gecmis ?> ilaç partisinin</strong> son kullanma tarihi geçti.</span>
    <b>İncele <?= ikon('arrow', 16) ?></b>
</a>
<?php endif ?>
<section class="panel table-panel">
    <div class="section-head">
        <h2>Yaklaşan Son Kullanma Tarihleri</h2>
        <a class="link" href="?ekran=yaklasan">Tümünü gör <?= ikon('arrow', 16) ?></a>
    </div>
    <?php $liste = array_slice($liste, 0, 8); require __DIR__ . '/tablo.php'; ?>
</section>
