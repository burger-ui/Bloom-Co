<?php
declare(strict_types=1);
require_once BLOOMCO_APP . '/config/database.php';

function savedCustomerCart(int $userId): ?array
{
    $statement = db()->prepare('SELECT items_json FROM customer_carts WHERE user_id = ?');
    $statement->execute([$userId]);
    $stored = $statement->fetchColumn();
    return $stored === false ? null : json_decode($stored, true, 8, JSON_THROW_ON_ERROR);
}

function saveCustomerCart(int $userId, array $items): void
{
    $json = json_encode($items, JSON_THROW_ON_ERROR);
    $statement = db()->prepare('INSERT INTO customer_carts (user_id, items_json) VALUES (?, ?)
                                ON CONFLICT (user_id) DO UPDATE SET items_json = EXCLUDED.items_json');
    $statement->execute([$userId, $json]);
}

function clearCustomerCart(int $userId): void
{
    saveCustomerCart($userId, []);
}
