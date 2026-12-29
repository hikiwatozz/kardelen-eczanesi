<?php
declare(strict_types=1);

// Gerçek SQL şemasının reddedeceği değerleri de okuma sınırında sına.
require __DIR__ . '/../app/helpers/dogrulama.php';
require __DIR__ . '/../app/services/Stok.php';
require __DIR__ . '/../app/services/TarihMotoru.php';

final class OrnekSorgu extends PDOStatement
{
    public function __construct(private array $satirlar) {}
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->satirlar;
    }
}

final class OrnekBaglanti extends PDO
{
    public function __construct(private array $satirlar) {}
    public function query(string $query, ?int $fetchMode = null, mixed ...$args): PDOStatement|false
    {
        return new OrnekSorgu($this->satirlar);
    }
}

$veri = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
$motor = new TarihMotoru($argv[1], 5);
$sonuclar = [];
foreach ($veri as $satirlar) {
    $stok = new Stok(new OrnekBaglanti($satirlar), $motor);
    try {
        $sonuclar[] = $stok->liste(listeSecimi([]));
    } catch (UnexpectedValueException $hata) {
        $sonuclar[] = $hata->getMessage();
    }
}
echo json_encode($sonuclar, JSON_THROW_ON_ERROR);
