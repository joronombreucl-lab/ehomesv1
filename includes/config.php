<?php
/**
 * EHome Improvement Center — Site Configuration
 * ------------------------------------------------
 * EDIT ONLY THIS FILE when deploying to InfinityFree.
 * 1. Create a MySQL database in the InfinityFree control panel.
 * 2. Import database/ehome.sql through phpMyAdmin.
 * 3. Copy the values below from the InfinityFree "MySQL Databases" page.
 */

// --- Database (from InfinityFree control panel > MySQL Databases) ---
define('DB_HOST', 'sqlXXX.infinityfree.com');   // e.g. sql105.infinityfree.com
define('DB_NAME', 'ifXXXXXXX_ehome');           // e.g. if0_12345678_ehome
define('DB_USER', 'ifXXXXXXX');                 // your InfinityFree username
define('DB_PASS', 'YOUR_PASSWORD');             // your InfinityFree database password

// --- Site paths ---
// Base URL path of the site (usually '/' when uploaded into htdocs/).
// If installed in a subfolder, use e.g. '/ehome'.
define('BASE_URL', '/');

// --- Store settings (defaults; editable later in Admin > Settings) ---
define('STORE_NAME', 'EHOME Improvement Center Inc.');
define('STORE_PHONE', '(049) 808-3536 / 808-5622 / 808-5436');
define('STORE_MOBILE', 'Globe: 0926-747-2564 / Smart: 0960-569-7428');
define('STORE_EMAIL', 'ehome_ic@yahoo.com');
define('STORE_ADDRESS', 'National Highway Brgy. Pagsawitan, Sta. Cruz, Laguna, Philippines 4009');

// --- Orders ---
// Payment methods shown at checkout (labels only; no online payment processing).
define('PAYMENT_METHODS', json_encode([
    'cod'            => 'Cash on Delivery',
    'bank_transfer'  => 'Bank Transfer (details provided after ordering)',
    'store_pickup'   => 'Pay at Store upon Pick-up',
]));

define('DELIVERY_FEE', 0.00); // Flat delivery fee; 0 = quote at checkout / store confirms

// --- Security ---
define('SESSION_NAME', 'EHOMESESS');
define('CSRF_TOKEN_NAME', 'csrf_token');

// --- Error handling: display errors in development, disable on live hosting ---
define('APP_DEBUG', false);
