<?php
/**
 * Categories overview
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Categories — ' . setting('store_name', STORE_NAME);

$categories = fetch_all(
    "SELECT c.*,
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count,
        (SELECT p2.image_path FROM products p2 WHERE p2.category_id = c.id AND p2.is_active = 1 AND p2.image_path IS NOT NULL ORDER BY p2.is_featured DESC, p2.id ASC LIMIT 1) AS sample_image
     FROM categories c ORDER BY c.sort_order, c.name"
);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Product Categories</h1>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Categories</div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Shop by Department</h2><div class="sub">Everything organized for your next project</div></div>
    </div>
    <div class="cat-grid" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr));">
      <?php foreach ($categories as $cat): ?>
      <a href="<?= url('shop.php?category=' . (int)$cat['id']) ?>" class="cat-card">
        <img src="<?= e($cat['image_path'] ? url($cat['image_path']) : ($cat['sample_image'] ? url($cat['sample_image']) : url('assets/images/placeholder.svg'))) ?>" alt="<?= e($cat['name']) ?>">
        <h3><?= e($cat['name']) ?></h3>
        <span><?= (int)$cat['product_count'] ?> products</span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
