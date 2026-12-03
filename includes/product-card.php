<?php
/**
 * Reusable product card
 * Expects $product with keys: id, name, slug(optional), category_name, price,
 * original_price, image_path, stock, is_sample (optional)
 */
$cardPid    = (int)$product['id'];
$cardName   = $product['name'];
$cardCat    = $product['category_name'] ?? '';
$cardPrice  = (float)$product['price'];
$cardOld    = isset($product['original_price']) && (float)$product['original_price'] > $cardPrice ? (float)$product['original_price'] : null;
$cardImg    = $product['image_path'] ? url($product['image_path']) : url('assets/images/placeholder.svg');
$cardStock  = (int)($product['stock'] ?? 0);
$cardSample = !empty($product['is_sample']);
$cardOff    = $cardOld ? (int)round((1 - $cardPrice / $cardOld) * 100) : 0;
?>
<article class="prod-card">
  <div class="prod-thumb">
    <?php if ($cardOff > 0): ?><span class="badge badge-sale">-<?= $cardOff ?>%</span><?php endif; ?>
    <?php if ($cardSample): ?><span class="badge badge-sample" style="left:auto; right:10px;">Sample</span><?php endif; ?>
    <?php if ($cardStock <= 0): ?><span class="badge badge-out" style="left:auto;right:10px;<?= $cardSample ? 'top:38px;' : '' ?>">Out of Stock</span><?php endif; ?>
    <a href="<?= url('product.php?id=' . $cardPid) ?>">
      <img src="<?= e($cardImg) ?>" alt="<?= e($cardName) ?>" loading="lazy">
    </a>
  </div>
  <div class="prod-body">
    <?php if ($cardCat): ?><div class="prod-cat"><?= e($cardCat) ?></div><?php endif; ?>
    <a href="<?= url('product.php?id=' . $cardPid) ?>" class="prod-name"><?= e($cardName) ?></a>
    <div class="prod-price">
      <span class="price"><?= money($cardPrice) ?></span>
      <?php if ($cardOld): ?><span class="price-old"><?= money($cardOld) ?></span><?php endif; ?>
    </div>
    <div class="prod-actions">
      <?php if ($cardStock > 0): ?>
        <form action="<?= url('actions/cart.php') ?>" method="post" class="js-add-to-cart">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= $cardPid ?>">
          <input type="hidden" name="qty" value="1">
          <button type="submit" class="btn btn-primary btn-sm btn-block">Add to Cart</button>
        </form>
      <?php else: ?>
        <a href="<?= url('product.php?id=' . $cardPid) ?>" class="btn btn-outline btn-sm btn-block">View Details</a>
      <?php endif; ?>
    </div>
  </div>
</article>
