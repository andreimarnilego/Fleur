<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['user_id'])) { header('Location: ' . BASE_URL . '/admin/dashboard.php'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf($_POST['csrf_token']??null);
    $email=trim((string)($_POST['email']??'')); $password=(string)($_POST['password']??'');
    $stmt=db()->prepare('SELECT id,full_name,email,password_hash,role FROM users WHERE email=? LIMIT 1'); $stmt->execute([$email]); $user=$stmt->fetch();
    if ($user && password_verify($password,$user['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user_id']=(int)$user['id']; $_SESSION['user_name']=$user['full_name']; $_SESSION['role']=$user['role'];
        header('Location: '.BASE_URL.'/admin/dashboard.php'); exit;
    }
    $error='The email or password is incorrect.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Shop Login | Fleur</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= BASE_URL ?>/assets/css/style.css?v=2" rel="stylesheet"></head><body>
<div class="container"><div class="login-card"><div class="d-flex align-items-center gap-2 mb-4"><div class="brand-mark">🌷</div><div><div class="brand-name">Fleur</div><div class="small text-secondary">Shop administration</div></div></div><h1 class="h3 mb-2">Welcome back</h1><p class="text-secondary small mb-4">Sign in to manage orders, products, and inventory.</p><?php if($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><div class="mb-3"><label class="form-label">Email address</label><input type="email" name="email" class="form-control" required value="<?= e($_POST['email']??'') ?>" autocomplete="username"></div><div class="mb-4"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required autocomplete="current-password"></div><button class="btn btn-fleur w-100" type="submit">Sign in</button></form><div class="alert alert-soft small mt-4 mb-0"><strong>Demo login</strong><br>admin@fleur.local<br>FleurDemo123!<br><span class="text-secondary">Change this password before any real deployment.</span></div><div class="text-center mt-4 small"><a href="<?= BASE_URL ?>/index.php">← Return to customer website</a></div></div></div></body></html>
