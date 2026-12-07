<?php
declare(strict_types=1);

function catalogOccasions(bool $visibleOnly = true): array
{
    try {
        return db()->query('SELECT name FROM categories' . ($visibleOnly ? ' WHERE is_visible = 1' : '')
            . ' ORDER BY position, name')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $exception) {
        return [
        'Romantic', 'Birthday', 'Anniversary', 'Congratulations', 'Graduation', 'Get Well Soon',
        'Sympathy / Funeral', 'Wedding', 'Thank You', "Mother's Day", "Valentine's Day",
        'Apology / Just Because',
    ]; // used until categories.sql is imported
    }
}

function catalogOccasionLabel(string $occasion): string
{
    return ['Romance' => 'Romantic', 'Sympathy' => 'Sympathy / Funeral'][$occasion] ?? $occasion;
}

function catalogFlowerTypes(): array
{
    return ['Roses', 'Tulips', 'Sunflowers', 'Peonies', 'Lilies', 'Orchids', 'Mixed Bouquets'];
}

function catalogProductTypes(): array
{
    return ['Bouquets', 'Flower Boxes', 'Flower Baskets', 'Potted Plants', 'Bridal Bouquets', 'Gift Sets'];
}

function storefrontCatalog(): array
{
    static $catalog;
    if ($catalog === null) {
        $rows = db()->query(
            "SELECT p.id, p.tag, p.name, p.subtitle, p.care_instructions AS care, p.occasion,
                    p.flower_type AS flowerType, p.product_type AS productType,
                    p.price_php AS regularPrice, COALESCE(IF(p.sale_price_php < p.price_php, p.sale_price_php, NULL), p.price_php) AS price,
                    p.image_path AS img, p.stock_quantity AS stock,
                    p.is_featured AS featured, p.is_best_seller AS bestSeller,
                    p.is_florist_pick AS floristPick, p.available_tomorrow AS availableTomorrow,
                    p.created_at AS createdAt, p.created_at >= CURRENT_TIMESTAMP - INTERVAL 30 DAY AS newArrival,
                    COALESCE(sold.quantity, 0) AS sold
             FROM products p
             LEFT JOIN (
               SELECT i.product_id, SUM(i.quantity) AS quantity
               FROM order_items i INNER JOIN orders o ON o.id = i.order_id
               WHERE o.status NOT IN ('Pending', 'Cancelled') GROUP BY i.product_id
             ) AS sold ON sold.product_id = p.id
             WHERE p.is_active = 1 ORDER BY p.id"
        )->fetchAll(PDO::FETCH_ASSOC);
        $catalog = array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['price'] = (float) $row['price'];
            $row['regularPrice'] = (float) $row['regularPrice'];
            $row['onSale'] = $row['price'] < $row['regularPrice'];
            $row['sold'] = (int) $row['sold'];
            foreach (['featured', 'bestSeller', 'floristPick', 'availableTomorrow', 'newArrival'] as $flag) {
                $row[$flag] = (bool) $row[$flag];
            }
            $row['occasion'] = catalogOccasionLabel($row['occasion']);
            $row['stock'] = $row['stock'] === null ? null : (int) $row['stock'];
            $row['img'] = isSiteImagePath($row['img']) ? $row['img'] : 'images/peony.jpg';
            return $row;
        }, $rows);
    }
    return $catalog;
}
