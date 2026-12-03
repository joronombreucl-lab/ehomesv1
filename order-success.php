<?php
/**
 * Order confirmation page
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Order Confirmed — ' . setting('store_name', STORE_NAME);

$orderId = (int)($_SESSION['last_order_id'] ?? 0);

if ($orderId > 0) {
    // Customers may only view their own order; guests can view the one just placed via session token
    $order = fetch_one("SELECT * FROM orders WHERE id = ?", [$orderId]);
    $ownsOrder = $order && (
        (is_logged_in() && (int)$order['customer_id'] === (int)current_customer()['id'])
        || (int)($_SESSION['last_order_placed'] ?? 0) === $orderId
    );
} else {
    $order = null;
    $ownsOrder = false;
}

if (!$order || !$ownsOrder) {
    flash('error', 'Order not found.');
    redirect('index.php');
}

$items = fetch_all("SELECT * FROM order_items WHERE order_id = ?", [$orderId]);
$paymentMethods = json_decode(PAYMENT_METHODS, true) ?: [];
$paymentLabel = $paymentMethods[$order['payment_method']] ?? $order['payment_method'];

// Do not allow revisiting this confirmation after leaving (guest protection)
unset($_SESSION['last_order_id'], $_SESSION['last_order_placed']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Thank You for Your Order!</h1>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Order Confirmation</div>
  </div>
</div>

<div class="container form-layout">
  <div class="form-card text-center">
    <div style="font-size:3rem;color:var(--green-700);">&#10003;</div>
    <h2>Order #<?= (int)$order['id'] ?> Confirmed</h2>
    <p class="muted">Placed on <?= e(date('F j, Y, g:i A', strtotime($order['created_at']))) ?></p>
    <div class="alert alert-success mt-2">
      We received your order. Our team will contact you at <strong><?= e($order['customer_phone']) ?></strong> to confirm availability, delivery, and payment.
    </div>

    <div class="panel mt-2" style="text-align:left;">
      <h2>Order Details</h2>
      <table class="data-table">
        <thead><tr><th>Product</th><th>Unit Price</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?></td>
            <td><?= money((float)$item['unit_price']) ?></td>
            <td><?= (int)$item['quantity'] ?></td>
            <td><?= money((float)$item['line_total']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="summary-row mt-2"><span>Subtotal</span><span><?= money((float)$order['subtotal']) ?></span></div>
      <div class="summary-row"><span>Delivery</span><span><?= (float)$order['delivery_fee'] > 0 ? money((float)$order['delivery_fee']) : 'To be confirmed' ?></span></div>
      <div class="summary-row total"><span>Total</span><span><?= money((float)$order['total']) ?></span></div>
      <div class="summary-row"><span>Payment Method</span><span><?= e($paymentLabel) ?></span></div>
      <div class="summary-row"><span>Deliver To</span><span><?= e($order['customer_name']) ?>, <?= e($order['shipping_address']) ?></span></div>
    </div>

    <div class="mt-2">
      <?php if (is_logged_in()): ?>
        <a href="<?= url('orders.php') ?>" class="btn btn-primary">View My Orders</a>
      <?php endif; ?>
      <a href="<?= url('shop.php') ?>" class="btn btn-outline">Continue Shopping</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
