<?php
/**
 * Customer login
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Sign In — ' . setting('store_name', STORE_NAME);

if (is_logged_in()) redirect('account.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors && attempt_customer_login($email, $password)) {
        flash('success', 'Welcome back!');
        $target = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        if ($target && str_starts_with($target, '/')) {
            header('Location: ' . $target);
            exit;
        }
        redirect('account.php');
    } elseif (!$errors) {
        $errors[] = 'Incorrect email or password.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="form-card">
    <h2 class="text-center">Welcome Back</h2>
    <p class="muted text-center mb-2">Sign in to your EHome account</p>

    <?php if ($errors): ?>
      <div class="alert alert-error"><ul style="list-style:disc;padding-left:20px;"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form action="<?= url('login.php') ?>" method="post">
      <?= csrf_field() ?>
      <div class="field mb-2">
        <label for="lg-email">Email Address</label>
        <input type="email" id="lg-email" name="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email">
      </div>
      <div class="field mb-2">
        <label for="lg-pass">Password</label>
        <input type="password" id="lg-pass" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <div class="auth-alt">
      New to EHOME? <a href="<?= url('register.php') ?>">Create an account</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
