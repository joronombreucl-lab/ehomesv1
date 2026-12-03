<?php
/**
 * Customer registration
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Create Account — ' . setting('store_name', STORE_NAME);

if (is_logged_in()) redirect('account.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $address  = trim((string)($_POST['address'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Please enter a valid email address.';
    if ($phone === '' || mb_strlen($phone) > 40) $errors[] = 'Please enter a contact number.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            $id = register_customer($name, $email, $password, $phone, $address);
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $id;
            flash('success', 'Welcome to EHOME! Your account has been created.');
            redirect('account.php');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="form-card">
    <h2 class="text-center">Create Account</h2>
    <p class="muted text-center mb-2">Sign up for faster checkout and order tracking</p>

    <?php if ($errors): ?>
      <div class="alert alert-error"><ul style="list-style:disc;padding-left:20px;"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form action="<?= url('register.php') ?>" method="post">
      <?= csrf_field() ?>
      <div class="field mb-2">
        <label for="rg-name">Full Name</label>
        <input type="text" id="rg-name" name="name" required maxlength="120" value="<?= e($_POST['name'] ?? '') ?>">
      </div>
      <div class="field mb-2">
        <label for="rg-email">Email Address</label>
        <input type="email" id="rg-email" name="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email">
      </div>
      <div class="field mb-2">
        <label for="rg-phone">Contact Number</label>
        <input type="text" id="rg-phone" name="phone" required maxlength="40" value="<?= e($_POST['phone'] ?? '') ?>">
      </div>
      <div class="field mb-2">
        <label for="rg-address">Delivery Address</label>
        <textarea id="rg-address" name="address" rows="2" maxlength="500"><?= e($_POST['address'] ?? '') ?></textarea>
      </div>
      <div class="field mb-2">
        <label for="rg-pass">Password</label>
        <input type="password" id="rg-pass" name="password" required minlength="8" autocomplete="new-password">
        <small>At least 8 characters.</small>
      </div>
      <div class="field mb-2">
        <label for="rg-pass2">Confirm Password</label>
        <input type="password" id="rg-pass2" name="password_confirm" required minlength="8" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <div class="auth-alt">
      Already have an account? <a href="<?= url('login.php') ?>">Sign in</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
