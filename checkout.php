<?php
/**
 * Checkout
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Checkout — ' . setting('store_name', STORE_NAME);

$cart = cart_items();
$items = $cart['items'];

if (!$items) {
    flash('error', 'Your cart is empty.');
    redirect('shop.php');
}

$customer = current_customer();
$paymentMethods = json_decode(PAYMENT_METHODS, true) ?: ['cod' => 'Cash on Delivery'];
$deliveryFee = (float)DELIVERY_FEE;
$subtotal = $cart['subtotal'];
$total = $subtotal + $deliveryFee;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name    = trim((string)($_POST['name'] ?? ''));
    $email   = trim((string)($_POST['email'] ?? ''));
    $phone   = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $payment = (string)($_POST['payment_method'] ?? '');
    $notes   = trim((string)($_POST['notes'] ?? ''));

    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($phone === '' || mb_strlen($phone) > 40) $errors[] = 'Please enter a contact number.';
    if ($address === '' || mb_strlen($address) > 500) $errors[] = 'Please enter your delivery address.';
    if (!array_key_exists($payment, $paymentMethods)) $errors[] = 'Please choose a payment method.';

    // Validate stock before placing the order
    foreach ($items as $item) {
        if ((int)$item['stock'] < $item['qty']) {
            $errors[] = 'Sorry, "' . $item['name'] . '" only has ' . (int)$item['stock'] . ' left in stock. Please update your cart.';
        }
    }

    if (!$errors) {
        $orderId = place_order(
            [
                'customer_id' => $customer['id'] ?? null,
                'name' => $name, 'email' => $email, 'phone' => $phone,
                'address' => $address,
            ],
            [
                'items' => $items, 'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee, 'total' => $total,
            ],
            $payment,
            $notes
        );
        cart_clear();
        $_SESSION['last_order_id'] = $orderId;
        $_SESSION['last_order_placed'] = $orderId;
        redirect('order-success.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Checkout</h1>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('cart.php') ?>">Cart</a> / Checkout</div>
  </div>
</div>

<div class="container cart-layout">
  <div class="form-card">
    <h2>Delivery &amp; Contact Details</h2>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <ul style="list-style:disc;padding-left:20px;">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!$customer): ?>
      <p class="muted mb-2">Have an account? <a href="<?= url('login.php') ?>" style="color:var(--green-700);font-weight:600;">Sign in</a> for faster checkout — or continue as a guest below.</p>
    <?php endif; ?>

    <form action="<?= url('checkout.php') ?>" method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field full">
          <label for="co-name">Full Name *</label>
          <input type="text" id="co-name" name="name" required maxlength="120" value="<?= e($_POST['name'] ?? $customer['name'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="co-email">Email Address *</label>
          <input type="email" id="co-email" name="email" required maxlength="190" value="<?= e($_POST['email'] ?? $customer['email'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="co-phone">Contact Number *</label>
          <input type="text" id="co-phone" name="phone" required maxlength="40" value="<?= e($_POST['phone'] ?? $customer['phone'] ?? '') ?>">
        </div>
        <div class="field full">
          <label for="co-address">Complete Delivery Address *</label>
          <textarea id="co-address" name="address" rows="3" required maxlength="500"><?= e($_POST['address'] ?? $customer['address'] ?? '') ?></textarea>
        </div>
        <div class="field full">
          <label for="co-payment">Payment Method *</label>
          <select id="co-payment" name="payment_method" required>
            <?php foreach ($paymentMethods as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= ($_POST['payment_method'] ?? 'cod') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <small>Our team will contact you to confirm payment and delivery arrangements.</small>
        </div>
        <div class="field full">
          <label for="co-notes">Order Notes (optional)</label>
          <textarea id="co-notes" name="notes" rows="2" maxlength="1000"><?= e($_POST['notes'] ?? '') ?></textarea>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block mt-2">Place Order &mdash; <?= money($total) ?></button>
      <p class="muted text-center mt-1" style="font-size:0.8rem;">By placing this order you agree to be contacted by our team to confirm availability and delivery.</p>
    </form>
  </div>

  <aside class="summary-card">
    <h3>Your Order</h3>
    <?php foreach ($items as $item): ?>
      <div class="summary-row">
        <span><?= e($item['name']) ?> &times; <?= (int)$item['qty'] ?></span>
        <span><?= money($item['line_total']) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="summary-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
    <div class="summary-row"><span>Delivery</span><span><?= $deliveryFee > 0 ? money($deliveryFee) : 'To be confirmed' ?></span></div>
    <div class="summary-row total"><span>Total</span><span><?= money($total) ?></span></div>
    <a href="<?= url('cart.php') ?>" class="btn btn-outline btn-block btn-sm mt-2">Edit Cart</a>
  </aside>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
