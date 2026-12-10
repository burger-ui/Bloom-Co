<?php
declare(strict_types=1);


/** Create the audit table if the database does not have it yet, so every admin page can log. */
function adminEnsureAuditTable(PDO $pdo): void
{
    static $checked = false;
    if ($checked) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_audit_logs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL,
        user_name VARCHAR(150) NOT NULL,
        user_role ENUM('admin','staff','florist') NOT NULL,
        action_category VARCHAR(60) NOT NULL,
        action_type VARCHAR(80) NOT NULL,
        item_affected VARCHAR(255) NOT NULL,
        old_value TEXT NULL,
        new_value TEXT NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_audit_created (created_at), INDEX idx_audit_role (user_role),
        INDEX idx_audit_category (action_category), INDEX idx_audit_action (action_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $checked = true;
}

/**
 * Persist an immutable administrator activity event. A logging problem is written to the PHP error
 * log and never undoes or blocks the change that was just saved.
 */
function adminWriteAudit(PDO $pdo, string $category, string $action, string $item, ?string $oldValue = null, ?string $newValue = null): void
{
    try {
        adminEnsureAuditTable($pdo);
        $user = $_SESSION['bloomco_user'] ?? [];
        $statement = $pdo->prepare('INSERT INTO admin_audit_logs
            (user_id, user_name, user_role, action_category, action_type, item_affected, old_value, new_value, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([
            isset($user['id']) ? (int)$user['id'] : null,
            mb_substr((string)($user['name'] ?? 'Administrator'), 0, 150, 'UTF-8'),
            in_array(($user['role'] ?? ''), ['admin', 'staff', 'florist'], true) ? $user['role'] : 'admin',
            mb_substr($category, 0, 60, 'UTF-8'), mb_substr($action, 0, 80, 'UTF-8'),
            mb_substr($item, 0, 255, 'UTF-8'), $oldValue, $newValue,
            filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: null,
        ]);
    } catch (Throwable $failure) {
        error_log('BloomCo audit log write failed: ' . $failure->getMessage());
    }
}

/** Short label for an order in the audit log, e.g. "Order BC-1042". */
function adminOrderAuditLabel(PDO $pdo, int $id): string
{
    $lookup = $pdo->prepare('SELECT order_number FROM orders WHERE id = ?');
    $lookup->execute([$id]);
    $number = $lookup->fetchColumn();
    return $number !== false && $number !== null ? 'Order ' . $number : 'Order #' . $id;
}

function adminEscape($value): string
{
    return siteEscape((string)$value);
}

function adminInput(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException('The submitted form contains an invalid field.');
    }
    return trim($value);
}

function adminNextOrderStatus(string $status): ?string
{
    return match ($status) {
        'Pending', 'Confirmed' => 'Preparing',
        'Preparing' => 'Out for Delivery',
        'Out for Delivery' => 'Delivered',
        default => null,
    };
}

function adminAdvanceOrder(PDO $pdo, array $input): string
{
    $id = filter_var(adminInput($input, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $current = adminInput($input, 'current_status');
    $next = adminNextOrderStatus($current);
    if ($id === false || $next === null) {
        throw new InvalidArgumentException('Choose a valid order update.');
    }
    $advance = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
    $advance->execute([$next, $id, $current]);
    if ($advance->rowCount() !== 1) {
        throw new InvalidArgumentException('The order changed. Review its latest status and try again.');
    }
    $lookup = $pdo->prepare('SELECT o.order_number, o.fulfillment, o.user_id, COALESCE(o.contact_email, u.email) AS email
                             FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?');
    $lookup->execute([$id]);
    $order = $lookup->fetch(PDO::FETCH_ASSOC);
    $label = checkoutStatusLabel($next, $order['fulfillment'] ?? 'Delivery');
    if ($order && $order['email']) {
        $orderHelp = $order['user_id'] === null
            ? 'Contact the studio if you have questions about this order.'
            : 'Sign in to view your order in My Orders.';
        bloomcoSendMail($order['email'], 'BloomCo order update',
            "Order {$order['order_number']} is now {$label}.\n\n$orderHelp");
    }
    return $label;
}

function adminUpdatePayment(PDO $pdo, array $input): void
{
    $id = filter_var(adminInput($input, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $current = adminInput($input, 'current_payment');
    $next = adminInput($input, 'payment_status');
    $allowed = ['Pending' => ['Paid', 'Failed'], 'Failed' => ['Pending'], 'Paid' => ['Refunded']];
    if ($id === false || !in_array($next, $allowed[$current] ?? [], true)) {
        throw new InvalidArgumentException('Choose a valid payment update.');
    }
    $update = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ? AND payment_status = ?');
    $update->execute([$next, $id, $current]);
    if ($update->rowCount() !== 1) {
        throw new InvalidArgumentException('The payment record changed. Review its current status and try again.');
    }
}

function adminConfigureCheckout(PDO $pdo, string $action, array $input): void
{
    if ($action === 'checkout_promo') {
        $code = strtoupper(adminInput($input, 'code'));
        $percent = filter_var(adminInput($input, 'percent'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        $active = adminInput($input, 'active') === '1' ? 1 : 0;
        if (!preg_match('/\A[A-Z0-9_-]{1,32}\z/', $code) || $percent === false) {
            throw new InvalidArgumentException('Enter a promo code and a percentage from 1 to 100.');
        }
        $pdo->prepare('INSERT INTO promo_codes (code, percent_off, is_active) VALUES (?, ?, ?)
                       ON CONFLICT (code) DO UPDATE SET percent_off = EXCLUDED.percent_off, is_active = EXCLUDED.is_active')
            ->execute([$code, $percent, $active]);
        return;
    }

    $date = adminInput($input, 'date');
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < checkoutNow()->format('Y-m-d')) {
        throw new InvalidArgumentException('Choose today or a future date.');
    }
    if ($action === 'checkout_blackout') {
        $sql = adminInput($input, 'blocked') === '1'
            ? 'INSERT INTO fulfillment_blackouts (blackout_date) VALUES (?) ON CONFLICT (blackout_date) DO NOTHING'
            : 'DELETE FROM fulfillment_blackouts WHERE blackout_date = ?';
        $pdo->prepare($sql)->execute([$date]);
        return;
    }

    $slot = adminInput($input, 'slot');
    $capacity = filter_var(adminInput($input, 'capacity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 500]]);
    if (!isset(CHECKOUT_SLOTS[$slot]) || $capacity === false) {
        throw new InvalidArgumentException('Choose a time slot and enter a capacity from 0 to 500.');
    }
    $pdo->prepare('INSERT INTO fulfillment_slots (fulfillment_date, slot_code, capacity) VALUES (?, ?, ?)
                   ON CONFLICT (fulfillment_date, slot_code) DO UPDATE SET capacity = EXCLUDED.capacity')->execute([$date, $slot, $capacity]);
}

function adminStock(string $value): ?int
{
    if ($value === '') {
        return null;
    }
    $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
    if ($quantity === false) {
        throw new InvalidArgumentException('Stock must be a whole number from 0 to 4,294,967,295, or blank.');
    }
    return $quantity;
}

function adminSaveProduct(PDO $pdo, array $input, array $fields): void
{
    $id = filter_var(adminInput($input, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($id === false) {
        throw new InvalidArgumentException('Select a valid product.');
    }

    $values = [];
    foreach ($fields as $key => [$label, $maxLength]) {
        $value = adminInput($input, $key);
        if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException("$label must contain 1 to $maxLength characters.");
        }
        $values[$key] = $value;
    }
    if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $values['price_php'])) {
        throw new InvalidArgumentException('Enter a nonnegative price with up to two decimal places.');
    }
    $sale = adminInput($input, 'sale_price_php');
    if ($sale !== '' && (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $sale)
        || (float)$sale >= (float)$values['price_php'])) {
        throw new InvalidArgumentException('Sale price must be nonnegative and lower than the regular price.');
    }
    $values['sale_price_php'] = $sale === '' ? null : $sale;
    foreach (['is_featured', 'is_best_seller', 'is_florist_pick', 'available_tomorrow'] as $flag) {
        $values[$flag] = (int)(adminInput($input, $flag) === '1');
    }
    if (!isSiteImagePath($values['image_path'])) {
        throw new InvalidArgumentException('Enter an image path in images/ or an HTTPS image URL.');
    }

    $stock = adminStock(adminInput($input, 'stock_quantity'));
    $active = adminInput($input, 'is_active') === '1' ? 1 : 0;
    $values += ['stock_quantity' => $stock, 'is_active' => $active];

    if ($id === 0) {
        $statement = $pdo->prepare('INSERT INTO products
            (name, occasion, flower_type, product_type, tag, subtitle, care_instructions, price_php, sale_price_php,
             image_path, stock_quantity, is_active, is_featured, is_best_seller, is_florist_pick, available_tomorrow)
            VALUES (:name, :occasion, :flower_type, :product_type, :tag, :subtitle, :care_instructions, :price_php, :sale_price_php,
                    :image_path, :stock_quantity, :is_active, :is_featured, :is_best_seller, :is_florist_pick, :available_tomorrow)');
        $statement->execute($values);
        return;
    }

    $previousStock = adminStock(adminInput($input, 'previous_stock'));
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT stock_quantity FROM products WHERE id = ? FOR UPDATE');
        $statement->execute([$id]);
        $product = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new InvalidArgumentException('This product no longer exists.');
        }

        $currentStock = $product['stock_quantity'] === null ? null : (int)$product['stock_quantity'];
        if ($stock !== $previousStock && $currentStock !== $previousStock) {
            throw new InvalidArgumentException('Stock changed while this form was open. Review the latest quantity and try again.');
        }
        $values['stock_quantity'] = $stock === $previousStock ? $currentStock : $stock;
        $values['id'] = $id;
        $statement = $pdo->prepare('UPDATE products
            SET name = :name, occasion = :occasion, flower_type = :flower_type, product_type = :product_type,
                tag = :tag, subtitle = :subtitle, sale_price_php = :sale_price_php,
                care_instructions = :care_instructions, price_php = :price_php, image_path = :image_path,
                stock_quantity = :stock_quantity, is_active = :is_active, is_featured = :is_featured,
                is_best_seller = :is_best_seller, is_florist_pick = :is_florist_pick, available_tomorrow = :available_tomorrow
            WHERE id = :id');
        $statement->execute($values);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function adminSaveSettings(PDO $pdo, array $settings, array $definitions): void
{
    $values = [];
    foreach ($definitions as $key => $definition) {
        if (!array_key_exists($key, $settings)) {
            throw new InvalidArgumentException('The form is incomplete. Reload the dashboard and try again.');
        }
        $value = adminInput($settings, $key);
        $type = $definition['type'];
        if ($type === 'color' && !preg_match('/\A#[0-9a-fA-F]{6}\z/', $value)) {
            throw new InvalidArgumentException('Choose a valid color for ' . $definition['label'] . '.');
        }
        if ($type === 'image' && !isSiteImagePath($value)) {
            throw new InvalidArgumentException($definition['label'] . ' requires an image path in images/ or an HTTPS image URL.');
        }
        if ($type === 'url' && $value !== '' && (!str_starts_with($value, 'https://') || !filter_var($value, FILTER_VALIDATE_URL))) {
            throw new InvalidArgumentException($definition['label'] . ' requires a valid HTTPS URL.');
        }
        if ($type === 'money' && !preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $value)) {
            throw new InvalidArgumentException($definition['label'] . ' must be a nonnegative amount with up to two decimal places.');
        }
        if ($type === 'select' && !array_key_exists($value, $definition['options'])) {
            throw new InvalidArgumentException('Choose a valid option for ' . $definition['label'] . '.');
        }
        $maxLength = $type === 'textarea' ? 2000 : 255;
        if (mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException($definition['label'] . " must be $maxLength characters or fewer.");
        }
        $values[$key] = $value;
    }

    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value)
            VALUES (?, ?) ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value');
        foreach ($values as $key => $value) {
            $statement->execute([$key, $value]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function adminCategory(PDO $pdo, array $input): string
{
    $do = adminInput($input, 'do');
    $name = adminInput($input, 'name');
    if (in_array($do, ['add', 'rename'], true)) {
        if ($name === '' || mb_strlen($name, 'UTF-8') > 50 || in_array($name, ['Romance', 'Sympathy'], true)) {
            throw new InvalidArgumentException('Enter a category name of up to 50 characters. "Romance" and "Sympathy" are reserved.');
        }
        $taken = $pdo->prepare('SELECT id FROM categories WHERE name = ?');
        $taken->execute([$name]);
        $other = $taken->fetchColumn();
        if ($other !== false && ($do === 'add' || (int)$other !== (int)adminInput($input, 'id'))) {
            throw new InvalidArgumentException('That category already exists.');
        }
    }
    if ($do === 'add') {
        $pdo->prepare('INSERT INTO categories (name, position) SELECT ?, COALESCE(MAX(position), 0) + 1 FROM categories')->execute([$name]);
        return 'Category added.';
    }

    $find = $pdo->prepare('SELECT id, name FROM categories WHERE id = ?');
    $find->execute([(int)adminInput($input, 'id')]);
    $category = $find->fetch(PDO::FETCH_ASSOC);
    if (!$category) {
        throw new InvalidArgumentException('Choose a category.');
    }
    $id = $category['id'];
    $old = $category['name'];

    if ($do === 'rename') {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
            $pdo->prepare('UPDATE products SET occasion = ? WHERE occasion = ?')->execute([$name, $old]);
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
        return 'Category renamed.';
    }
    if ($do === 'toggle') {
        $pdo->prepare('UPDATE categories SET is_visible = NOT is_visible WHERE id = ?')->execute([$id]);
        return 'Category visibility changed.';
    }
    if ($do === 'delete') {
        $count = $pdo->prepare('SELECT COUNT(*) FROM products WHERE occasion = ?');
        $count->execute([$old]);
        if ((int)$count->fetchColumn() > 0) {
            throw new InvalidArgumentException('Cannot delete categories with assigned products.');
        }
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        return 'Category deleted.';
    }
    if ($do === 'assign') {
        $products = $input['products'] ?? [];
        if (!is_array($products) || !$products) {
            throw new InvalidArgumentException('Select at least one product.');
        }
        $update = $pdo->prepare('UPDATE products SET occasion = ? WHERE id = ?');
        foreach ($products as $product) {
            $update->execute([$old, (int)$product]);
        }
        return 'Products assigned.';
    }
    throw new InvalidArgumentException('Unknown category action.');
}
