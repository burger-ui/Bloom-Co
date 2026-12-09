<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Generate the same schema in a separate namespace for the public demo.
$sql = "CREATE SCHEMA bloomco_demo;\nREVOKE ALL ON SCHEMA bloomco_demo FROM PUBLIC;\n";
foreach (['schema.sql', 'sessions.sql', 'seed_categories.sql', 'seed_products.sql'] as $file) {
    $source = file_get_contents(__DIR__ . '/' . $file);
    if ($source === false) {
        exit(1);
    }
    $source = preg_replace('/^BEGIN;\r?\n|^COMMIT;\r?$/m', '', $source);
    $sql .= str_replace(['public.', 'SCHEMA public ', 'bloomco_runtime'],
        ['bloomco_demo.', 'SCHEMA bloomco_demo ', 'bloomco_demo_runtime'], $source) . "\n";
}
echo "BEGIN;\n", $sql, "COMMIT;\n";
