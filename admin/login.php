<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['is_admin'])) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (hash_equals(ADMIN_USERNAME, $username) && password_verify($password, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        redirect('index.php');
    }
    $error = 'Invalid username or password. / अमान्य प्रयोगकर्ता नाम वा पासवर्ड।';
}

$pageTitle = 'Admin Login | Nepal Rescue';
$assetBase = '../';
require __DIR__ . '/../includes/header.php';
?>

    <section class="hero" style="max-width:420px;margin:40px auto 0">
      <h2>Admin Login / प्रशासक लगइन</h2>
      <p>For authorized rescue coordination staff only.<br><strong>अधिकृत उद्धार समन्वय कर्मचारीका लागि मात्र।</strong></p>
    </section>

    <?php if ($error): ?>
      <div class="status error" style="display:block;max-width:420px;margin:0 auto 14px"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" style="max-width:420px;margin:0 auto">
      <?= csrf_field() ?>
      <div class="field full" style="margin-bottom:14px">
        <label for="username">Username / प्रयोगकर्ता नाम</label>
        <input id="username" name="username" type="text" required autofocus />
      </div>
      <div class="field full" style="margin-bottom:14px">
        <label for="password">Password / पासवर्ड</label>
        <input id="password" name="password" type="password" required />
      </div>
      <div class="actions">
        <button type="submit" class="primary">Login / लगइन</button>
      </div>
    </form>

<?php
require __DIR__ . '/../includes/footer.php';
?>
