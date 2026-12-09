<?php
// src/Views/auth_user.php
$siteName = $settings['website_name'] ?? 'UPI Merchant APIs';
$mode = $mode ?? 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $mode==='register'?'Create Account':'Merchant Login' ?> — <?= e($siteName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#090d16;color:#f1f5f9;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{width:100%;max-width:420px;background:#111827;border:1px solid rgba(255,255,255,0.08);border-radius:18px;padding:30px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:17px;margin-bottom:20px}
.logo-ico{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#6366f1,#3b82f6);display:flex;align-items:center;justify-content:center}
h1{font-size:22px;font-weight:800;margin-bottom:6px}
.sub{font-size:13px;color:#94a3b8;margin-bottom:22px}
.fg{margin-bottom:14px}
label{display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px}
input{width:100%;padding:11px 14px;border-radius:10px;border:1px solid rgba(255,255,255,0.1);background:#1a2234;color:#fff;font-size:14px;outline:none}
input:focus{border-color:#6366f1}
button{width:100%;padding:12px;border-radius:10px;border:none;background:linear-gradient(135deg,#6366f1,#3b82f6);color:#fff;font-size:14px;font-weight:700;cursor:pointer;margin-top:6px}
.err{background:rgba(239,68,68,0.14);border:1px solid rgba(239,68,68,0.3);color:#f87171;padding:10px 12px;border-radius:9px;font-size:13px;margin-bottom:14px}
.foot{margin-top:18px;text-align:center;font-size:13px;color:#94a3b8}
.foot a{color:#818cf8;font-weight:600;text-decoration:none}
</style>
</head>
<body>
<div class="box">
  <div class="logo"><div class="logo-ico"><i class="fa-solid fa-bolt"></i></div><span><?= e($siteName) ?></span></div>
  <h1><?= $mode==='register' ? 'Create Merchant Account' : 'Merchant Login' ?></h1>
  <p class="sub"><?= $mode==='register' ? 'Sign up to buy PhonePe & NPCI UPI APIs' : 'Access your 5-page merchant dashboard' ?></p>

  <?php if (!empty($error)): ?><div class="err"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="<?= $mode==='register' ? '/register' : '/login' ?>">
    <?php if ($mode === 'register'): ?>
      <div class="fg"><label>Full Name</label><input type="text" name="name" required placeholder="Your name"></div>
    <?php endif; ?>
    <div class="fg"><label>Gmail / Email</label><input type="email" name="email" required placeholder="you@gmail.com"></div>
    <div class="fg"><label>Password</label><input type="password" name="password" required placeholder="••••••••"></div>
    <button type="submit"><?= $mode==='register' ? 'Create Account' : 'Login to Dashboard' ?></button>
  </form>

  <div class="foot">
    <?php if ($mode==='register'): ?>
      Already have an account? <a href="/login">Login</a>
    <?php else: ?>
      New merchant? <a href="/register">Create account</a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
