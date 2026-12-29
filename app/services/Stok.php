<?php
declare(strict_types=1);

final class Stok
{
    public const SAYFA_BOYUTU = 15;
    private const SINIR = 5000;

    public function __construct(private PDO $db, private TarihMotoru $motor) {}

    public function getir(int $id): array
    {
        $sorgu = $this->db->prepare('SELECT * FROM ilac_partileri WHERE id = ?');
        $sorgu->execute([$id]);
        return $sorgu->fetch() ?: throw new DomainException('Kayıt bulunamadı.');
    }

    public function degistir(array $form): string
    {
        $islem = $form['islem'] ?? '';
        try {
            if ($islem === 'ekle') {
                $veri = partiVerisi($form);
                $this->db->prepare('INSERT INTO ilac_partileri
                    (ilac_adi, parti_no, son_kullanma_tarihi, kutu_sayisi, raf_kodu, aciklama)
                    VALUES (?, ?, ?, ?, ?, ?)')->execute($veri);
                return 'Parti eklendi.';
            }
            $id = pozitif($form['id'] ?? null, 'Kayıt numarası', 4294967295);
            if ($islem === 'duzenle') {
                $veri = partiVerisi($form);
                $sorgu = $this->db->prepare('UPDATE ilac_partileri SET ilac_adi = ?, parti_no = ?,
                    son_kullanma_tarihi = ?, kutu_sayisi = ?, raf_kodu = ?, aciklama = ? WHERE id = ?');
                $sorgu->execute([...$veri, $id]);
                if (!$sorgu->rowCount()) {
                    $this->getir($id);
                }
                return 'Parti güncellendi.';
            }
            if (in_array($islem, ['ayir', 'geri'], true) && ($form['onay'] ?? '') !== 'evet') {
                throw new DomainException('Depo işlemini onaylayın.');
            }
            if ($islem === 'sil' && ($form['onay'] ?? '') !== 'evet') {
                throw new DomainException('Silme onayı gerekli.');
            }
            [$sql, $mesaj] = match ($islem) {
                'sil' => ['DELETE FROM ilac_partileri WHERE id = ?', 'Parti silindi.'],
                'ayir' => ['UPDATE ilac_partileri SET depoda = 1, depoya_ayrilma_zamani = UTC_TIMESTAMP()
                            WHERE id = ? AND depoda = 0', 'Parti depoya ayrıldı.'],
                'geri' => ['UPDATE ilac_partileri SET depoda = 0, depoya_ayrilma_zamani = NULL
                            WHERE id = ? AND depoda = 1', 'Parti aktif listeye alındı.'],
                default => throw new DomainException('Geçersiz işlem.'),
            };
            $sorgu = $this->db->prepare($sql);
            $sorgu->execute([$id]);
            if (!$sorgu->rowCount()) {
                throw new DomainException('Kayıt bulunamadı veya durumu zaten değişmiş.');
            }
            return $mesaj;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new DomainException('Bu ilaç ve parti numarası zaten kayıtlı.');
            }
            throw $e;
        }
    }

    public function liste(array $secim, bool $tumSonuclar = false, ?int $detayId = null, bool $csv = false): array
    {
        // Açıklama ve raf kodu Python'a gönderilmez. Kısmi özet üretmeyiz.
        $ekAlan = $csv ? ', aciklama' : '';
        $satirlar = $this->db->query('SELECT id, ilac_adi, parti_no, son_kullanma_tarihi,
            kutu_sayisi, depoda, raf_kodu, depoya_ayrilma_zamani' . $ekAlan . ' FROM ilac_partileri ORDER BY id LIMIT ' . (self::SINIR + 1))
            ->fetchAll();
        if (count($satirlar) > self::SINIR) {
            throw new RuntimeException('Toplu kayıt sınırı aşıldı.');
        }
        $dizin = array_column($satirlar, null, 'id');
        foreach ($satirlar as $i => $satir) {
            unset($satirlar[$i]['aciklama'], $satirlar[$i]['raf_kodu'], $satirlar[$i]['depoya_ayrilma_zamani']);
        }
        $veri = $this->motor->hesapla($satirlar, $secim['filtre'], $secim['arama'], $secim['yon']);
        $toplam = count($veri['kayitlar']);
        $sayfalar = max(1, (int)ceil($toplam / self::SAYFA_BOYUTU));
        $sayfa = min($secim['sayfa'], $sayfalar);
        // Python'ın sırasını koru. Her iki rapor da tüm eşleşmeleri içerir.
        $liste = $tumSonuclar ? $veri['kayitlar'] : array_slice(
            $veri['kayitlar'], ($sayfa - 1) * self::SAYFA_BOYUTU, self::SAYFA_BOYUTU);
        foreach ($liste as $i => $satir) {
            $id = $satir['id'];
            $liste[$i] += $dizin[$id];
        }
        $detay = $detayId ? array_find($veri['kayitlar'], fn($s) => $s['id'] === $detayId) : null;
        return compact('detay', 'toplam', 'sayfa', 'sayfalar', 'liste')
            + ['ozet' => $veri['ozet'], 'bugun' => $veri['bugun']];
    }
}
