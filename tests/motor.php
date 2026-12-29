<?php
// CLI yardımcısı, testin belirttiği Python betiğine gerçek PHP köprüsünden erişir.
declare(strict_types=1);

require __DIR__ . '/../app/helpers/dogrulama.php';
require __DIR__ . '/../app/services/TarihMotoru.php';

try {
    $motor = new TarihMotoru($argv[1], (float)$argv[3], $argv[2]);
    $kayitlar = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
    echo json_encode($motor->hesapla($kayitlar, 'aktif', '', 'artan'), JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage());
    exit(1);
}
