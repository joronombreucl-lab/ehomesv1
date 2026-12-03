<?php
/**
 * Shop — product catalog with search, filters, sorting, pagination
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Shop — ' . setting('store_name', STORE_NAME);

// ---- Input ----
$q         = trim((string)($_GET['q'] ?? ''));
$categoryId = (int)($_GET['category'] ?? 0);
$minPrice  = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$maxPrice  = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
$onSale    = !empty($_GET['on_sale']);
$inStock   = !empty($_GET['in_stock']);
$sort      = (string)($_GET['sort'] ?? 'newest');
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 12;

$allowedSorts = ['newest', 'price_asc', 'price_desc', 'name_asc', 'popular'];
if (!in_array($sort, $allowedSorts, true)) $sort = 'newest';

// ---- Build query safely ----
$where  = ["p.is_active = 1"];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($categoryId > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryId;
}
if ($minPrice !== null) {
    $where[] = "p.price >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = "p.price <= ?";
    $params[] = $maxPrice;
}
if ($onSale) {
    $where[] = "p.original_price IS NOT NULL AND p.original_price > p.price";
}
if ($inStock) {
    $where[] = "p.stock > 0";
}

$whereSql = implode(' AND ', $where);

$orderBy = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.name ASC',
    'popular'    => 'sold DESC, p.created_at DESC',
][$sort];

$total = (int)fetch_value(
    "SELECT COUNT(*)
     FROM products p
     LEFT JOIN order_items oi ON oi.product_id = p.id
     LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
     WHERE $whereSql",
    $params
);

$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$products = fetch_all(
    "SELECT p.*, c.name AS category_name, COALESCE(SUM(oi.quantity), 0) AS sold
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN order_items oi ON oi.product_id = p.id
     LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
     WHERE $whereSql
     GROUP BY p.id
     ORDER BY $orderBy
     LIMIT $perPage OFFSET $offset",
    $params
);

$categories = fetch_all("SELECT id, name FROM categories ORDER BY sort_order, name");

// ---- Build query string preserving filters ----
function shop_query(array $overrides = []): string {
    $defaults = [
        'q' => $_GET['q'] ?? '', 'category' => $_GET['category'] ?? '',
        'min_price' => $_GET['min_price'] ?? '', 'max_price' => $_GET['max_price'] ?? '',
        'on_sale' => isset($_GET['on_sale']) ? '1' : '', 'in_stock' => isset($_GET['in_stock']) ? '1' : '',
        'sort' => $_GET['sort'] ?? 'newest', 'page' => $_GET['page'] ?? '',
    ];
    $merged = array_merge($defaults, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h1><?= $q !== '' ? 'Search Results' : 'Shop All Products' ?></h1>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Shop<?= $q !== '' ? ' / "' . e($q) . '"' : '' ?></div>
  </div>
</div>

<div class="container shop-layout">
  <aside class="filter-panel">
    <h3>Filters</h3>
    <form action="<?= url('shop.php') ?>" method="get">
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

      <div class="filter-group">
        <label for="fcat">Category</label>
        <select id="fcat" name="category">
          <option value="0">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-group">
        <label>Price Range (&#8369;)</label>
        <div class="price-inputs">
          <input type="number" name="min_price" placeholder="Min" min="0" step="0.01" value="<?= $minPrice !== null ? e((string)$minPrice) : '' ?>">
          <span>&ndash;</span>
          <input type="number" name="max_price" placeholder="Max" min="0" step="0.01" value="<?= $maxPrice !== null ? e((string)$maxPrice) : '' ?>">
        </div>
      </div>

      <div class="filter-group">
        <label><input type="checkbox" name="on_sale" value="1" <?= $onSale ? 'checked' : '' ?>> On sale only</label>
        <label><input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?>> In stock only</label>
      </div>

      <input type="hidden" name="sort" value="<?= e($sort) ?>">
      <button type="submit" class="btn btn-primary btn-block btn-sm">Apply Filters</button>
      <a href="<?= url('shop.php') ?>" class="btn btn-outline btn-block btn-sm mt-1">Reset</a>
    </form>
  </aside>

  <div>
    <div class="shop-toolbar">
      <span class="count">Showing <?= count($products) ?> of <?= $total ?> product<?= $total === 1 ? '' : 's' ?></span>
      <div>
        <select onchange="window.location.href='<?= e(url('shop.php')) . e(shop_query(['page' => ''])) ?>&sort=' + this.value">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Sort: Newest</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
          <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
          <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
        </select>
      </div>
    </div>

    <?php if (!$products): ?>
      <div class="empty-state">
        <div class="big">&#128269;</div>
        <h3>No products found</h3>
        <p>Try adjusting your search or filters.</p>
        <a href="<?= url('shop.php') ?>" class="btn btn-primary btn-sm mt-2">Clear Filters</a>
      </div>
    <?php else: ?>
      <div class="prod-grid">
        <?php foreach ($products as $product) include __DIR__ . '/includes/product-card.php'; ?>
      </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="<?= e(url('shop.php') . shop_query(['page' => $page - 1])) ?>">&larr; Prev</a>
      <?php endif; ?>
      <?php
      $start = max(1, $page - 2);
      $end = min($pages, $page + 2);
      for ($i = $start; $i <= $end; $i++):
      ?>
        <?php if ($i === $page): ?>
          <span class="current"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= e(url('shop.php') . shop_query(['page' => $i])) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $pages): ?>
        <a href="<?= e(url('shop.php') . shop_query(['page' => $page + 1])) ?>">Next &rarr;</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
