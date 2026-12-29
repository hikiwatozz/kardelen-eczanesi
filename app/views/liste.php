<?php
$sayfa = $sonuc['sayfa'];
$sayfalar = $sonuc['sayfalar'];
$toplam = $sonuc['toplam'];
$ilk = ($sayfa - 1) * Stok::SAYFA_BOYUTU;
?>
<?php if ($ekran === 'gecmis'): ?>
<div class="notice expired">
    <?= ikon('alert') ?><strong><?= $ozet['gecmis']['parti'] ?> parti, <?= $ozet['gecmis']['kutu'] ?> kutu</strong>
    <span>· Son kullanma tarihi geçti</span>
</div>
<?php endif ?>
<section class="panel table-panel">
    <form class="toolbar" action="index.php" method="get">
        <input type="hidden" name="ekran" value="<?= $ekran ?>">
        <?php if ($ekran === 'yaklasan'): ?>
            <input type="hidden" name="filtre" value="<?= $secim['filtre'] ?>">
            <div class="segments" aria-label="Süre aralığı">
                <?php foreach (['7', '30', '60'] as $gun): ?>
                    <a href="<?= adres(['filtre' => $gun, 'sayfa' => 1] + $donus) ?>" <?= $secim['filtre'] === $gun ? 'aria-current="true"' : '' ?>><?= $gun ?> gün</a>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <label class="search">
            <input type="search" name="arama" value="<?= h($secim['arama']) ?>" maxlength="150" placeholder="İlaç adı veya parti numarası" aria-label="İlaç adı veya parti numarası">
            <button type="submit" class="icon-btn" aria-label="Ara" title="Ara"><?= ikon('search', 19) ?></button>
        </label>
        <?php if ($ekran === 'ilaclar'): ?>
            <label class="select"><?= ikon('filter', 17) ?>
                <select name="filtre" aria-label="Durum filtresi">
                <?php foreach (['aktif', ...DURUMLAR, '7', '30', '60', 'depo'] as $kod): ?>
                    <option value="<?= $kod ?>" <?= $kod === $secim['filtre'] ? 'selected' : '' ?>><?= $kod === 'aktif' ? 'Tüm durumlar' : h(filtreAdi($kod)) ?></option>
                <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>
        <label class="select"><?= ikon('sort', 17) ?>
            <select name="yon" aria-label="Son kullanma tarihi sıralaması">
                <option value="artan">Önce en erken</option>
                <option value="azalan" <?= $secim['yon'] === 'azalan' ? 'selected' : '' ?>>Önce en geç</option>
            </select>
        </label>
    </form>
    <div class="result-bar">
        <div class="result-info">
            <strong><?= $toplam ?> parti bulundu</strong>
            <?php if ($secim['filtre'] !== 'aktif'): ?>
                <span><?= h(filtreAdi($secim['filtre'])) ?></span>
            <?php endif ?>
            <a class="link reset" href="<?= adres(['ekran' => $ekran]) ?>" title="Filtreleri temizle"><?= ikon('undo', 16) ?>Temizle</a>
        </div>
        <div class="exports">
            <a class="btn" href="<?= adres($donus + ['yazdir' => 1]) ?>" title="Yazdır" aria-label="Yazdır"><?= ikon('print', 16) ?>Yazdır</a>
            <a class="btn" href="<?= adres($donus + ['csv' => 1]) ?>" title="Excel için indir" aria-label="Excel için indir"><?= ikon('download', 16) ?>Excel için indir</a>
        </div>
    </div>
<?php require __DIR__ . '/tablo.php'; ?>
<?php if ($toplam): ?>
    <div class="pagination">
        <span><?= $toplam ?> parti içinde <strong><?= $ilk + 1 ?>–<?= $ilk + count($liste) ?></strong> gösteriliyor</span>
        <?php if ($sayfalar > 1): ?>
        <nav aria-label="Sayfalar">
            <?php if ($sayfa > 1): ?><a aria-label="Önceki sayfa" href="<?= adres(['sayfa' => $sayfa - 1] + $donus) ?>"><?= ikon('left', 17) ?></a><?php endif ?>
            <?php for ($i = max(1, $sayfa - 2); $i <= min($sayfalar, $sayfa + 2); $i++): ?>
                <a <?= $i === $sayfa ? 'aria-current="page"' : '' ?> href="<?= adres(['sayfa' => $i] + $donus) ?>"><?= $i ?></a>
            <?php endfor ?>
            <?php if ($sayfa < $sayfalar): ?><a aria-label="Sonraki sayfa" href="<?= adres(['sayfa' => $sayfa + 1] + $donus) ?>"><?= ikon('right', 17) ?></a><?php endif ?>
        </nav>
        <?php endif ?>
    </div>
<?php endif ?>
</section>
