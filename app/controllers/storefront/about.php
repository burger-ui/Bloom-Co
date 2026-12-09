<?php
resumeBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
$loggedInUser = $_SESSION['bloomco_user'] ?? null;

require BLOOMCO_APP . '/views/storefront/about.php';
