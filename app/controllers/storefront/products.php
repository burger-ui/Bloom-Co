<?php
resumeBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/models/catalog.php';
$loggedInUser = $_SESSION['bloomco_user'] ?? null;

require BLOOMCO_APP . '/views/storefront/products.php';
