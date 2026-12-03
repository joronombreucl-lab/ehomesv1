<?php
/**
 * Shopping cart
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Shopping Cart — ' . setting('store_name', STORE_NAME);

$cart = cart_items();
$items = $cart['items'];
$subtotal = $cart['subtotal'];
$deliveryFee = (float)DELIVERY_FEE;

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Shopping Cart</h1>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Cart</div>
  </div>
</div>

<div class="container cart-layout">
  <?php if (!$items): ?>
    <div class="empty-state">
      <div class="big">&#128717;</div>
      <h2>Your cart is empty</h2>
      <p class="mt-1">Browse our departments and add items to get started.</p>
      <a href="<?= url('shop.php') ?>" class="btn btn-primary mt-2">Start Shopping</a>
    </div>
  <?php else: ?>
    <div>
      <table class="cart-table">
        <thead>
          <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td>
              <div class="cart-item">
                <img src="<?= e($item['image_path'] ? url($item['image_path']) : url('assets/images/placeholder.svg')) ?>" alt="<?= e($item['name']) ?>">
                <div>
                  <div class="name"><a href="<?= url('product.php?id=' . (int)$item['id']) ?>"><?= e($item['name']) ?></a></div>
                  <div class="cat"><?= e($item['category_name'] ?? '') ?></div>
                  <?php if ((int)$item['stock'] < $item['qty']): ?>
                    <div class="cat" style="color:var(--red-600);">Only <?= (int)$item['stock'] ?> in stock</div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td><?= money((float)$item['price']) ?></td>
            <td>
              <form action="<?= url('actions/cart.php') ?>" method="post" class="js-qty-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                <div class="qty-selector">
                  <button type="button" aria-label="Decrease quantity">&minus;</button>
                  <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="0" max="<?= max(1, (int)$item['stock']) ?>" data-autosubmit>
                  <button type="button" aria-label="Increase quantity">+</button>
                </div>
              </form>
            </td>
            <td><strong><?= money($item['line_total']) ?></strong></td>
            <td>
              <form action="<?= url('actions/cart.php') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="link-danger" data-confirm="Remove this item from your cart?">Remove</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="mt-2">
        <a href="<?= url('shop.php') ?>" class="btn btn-outline btn-sm">&larr; Continue Shopping</a>
        <form action="<?= url('actions/cart.php') ?>" method="post" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="clear">
          <button type="submit" class="btn btn-outline btn-sm" data-confirm="Empty your entire cart?">Clear Cart</button>
        </form>
      </div>
    </div>

    <aside class="summary-card">
      <h3>Order Summary</h3>
      <div class="summary-row"><span>Subtotal (<?= (int)$cart['count'] ?> item<?= $cart['count'] === 1 ? '' : 's' ?>)</span><span><?= money($subtotal) ?></span></div>
      <div class="summary-row"><span>Estimated Delivery</span><span><?= $deliveryFee > 0 ? money($deliveryFee) : 'Calculated at checkout' ?></span></div>
      <div class="summary-row total"><span>Total</span><span><?= money($subtotal + $deliveryFee) ?></span></div>
      <a href="<?= url('checkout.php') ?>" class="btn btn-primary btn-block mt-2">Proceed to Checkout</a>
      <p class="muted text-center mt-2" style="font-size:0.8rem;">
        Payment methods: <?= e(implode(' &middot; ', array_values(json_decode(PAYMENT_METHODS, true) ?: []))) ?>
      </p>
    </aside>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
