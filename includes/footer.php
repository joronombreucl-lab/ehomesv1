<?php
/**
 * Shared footer
 */
$footerSettings = settings();
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="logo" style="margin-bottom:14px;">
          <span class="logo-mark">E</span>
          <span class="logo-text"><strong style="color:#fff;">EHOME</strong><small style="color:var(--gray-300);">Improvement Center</small></span>
        </div>
        <p><?= e(setting('about_short', 'EHOME IMPROVEMENT CENTER is your DIY and hardware depot, providing total solutions to your construction and home improvement needs. Bringing one family\'s legacy to your homes.')) ?></p>
      </div>
      <div>
        <h4>Quick Links</h4>
        <ul>
          <li><a href="<?= url('shop.php') ?>">Shop</a></li>
          <li><a href="<?= url('categories.php') ?>">Categories</a></li>
          <li><a href="<?= url('about.php') ?>">About Us</a></li>
          <li><a href="<?= url('contact.php') ?>">Contact Us</a></li>
        </ul>
      </div>
      <div>
        <h4>Customer Service</h4>
        <ul>
          <li><a href="<?= url('cart.php') ?>">Shopping Cart</a></li>
          <li><a href="<?= url('account.php') ?>">My Account</a></li>
          <li><a href="<?= url('orders.php') ?>">Order History</a></li>
          <li><a href="<?= url('login.php') ?>">Sign In</a></li>
        </ul>
      </div>
      <div>
        <h4>Contact Us</h4>
        <ul class="footer-contact">
          <li><?= e(setting('store_address', STORE_ADDRESS)) ?></li>
          <li><?= e(setting('store_phone', STORE_PHONE)) ?></li>
          <li><?= e(setting('store_mobile', STORE_MOBILE)) ?></li>
          <li><?= e(setting('store_email', STORE_EMAIL)) ?></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(setting('store_name', STORE_NAME)) ?> All Rights Reserved.</span>
      <span>Prices and availability are subject to change. Please call to confirm.</span>
    </div>
  </div>
</footer>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
