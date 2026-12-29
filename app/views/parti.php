<?php
$veri = $taslak + ($kayit ?? []);
$detay = $sonuc['detay'];
?>
<section class="panel record">
    <div class="section-head">
        <span class="symbol mint"><?= ikon('pill', 22) ?></span>
        <h2><?= $ekran === 'detay' ? h($kayit['ilac_adi']) : 'Parti Bilgileri' ?></h2>
        <?php if ($ekran === 'detay' && $detay): ?>
            <?= rozet($detay + $kayit) ?>
        <?php else: ?>
            <small><b>*</b> Zorunlu alan</small>
        <?php endif ?>
    </div>
    <?php if ($ekran === 'detay'): ?>
        <dl class="fields">
            <?php foreach ([
                'Parti numarası' => $kayit['parti_no'],
                'Raf kodu' => $kayit['raf_kodu'],
                'Son kullanma tarihi' => tarih($kayit['son_kullanma_tarihi']),
                'Kalan süre' => $detay ? sure($detay['gun']) : '—',
                'Kutu sayısı' => $kayit['kutu_sayisi'],
                'Depoya ayrılma zamanı' => $kayit['depoda'] ? zaman($kayit['depoya_ayrilma_zamani']) : '—',
                'Açıklama' => $kayit['aciklama'],
            ] as $etiket => $deger): ?>
                <div><dt><?= $etiket ?></dt><dd><?= h($deger ?? '—') ?></dd></div>
            <?php endforeach ?>
        </dl>
        <div class="form-actions">
            <a class="link back" href="<?= adres($donus) ?>"><?= ikon('left', 16) ?>Geri dön</a>
            <?= islemButonu($kayit, 'sil', true) ?>
            <?= islemButonu($kayit, $kayit['depoda'] ? 'geri' : 'ayir', true) ?>
            <a class="btn primary" href="<?= adres(['ekran' => 'duzenle'] + $mevcut) ?>"><?= ikon('edit', 17) ?>Düzenle</a>
        </div>
    <?php else: ?>
    <form method="post" action="<?= adres($mevcut) ?>">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="islem" value="<?= $ekran ?>">
        <input type="hidden" name="id" value="<?= h($kayit['id'] ?? '') ?>">
        <div class="fields">
            <label class="wide">İlaç adı <b>*</b>
                <input required name="ilac_adi" maxlength="150" placeholder="İlaç adını girin" value="<?= h($veri['ilac_adi'] ?? '') ?>">
            </label>
            <label>Parti numarası <b>*</b>
                <input required name="parti_no" maxlength="60" placeholder="Örn. A231" value="<?= h($veri['parti_no'] ?? '') ?>">
            </label>
            <label>Son kullanma tarihi <b>*</b>
                <input required type="date" name="son_kullanma_tarihi" min="1000-01-01" max="9999-12-31" lang="tr"
                    aria-describedby="tarih-notu" value="<?= h($veri['son_kullanma_tarihi'] ?? '') ?>">
            </label>
            <label>Kutu sayısı <b>*</b>
                <input required type="number" min="1" max="2147483647" step="1" name="kutu_sayisi" placeholder="Kutu adedi" value="<?= h($veri['kutu_sayisi'] ?? '') ?>">
            </label>
            <label>Raf kodu
                <input name="raf_kodu" maxlength="40" placeholder="Örn. A-03" value="<?= h($veri['raf_kodu'] ?? '') ?>">
            </label>
            <label class="wide">Açıklama
                <textarea name="aciklama" maxlength="1000" rows="3" placeholder="Varsa partiyle ilgili notunuzu yazın"><?= h($veri['aciklama'] ?? '') ?></textarea>
            </label>
            <p class="hint wide" id="tarih-notu"><?= ikon('info', 18) ?>Geçmiş tarih girebilirsiniz. Bu partiler aktif stokta “Süresi Geçenler” listesinde görünür.</p>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= adres($donus) ?>">Vazgeç</a>
            <button class="btn primary" type="submit"><?= ikon('check', 18) ?>Kaydet</button>
        </div>
    </form>
    <?php endif ?>
</section>
