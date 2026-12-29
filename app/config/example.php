<?php
declare(strict_types=1);

// Bu dosyayı aynı dizinde local.php adıyla kopyalayın.
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=kardelen;charset=utf8mb4',
    'user' => '',
    'password' => '',
    'python' => '/usr/bin/python3', // Windows'ta python.exe tam yolu
    'timeout' => 5.0,
    'secure_cookie' => true, // Yalnızca yerel HTTP testi için false
];
