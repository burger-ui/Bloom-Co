<?php
declare(strict_types=1);

/**
 * Sales and Reports for the admin dashboard.
 *
 * Reads real orders and order items. All money is handled in centavos (integers) and
 * only turned into pesos when it is shown.
 *
 *   Gross sales   = quantity x regular price of every bouquet sold
 *   Sale discount = regular price minus the price paid, for bouquets that were on sale
 *   Promo discount= the promo-code part of an order's discount, shared across its bouquets
 *   Net sales     = gross - sale discount - promo discount (delivery fees are not included)
 *
 * Cancelled orders are never counted. "Paid only" counts orders whose payment is confirmed.
 * "Paid and awaiting payment" also counts orders whose payment is still pending.
 */

const SALES_PAYMENT_METHODS = ['GCash', 'Maya', 'Bank Transfer', 'Cash on Delivery'];
const SALES_STATUS_FILTERS = [
    'paid' => 'Paid orders only',
    'active' => 'Paid and awaiting payment',
];

function salesCents(mixed $value): int
{
    return (int)round(((float)$value) * 100);
}

function salesDateInput(mixed $value, DateTimeImmutable $fallback): DateTimeImmutable
{
    if (is_string($value)) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Manila'));
        if ($date !== false && $date->format('Y-m-d') === $value) {
            return $date;
        }
    }
    return $fallback;
}

/** Sums a list of order-line rows into the figures shown at the top of the report. */
function salesTotals(array $rows): array
{
    $totals = ['gross' => 0, 'sale' => 0, 'promo' => 0, 'net' => 0, 'units' => 0];
    $orders = [];
    $discounted = [];
    foreach ($rows as $row) {
        $totals['gross'] += $row['gross'];
        $totals['sale'] += $row['sale_discount'];
        $totals['promo'] += $row['promo_discount'];
        $totals['net'] += $row['net'];
        $totals['units'] += $row['qty'];
        $orders[$row['order_id']] = true;
        if ($row['sale_discount'] > 0 || $row['promo_discount'] > 0) {
            $discounted[$row['order_id']] = true;
        }
    }
    $totals['orders'] = count($orders);
    $totals['discounted_orders'] = count($discounted);
    return $totals;
}

/**
 * @param array $query      Usually $_GET: from, to, product, category, payment, status.
 * @param array $products   Rows of the products table (id, name).
 * @param array $categories Rows of the categories table (name).
 */
