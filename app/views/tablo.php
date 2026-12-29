<?php
$genel = $ekran === 'genel';
$islemler = !$genel;
?>
<?php if (!$liste): ?>
    <div class="empty">
        <?= ikon($secim['arama'] !== '' ? 'search' : 'box', 32) ?>
        <?php if ($secim['arama'] !== ''): ?>
            <h3>Arama sonucu bulunamadı</h3>
            <p>“<?= h($secim['arama']) ?>” için farklı bir ilaç adı veya parti numarası deneyin.</p>
        <?php elseif ($genel || $ekran === 'yaklasan'): ?>
            <h3>Yaklaşan kayıt yok</h3><p>Seçilen dönemde süresi dolacak aktif parti bulunmuyor.</p>
        <?php elseif ($depo): ?>
            <h3>Depoya ayrılan parti yok</h3>
        <?php elseif ($secim['filtre'] === 'gecmis'): ?>
            <h3>Süresi geçen parti yok</h3>
        <?php elseif (!$ozet['aktif']['parti']): ?>
            <h3>Aktif stokta ilaç yok</h3><a class="link" href="?ekran=ekle">İlk partiyi ekle <?= ikon('arrow', 16) ?></a>
        <?php else: ?>
            <h3>Bu filtreye uygun parti yok</h3>
        <?php endif ?>
    </div>
<?php else: ?>
<div class="table-scroll" role="region" aria-label="İlaç partileri" tabindex="0">
<table>
<thead>
    <tr>
        <th>İlaç adı</th><th>Parti no</th>
        <?php if (!$depo): ?><th>Raf kodu</th><?php endif ?>
        <th>Kutu</th><th><abbr title="Son kullanma tarihi">SKT</abbr></th>
        <th><?= $depo ? 'Depoya ayrılma' : 'Kalan süre' ?></th>
        <th>Durum</th>
        <?php if ($islemler): ?><th>İşlemler</th><?php endif ?>
    </tr>
</thead>
<tbody>
<?php foreach ($liste as $satir):
    $id = $satir['id'];
    $detay = adres(['ekran' => 'detay', 'id' => $id] + $baglam);
    $duzenle = adres(['ekran' => 'duzenle', 'id' => $id] + $baglam);
?>
    <tr>
        <td class="name">
            <a href="<?= $detay ?>"><?= h($satir['ilac_adi']) ?></a>
        </td>
        <td data-label="Parti no" class="batch"><?= h($satir['parti_no']) ?></td>
        <?php if (!$depo): ?><td data-label="Raf kodu"><?= h($satir['raf_kodu'] ?? '—') ?></td><?php endif ?>
        <td data-label="Kutu"><?= $satir['kutu_sayisi'] ?></td>
        <td data-label="SKT"><time><?= tarih($satir['son_kullanma_tarihi']) ?></time></td>
        <?php if ($depo): ?>
            <td data-label="Depoya ayrılma"><?= zaman($satir['depoya_ayrilma_zamani']) ?></td>
        <?php else: ?>
            <td data-label="Kalan süre" class="remaining <?= h($satir['durum']) ?>"><?= sure($satir['gun']) ?></td>
        <?php endif ?>
        <td class="status"><?= rozet($satir) ?></td>
        <?php if ($islemler): ?>
        <td class="tools">
            <div>
                <a class="icon-btn" href="<?= $detay ?>" title="Detayları görüntüle" aria-label="Detayları görüntüle · <?= h($satir['ilac_adi'] . ' ' . $satir['parti_no']) ?>"><?= ikon('eye', 17) ?><span>Detay</span></a>
                <a class="icon-btn" href="<?= $duzenle ?>" title="Düzenle" aria-label="Düzenle · <?= h($satir['ilac_adi'] . ' ' . $satir['parti_no']) ?>"><?= ikon('edit', 16) ?><span>Düzenle</span></a>
                <?= islemButonu($satir, $depo ? 'geri' : 'ayir') ?>
                <?= islemButonu($satir, 'sil') ?>
            </div>
        </td>
        <?php endif ?>
    </tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
