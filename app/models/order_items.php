<?php
declare(strict_types=1);

function customerOrderItems(PDO $pdo, int $orderId): array
{
    $select = $pdo->prepare('SELECT product_id, product_name, quantity, unit_price_php FROM order_items WHERE order_id = ? ORDER BY product_name');
    $select->execute([$orderId]);
    return $select->fetchAll(PDO::FETCH_ASSOC);
}
