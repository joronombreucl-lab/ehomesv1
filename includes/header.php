<?php
/**
 * Shared page header + navigation
 * Usage: require_once __DIR__ . '/includes/header.php';
 *   set $pageTitle before including. Set $isHomePage = true on index.php.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? setting('store_name', STORE_NAME);
$isHomePage = $isHomePage ?? false;
$cartCount = cart_count();
$customer  = current_customer();
$flashes   = get_flashes();

$mainNav = [
    'index.php'      => 'Home',
    'shop.php'       => 'Shop',
    'categories.php' => 'Categories',
    'about.php'      => 'About Us',
    'contact.php'    => 'Contact',
];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<?php if (!empty($extraCss)) echo $extraCss; ?>
</head>
<body>

<div class="announce-bar">
  <div class="container">
    <span>Hotline <b><?= e(setting('store_phone', STORE_PHONE)) ?></b></span>
    <span><?= e(setting('store_mobile', STORE_MOBILE)) ?></span>
  </div>
</div>

<header class="site-header">
  <div class="container header-main">
    <a href="<?= url('index.php') ?>" class="logo">
      <span class="logo-mark">E</span>
      <span class="logo-text"><strong>EHOME</strong><small>Improvement Center</small></span>
    </a>
    <form class="search-form" action="<?= url('shop.php') ?>" method="get">
      <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search for products, brands, categories..." aria-label="Search products">
      <button type="submit">Search</button>
    </form>
    <div class="header-actions">
      <?php if ($customer): ?>
        <a href="<?= url('account.php') ?>" class="header-link">Hi, <?= e(explode(' ', $customer['name'])[0]) ?></a>
        <a href="<?= url('actions/logout.php') ?>" class="header-link">Sign Out</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="header-link">Sign In</a>
        <a href="<?= url('register.php') ?>" class="header-link">Register</a>
      <?php endif; ?>
      <a href="<?= url('cart.php') ?>" class="header-link cart-link">
        Cart
        <?php if ($cartCount > 0): ?><span class="cart-count" id="cart-count"><?= $cartCount ?></span><?php endif; ?>
      </a>
    </div>
  </div>
</header>

<nav class="main-nav">
  <div class="container">
    <ul>
      <?php foreach ($mainNav as $link => $label): ?>
        <li><a href="<?= url($link) ?>" <?= $currentPage === $link ? 'class="active"' : '' ?>><?= $label ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</nav>

<?php foreach ($flashes as $f): ?>
  <div class="container mt-2">
    <div class="alert alert-<?= e($f['type']) === 'error' ? 'error' : 'success' ?>"><?= e($f['message']) ?></div>
  </div>
<?php endforeach; ?>
