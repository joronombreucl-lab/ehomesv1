<?php
/**
 * Product details
 */
require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$product = fetch_one(
    "SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1",
    [$id]
);

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container empty-state" style="padding:80px 20px;"><div class="big">&#128683;</div><h2>Product not found</h2><p class="mt-1">It may have been removed or is no longer available.</p><a href="' . e(url('shop.php')) . '" class="btn btn-primary btn-sm mt-2">Back to Shop</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['name'] . ' — ' . setting('store_name', STORE_NAME);

$images = fetch_all(
    "SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id",
    $id
);

$related = fetch_all(
    "SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1
     ORDER BY p.is_featured DESC, RAND() LIMIT 4",
    [(int)$product['category_id'], $id]
);

$stock   = (int)$product['stock'];
$oldPrice = $product['original_price'] !== null && (float)$product['original_price'] > (float)$product['price'] ? (float)$product['original_price'] : null;
$offPct  = $oldPrice ? (int)round((1 - (float)$product['price'] / $oldPrice) * 100) : 0;

$specs = [];
if (!empty($product['brand'])) $specs['Brand'] = $product['brand'];
if (!empty($product['sku'])) $specs['Model / SKU'] = $product['sku'];
if (!empty($product['specifications'])) {
    foreach (preg_split('/\r\n|\r|\n/', trim($product['specifications'])) as $line) {
        if ($line === '') continue;
        $parts = explode(':', $line, 2);
        if (count($parts) === 2) {
            $specs[trim($parts[0])] = trim($parts[1]);
        } else {
            $specs['Detail'] = trim($parts[0]);
        }
    }
}

require_once __DIR__ . '/includes/header.php';

$mainImage = $product['image_path'] ?: ($images[0]['image_path'] ?? null);
?>

<div class="page-banner">
  <div class="container">
    <h1>Product Details</h1>
    <div class="breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('shop.php') ?>">Shop</a>
      <?php if ($product['category_name']): ?> / <a href="<?= url('shop.php?category=' . (int)$product['category_id']) ?>"><?= e($product['category_name']) ?></a><?php endif; ?>
      / <?= e($product['name']) ?>
    </div>
  </div>
</div>

<div class="container pdp">
  <div class="pdp-gallery">
    <img class="main" src="<?= e($mainImage ? url($mainImage) : url('assets/images/placeholder.svg')) ?>" alt="<?= e($product['name']) ?>">
    <?php if (count($images) > 1): ?>
    <div class="pdp-thumbs">
      <?php foreach ($images as $img): ?>
        <img src="<?= e(url($img['image_path'])) ?>" alt="<?= e($product['name']) ?> thumbnail" class="<?= url($img['image_path']) === url($mainImage) ? 'active' : '' ?>">
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="pdp-info">
    <?php if ($product['category_name']): ?><div class="prod-cat"><?= e($product['category_name']) ?></div><?php endif; ?>
    <h1><?= e($product['name']) ?></h1>
    <div class="pdp-price">
      <span class="price"><?= money((float)$product['price']) ?></span>
      <?php if ($oldPrice): ?><span class="price-old"><?= money($oldPrice) ?></span><?php endif; ?>
      <?php if ($offPct > 0): ?><span class="badge badge-sale" style="position:static;"><?= $offPct ?>% OFF</span><?php endif; ?>
      <?php if (!empty($product['is_sample'])): ?><span class="badge badge-sample" style="position:static;">Sample product</span><?php endif; ?>
    </div>
    <div class="pdp-meta">
      <?php if ($stock > 5): ?>
        <span class="stock-in">&#10003; In Stock (<?= $stock ?> available)</span>
      <?php elseif ($stock > 0): ?>
        <span class="stock-low">Only <?= $stock ?> left in stock</span>
      <?php else: ?>
        <span class="stock-out">Out of Stock</span>
      <?php endif; ?>
      <?php if (!empty($product['sku'])): ?> &nbsp;&middot;&nbsp; SKU: <?= e($product['sku']) ?><?php endif; ?>
    </div>

    <?php if ($stock > 0): ?>
    <form action="<?= url('actions/cart.php') ?>" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <div class="qty-row">
        <div class="qty-selector">
          <button type="button" aria-label="Decrease quantity">&minus;</button>
          <input type="number" name="qty" value="1" min="1" max="<?= max(1, $stock) ?>">
          <button type="button" aria-label="Increase quantity">+</button>
        </div>
        <button type="submit" class="btn btn-primary">Add to Cart</button>
        <a href="<?= url('cart.php') ?>" class="btn btn-outline">View Cart</a>
      </div>
    </form>
    <?php else: ?>
    <div class="qty-row">
      <button class="btn btn-outline" disabled>Currently Unavailable</button>
      <a href="<?= url('contact.php') ?>" class="btn btn-outline">Inquire About This Item</a>
    </div>
    <?php endif; ?>

    <?php if (!empty($product['description'])): ?>
    <div class="pdp-desc">
      <h2>Description</h2>
      <p class="muted" style="font-size:0.93rem; white-space:pre-line;"><?= e($product['description']) ?></p>
    </div>
    <?php endif; ?>

    <?php if ($specs): ?>
    <div class="pdp-specs">
      <h2>Specifications</h2>
      <table>
        <?php foreach ($specs as $label => $value): ?>
        <tr><td><?= e($label) ?></td><td><?= e($value) ?></td></tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($related): ?>
<section class="section alt">
  <div class="container">
    <div class="section-head"><div><h2>Related Products</h2><div class="sub">More from <?= e($product['category_name'] ?: 'our catalog') ?></div></div></div>
    <div class="prod-grid">
      <?php foreach ($related as $relatedProduct) { $product = $relatedProduct; include __DIR__ . '/includes/product-card.php'; } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
