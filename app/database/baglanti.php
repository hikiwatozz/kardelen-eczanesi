<?php
declare(strict_types=1);

function baglanti(array $ayar): PDO
{
    $db = new PDO($ayar['dsn'], $ayar['user'], $ayar['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $db->exec("SET SESSION time_zone = '+00:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE'");
    return $db;
}
