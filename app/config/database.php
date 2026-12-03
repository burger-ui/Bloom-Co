<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    if ($connection === null) {
        $host = bloomcoConfig('BLOOMCO_DB_HOST') ?: '127.0.0.1';
        $port = bloomcoConfig('BLOOMCO_DB_PORT') ?: '3306';
        $user = bloomcoConfig('BLOOMCO_DB_USER');
        if ($user === null || $user === '') {
            throw new RuntimeException('Set BLOOMCO_DB_USER to the BloomCo database account.');
        }
        $password = bloomcoConfig('BLOOMCO_DB_PASSWORD') ?? '';
        $connection = new PDO(
            "mysql:host={$host};port={$port};dbname=bloomco_store;charset=utf8mb4",
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $connection;
}
