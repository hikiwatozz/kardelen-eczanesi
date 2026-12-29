<?php
declare(strict_types=1);

final class TarihMotoru
{
    private const GIRDI = 4 * 1024 * 1024;
    private const CIKTI = 8 * 1024 * 1024;
    private const HATA = 8192;

    public function __construct(
        private string $python,
        private float $sure,
        private string $betik = __DIR__ . '/../../python/tarih_motoru.py'
    ) {}

    public function hesapla(array $kayitlar, string $filtre, string $arama, string $yon): array
    {
        $json = json_encode(compact('kayitlar', 'filtre', 'arama', 'yon'),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (strlen($json) > self::GIRDI) {
            throw new RuntimeException('Motor girdi sınırı aşıldı.');
        }
        $cevap = json_decode($this->calistir($json), true, 16, JSON_THROW_ON_ERROR);
        $bugun = $cevap['bugun'] ?? null;
        if (!is_string($bugun) || !gecerliTarih($bugun)
            || !is_array($cevap['kayitlar'] ?? null) || !array_is_list($cevap['kayitlar'])) {
            throw new RuntimeException('Geçersiz motor yanıtı.');
        }
        foreach (array_diff(array_keys(FILTRELER), ['depo']) as $grup) {
            foreach (['parti', 'kutu'] as $alan) {
                $sayi = $cevap['ozet'][$grup][$alan] ?? null;
                if (!is_int($sayi) || $sayi < 0) {
                    throw new RuntimeException('Geçersiz özet.');
                }
            }
        }
        $beklenen = array_fill_keys(array_column($kayitlar, 'id'), true);
        foreach ($cevap['kayitlar'] as $satir) {
            if (!is_int($satir['id'] ?? null) || !isset($beklenen[$satir['id']])
                || !is_int($satir['gun'] ?? null) || !is_string($satir['etiket'] ?? null)
                || !in_array($satir['durum'] ?? null, DURUMLAR, true)) {
                throw new RuntimeException('Geçersiz motor kaydı.');
            }
            unset($beklenen[$satir['id']]);
        }
        return $cevap;
    }

    private function calistir(string $json): string
    {
        // Windows'ta borular bloklanabilir. Geçici akışlar doğrudan çocuğun
        // stdin/stdout/stderr tanıtıcılarıdır ve kapatılınca otomatik silinir.
        $girdi = tmpfile();
        $cikti = tmpfile();
        $hata = tmpfile();
        if (!$girdi || !$cikti || !$hata || fwrite($girdi, $json) !== strlen($json) || !rewind($girdi)) {
            throw new RuntimeException('Motor akışları açılamadı.');
        }
        $son = hrtime(true) + $this->sure * 1e9;
        $islem = proc_open([$this->python, '-I', '-B', $this->betik],
            [$girdi, $cikti, $hata], $borular, null, null, ['bypass_shell' => true]);
        if (!is_resource($islem)) {
            throw new RuntimeException('Python başlatılamadı.');
        }
        try {
            do {
                $durum = proc_get_status($islem);
                if (hrtime(true) > $son) {
                    throw new RuntimeException('Python zaman aşımı.');
                }
                if (fstat($cikti)['size'] > self::CIKTI || fstat($hata)['size'] > self::HATA) {
                    throw new RuntimeException('Python çıktı sınırı aşıldı.');
                }
                if ($durum['running']) {
                    usleep(10000);
                }
            } while ($durum['running']);
            if ($durum['exitcode'] !== 0) {
                rewind($hata);
                $bilgi = trim((string)stream_get_contents($hata, self::HATA));
                throw new RuntimeException("Python çıkış kodu {$durum['exitcode']} $bilgi");
            }
            rewind($cikti);
            $metin = stream_get_contents($cikti, self::CIKTI + 1);
            if ($metin === false || strlen($metin) > self::CIKTI) {
                throw new RuntimeException('Motor çıktısı okunamadı.');
            }
            return $metin;
        } finally {
            if (!isset($durum) || $durum['running']) {
                proc_terminate($islem, 9);
            }
            proc_close($islem);
            fclose($girdi);
            fclose($cikti);
            fclose($hata);
        }
    }
}
