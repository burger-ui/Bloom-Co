<?php
// The standalone prototype (separate "bloomco" database) has been removed.
// Content and Promotions now lives in the admin dashboard and feeds the storefront.
header('Location: admin.php#content', true, 301);
exit;
