<?php
/**
 * Homepage
 */
require_once __DIR__ . '/includes/auth.php';

$isHomePage = true;
$pageTitle  = setting('store_name', STORE_NAME) . ' — Your DIY & Hardware Depot in Sta. Cruz, Laguna';

$categories = fetch_all(
    "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
     FROM categories c ORDER BY c.sort_order, c.name"
);

$featured = fetch_all(
    "SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_featured = 1
     ORDER BY p.created_at DESC LIMIT 8"
);

$discounted = fetch_all(
    "SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.original_price IS NOT NULL AND p.original_price > p.price
     ORDER BY (p.price / p.original_price) ASC LIMIT 8"
);

$bestSellers = fetch_all(
    "SELECT p.*, c.name AS category_name, COALESCE(SUM(oi.quantity), 0) AS sold
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN order_items oi ON oi.product_id = p.id
     LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
     WHERE p.is_active = 1
     GROUP BY p.id
     ORDER BY sold DESC, p.created_at DESC
     LIMIT 4"
);

$banners = fetch_all("SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order LIMIT 2");

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$banners || !isset($banners[0])): ?>
<section class="hero">
  <div class="container hero-inner">
    <div>
      <span class="hero-kicker">Your DIY &amp; Hardware Depot</span>
      <h1>Everything you need to <span>build and improve</span> your home.</h1>
      <p><?= e(setting('hero_text', 'EHOME Improvement Center is your one-stop hardware depot in Sta. Cruz, Laguna — providing total solutions for your construction and home improvement needs.')) ?></p>
      <div class="hero-actions">
        <a href="<?= url('shop.php') ?>" class="btn btn-primary">Shop Now</a>
        <a href="<?= url('categories.php') ?>" class="btn btn-outline-light">Browse Categories</a>
      </div>
    </div>
    <div class="hero-media">
      <img src="https://ehomeimprovement.com.ph/admin/photo/Banner%20Index/ehomeradiopicagainagain.jpg" alt="EHome Improvement Center store">
    </div>
  </div>
</section>
<?php else: ?>
<section class="hero">
  <div class="container hero-inner">
    <div>
      <span class="hero-kicker"><?= e($banners[0]['kicker'] ?: 'Your DIY & Hardware Depot') ?></span>
      <h1><?= e($banners[0]['title']) ?></h1>
      <p><?= e($banners[0]['subtitle']) ?></p>
      <div class="hero-actions">
        <a href="<?= e($banners[0]['link_url'] ?: url('shop.php')) ?>" class="btn btn-primary">Shop Now</a>
        <a href="<?= url('categories.php') ?>" class="btn btn-outline-light">Browse Categories</a>
      </div>
    </div>
    <div class="hero-media">
      <img src="<?= e($banners[0]['image_path'] ?: url('assets/images/placeholder.svg')) ?>" alt="<?= e($banners[0]['title']) ?>">
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Categories -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Shop by Categories</h2><div class="sub">Five departments, thousands of solutions</div></div>
      <a href="<?= url('categories.php') ?>" class="see-all">View all &rarr;</a>
    </div>
    <div class="cat-grid">
      <?php foreach ($categories as $cat): ?>
      <a href="<?= url('shop.php?category=' . $cat['id']) ?>" class="cat-card">
        <img src="<?= e($cat['image_path'] ? url($cat['image_path']) : url('assets/images/placeholder.svg')) ?>" alt="<?= e($cat['name']) ?>">
        <h3><?= e($cat['name']) ?></h3>
        <span><?= (int)$cat['product_count'] ?> products</span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Special offers -->
<?php if ($discounted): ?>
<section class="section alt">
  <div class="container">
    <div class="section-head">
      <div><h2>Special Offers</h2><div class="sub">Discounted picks from our departments</div></div>
      <a href="<?= url('shop.php?on_sale=1') ?>" class="see-all">See all offers &rarr;</a>
    </div>
    <div class="prod-grid">
      <?php foreach (array_slice($discounted, 0, 4) as $product) include __DIR__ . '/includes/product-card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Promo banners -->
<section class="section">
  <div class="container promo-grid">
    <div class="promo-card promo-dark">
      <h3>Visit our Lazada &amp; Shopee stores</h3>
      <p>Shop EHome online and enjoy exclusive online-only deals from your trusted hardware depot.</p>
      <a href="<?= url('contact.php') ?>" class="btn btn-outline-light" style="align-self:flex-start;">Ask Us How</a>
    </div>
    <div class="promo-card promo-beige">
      <h3>Commercial Space for Lease</h3>
      <p>Prime spots available along National Highway, Pagsawitan, Sta. Cruz, Laguna.</p>
      <a href="<?= url('contact.php') ?>" class="btn" style="align-self:flex-start;">Inquire Now</a>
    </div>
  </div>
</section>

<!-- Featured products -->
<?php if ($featured): ?>
<section class="section alt">
  <div class="container">
    <div class="section-head">
      <div><h2>Featured Products</h2><div class="sub">Hand-picked by our team</div></div>
      <a href="<?= url('shop.php') ?>" class="see-all">See all &rarr;</a>
    </div>
    <div class="prod-grid">
      <?php foreach (array_slice($featured, 0, 4) as $product) include __DIR__ . '/includes/product-card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Best sellers -->
<?php if ($bestSellers): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Best Sellers</h2><div class="sub">What customers love most</div></div>
      <a href="<?= url('shop.php?sort=popular') ?>" class="see-all">See all &rarr;</a>
    </div>
    <div class="prod-grid">
      <?php foreach ($bestSellers as $product) include __DIR__ . '/includes/product-card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Value props -->
<section class="section alt">
  <div class="container">
    <div class="value-grid">
      <div class="value-card"><div class="value-icon">&#128666;</div><h3>Wide Product Range</h3><p>Total solutions for construction and home improvement under one roof.</p></div>
      <div class="value-card"><div class="value-icon">&#128736;</div><h3>Trusted Brands</h3><p>Stanley, Boysen, Royu, Fujidenzo, Asahi, Yale, Hafele and more.</p></div>
      <div class="value-card"><div class="value-icon">&#128205;</div><h3>Local Legacy</h3><p>Serving Laguna families and builders from our Sta. Cruz store.</p></div>
      <div class="value-card"><div class="value-icon">&#128172;</div><h3>Expert Support</h3><p>Call our customer service hotline for product advice and quotations.</p></div>
    </div>
  </div>
</section>

<!-- About strip -->
<section class="section">
  <div class="container about-strip">
    <div>
      <h2>About EHOME Improvement Center</h2>
      <p><?= e(setting('about_short', 'EHOME IMPROVEMENT CENTER is your DIY and hardware depot, providing total solutions to your construction and home improvement needs. Bringing one family\'s legacy to your homes.')) ?></p>
      <p class="muted">National Highway Brgy. Pagsawitan, Sta. Cruz, Laguna, Philippines 4009</p>
      <a href="<?= url('about.php') ?>" class="btn btn-primary mt-1">Learn More About Us</a>
    </div>
    <img src="https://ehomeimprovement.com.ph/admin/photo/Banner%20Index/ehomeradiopicagainagain.jpg" alt="Inside EHome Improvement Center">
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