function adminSalesReport(PDO $pdo, array $query, array $products, array $categories): array
{
    $today = checkoutNow()->setTime(0, 0);

    // Filters. Anything that is not a known choice falls back to "all".
    $to = salesDateInput($query['to'] ?? null, $today);
    $from = salesDateInput($query['from'] ?? null, $to->modify('-29 days'));
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
    $capped = false;
    if ($from < $to->modify('-365 days')) {
        $from = $to->modify('-365 days');
        $capped = true;
    }
    $days = (int)$from->diff($to)->days + 1;
    $prevTo = $from->modify('-1 day');
    $prevFrom = $prevTo->modify('-' . ($days - 1) . ' days');

    $productIds = array_map(static fn($p) => (int)$p['id'], $products);
    $productFilter = filter_var($query['product'] ?? '', FILTER_VALIDATE_INT);
    $productFilter = ($productFilter !== false && in_array($productFilter, $productIds, true)) ? $productFilter : 0;

    $categoryNames = array_map(static fn($c) => (string)$c['name'], $categories);
    $categoryFilter = is_string($query['category'] ?? null) && in_array($query['category'], $categoryNames, true)
        ? $query['category'] : '';

    $paymentFilter = is_string($query['payment'] ?? null) && in_array($query['payment'], SALES_PAYMENT_METHODS, true)
        ? $query['payment'] : '';

    $statusFilter = is_string($query['status'] ?? null) && isset(SALES_STATUS_FILTERS[$query['status']])
        ? $query['status'] : 'paid';

    // One query covers the chosen period and the period before it (for the comparison).
    $sql = "SELECT o.id AS order_id, DATE(o.created_at) AS order_date, o.payment_method, o.promo_code, o.discount_php,
                i.product_id, i.product_name, i.quantity, i.unit_price_php, p.price_php, p.occasion
            FROM orders o
            JOIN order_items i ON i.order_id = o.id
            LEFT JOIN products p ON p.id = i.product_id
            WHERE o.created_at >= ? AND o.created_at < ?
              AND o.status <> 'Cancelled'
              AND " . ($statusFilter === 'paid'
                ? "o.payment_status = 'Paid'"
                : "o.payment_status NOT IN ('Failed', 'Refunded')");
    $params = [$prevFrom->format('Y-m-d 00:00:00'), $to->modify('+1 day')->format('Y-m-d 00:00:00')];
    if ($paymentFilter !== '') {
        $sql .= ' AND o.payment_method = ?';
        $params[] = $paymentFilter;
    }
    $sql .= ' ORDER BY o.id, i.product_id';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    // Work out each order's lines. The promo-code discount belongs to the whole order, so it is
    // shared across the bouquets in proportion to what each one cost.
    $orders = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $line) {
        $orders[(int)$line['order_id']][] = $line;
    }
    $rows = [];
    foreach ($orders as $orderId => $lines) {
        $built = [];
        $saleTotal = 0;
        $paidTotal = 0;
        foreach ($lines as $line) {
            $qty = (int)$line['quantity'];
            $unit = salesCents($line['unit_price_php']);
            $regular = max($unit, $line['price_php'] !== null ? salesCents($line['price_php']) : $unit);
            $saleDiscount = ($regular - $unit) * $qty;
            $saleTotal += $saleDiscount;
            $paidTotal += $unit * $qty;
            $built[] = [
                'order_id' => $orderId,
                'date' => (string)$line['order_date'],
                'payment' => (string)$line['payment_method'],
                'promo_code' => (string)($line['promo_code'] ?? ''),
                'product_id' => (int)$line['product_id'],
                'name' => (string)$line['product_name'],
                'category' => (string)($line['occasion'] ?? '') !== '' ? (string)$line['occasion'] : 'Other',
                'qty' => $qty,
                'unit' => $unit,
                'regular' => $regular,
                'gross' => $regular * $qty,
                'sale_discount' => $saleDiscount,
                'promo_discount' => 0,
                'net' => 0,
            ];
        }
        $promoTotal = max(0, salesCents($lines[0]['discount_php']) - $saleTotal);
        $promoTotal = min($promoTotal, $paidTotal);
        $left = $promoTotal;
        $lastIndex = count($built) - 1;
        foreach ($built as $index => $row) {
            $linePaid = $row['unit'] * $row['qty'];
            $share = $index === $lastIndex || $paidTotal === 0
                ? $left : (int)round($promoTotal * $linePaid / $paidTotal);
            $share = min($share, $left);
            $left -= $share;
            $row['promo_discount'] = $share;
            $row['net'] = $row['gross'] - $row['sale_discount'] - $share;
            $rows[] = $row;
        }
    }

    // Product and category filters apply to bouquets, so they come after the discounts are worked out.
    if ($productFilter !== 0 || $categoryFilter !== '') {
        $rows = array_values(array_filter($rows, static fn($row) =>
            ($productFilter === 0 || $row['product_id'] === $productFilter)
            && ($categoryFilter === '' || $row['category'] === $categoryFilter)));
    }

    $fromKey = $from->format('Y-m-d');
    $current = array_values(array_filter($rows, static fn($row) => $row['date'] >= $fromKey));
    $previous = array_values(array_filter($rows, static fn($row) => $row['date'] < $fromKey));
    $totals = salesTotals($current);
    $prevTotals = salesTotals($previous);
    $change = static fn(int $now, int $before): ?float => $before > 0 ? (($now - $before) / $before) * 100 : null;

    // Breakdowns for the chosen period.
    $byCategory = [];
    $byPayment = [];
    $paymentOrders = [];
    $categoryUnits = [];
    $bestSellers = [];
    $saleProducts = [];
    $promoCodes = [];
    $daily = [];
    foreach ($current as $row) {
        $byCategory[$row['category']] = ($byCategory[$row['category']] ?? 0) + $row['net'];
        $byPayment[$row['payment']] = ($byPayment[$row['payment']] ?? 0) + $row['net'];
        $paymentOrders[$row['payment']][$row['order_id']] = true;

        $onSale = $row['unit'] < $row['regular'];
        $categoryUnits[$row['category']] ??= ['regular' => 0, 'sale' => 0];
        $categoryUnits[$row['category']][$onSale ? 'sale' : 'regular'] += $row['qty'];

        $best = &$bestSellers[$row['product_id']];
        $best ??= ['name' => $row['name'], 'category' => $row['category'], 'units' => 0, 'net' => 0];
        $best['units'] += $row['qty'];
        $best['net'] += $row['net'];
        unset($best);

        if ($onSale) {
            $sale = &$saleProducts[$row['product_id']];
            $sale ??= ['name' => $row['name'], 'regular' => $row['regular'], 'sale' => $row['unit'],
                'units' => 0, 'discount' => 0, 'net' => 0];
            $sale['units'] += $row['qty'];
            $sale['discount'] += $row['sale_discount'];
            $sale['net'] += $row['net'];
            unset($sale);
        }
        if ($row['promo_code'] !== '' && $row['promo_discount'] > 0) {
            $promo = &$promoCodes[$row['promo_code']];
            $promo ??= ['code' => $row['promo_code'], 'orders' => [], 'discount' => 0, 'net' => 0];
            $promo['orders'][$row['order_id']] = true;
            $promo['discount'] += $row['promo_discount'];
            $promo['net'] += $row['net'];
            unset($promo);
        }
        $daily[$row['date']] = ($daily[$row['date']] ?? 0) + $row['net'];
    }
    arsort($byCategory);
    arsort($byPayment);
    uasort($bestSellers, static fn($a, $b) => [$b['units'], $b['net']] <=> [$a['units'], $a['net']]);
    uasort($saleProducts, static fn($a, $b) => $b['discount'] <=> $a['discount']);
    $promoCodes = array_map(static function ($promo) {
        $promo['orders'] = count($promo['orders']);
        return $promo;
    }, $promoCodes);
    uasort($promoCodes, static fn($a, $b) => $b['discount'] <=> $a['discount']);

    $paymentShare = [];
    foreach ($paymentOrders as $method => $ids) {
        $paymentShare[$method] = count($ids);
    }
    arsort($paymentShare);
    $topPayment = $paymentShare ? array_key_first($paymentShare) : null;

    // Net sales over time: one bar per day, or per month for long periods.
    $trend = [];
    if ($days <= 62) {
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $trend[] = ['label' => $day->format('M j'), 'net' => $daily[$key] ?? 0];
        }
    } else {
        $monthly = [];
        foreach ($daily as $date => $net) {
            $monthly[substr($date, 0, 7)] = ($monthly[substr($date, 0, 7)] ?? 0) + $net;
        }
        for ($month = $from->modify('first day of this month'); $month <= $to; $month = $month->modify('+1 month')) {
            $trend[] = ['label' => $month->format('M Y'), 'net' => $monthly[$month->format('Y-m')] ?? 0];
        }
    }

    return [
        'filters' => [
            'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'product' => $productFilter,
            'category' => $categoryFilter, 'payment' => $paymentFilter, 'status' => $statusFilter,
        ],
        'capped' => $capped,
        'range_label' => $from->format('M j, Y') . ' to ' . $to->format('M j, Y'),
        'prev_label' => $prevFrom->format('M j') . ' to ' . $prevTo->format('M j, Y'),
        'totals' => $totals,
        'gross_change' => $change($totals['gross'], $prevTotals['gross']),
        'net_change' => $change($totals['net'], $prevTotals['net']),
        'discounted_pct' => $totals['orders'] > 0 ? ($totals['discounted_orders'] / $totals['orders']) * 100 : 0.0,
        'top_payment' => $topPayment,
        'top_payment_pct' => $topPayment !== null && $totals['orders'] > 0
            ? (int)round($paymentShare[$topPayment] / $totals['orders'] * 100) : 0,
        'by_category' => $byCategory,
        'by_payment' => $byPayment,
        'category_units' => $categoryUnits,
        'best_sellers' => array_slice(array_values($bestSellers), 0, 10),
        'sale_products' => array_values($saleProducts),
        'promo_codes' => array_values($promoCodes),
        'trend' => $trend,
    ];
}
