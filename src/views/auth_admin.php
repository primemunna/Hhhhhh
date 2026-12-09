<?php
// src/Views/auth_admin.php
$siteName = $settings['website_name'] ?? 'UPI Merchant APIs';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Auth — <?= e($siteName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#090d16;color:#f1f5f9;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{width:100%;max-width:400px;background:#111827;border:1px solid rgba(239,68,68,0.22);border-radius:18px;padding:30px}
.badge{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border-radius:999px;background:rgba(239,68,68,0.12);color:#f87171;font-size:11.5px;font-weight:700;margin-bottom:14px}
h1{font-size:21px;font-weight:800;margin-bottom:6px}
.sub{font-size:13px;color:#94a3b8;margin-bottom:22px}
.fg{margin-bottom:14px}
label{display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px}
input{width:100%;padding:11px 14px;border-radius:10px;border:1px solid rgba(255,255,255,0.1);background:#1a2234;color:#fff;font-size:14px;outline:none}
input:focus{border-color:#ef4444}
button{width:100%;padding:12px;border-radius:10px;border:none;background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;font-size:14px;font-weight:700;cursor:pointer;margin-top:6px}
.err{background:rgba(239,68,68,0.14);border:1px solid rgba(239,68,68,0.3);color:#f87171;padding:10px 12px;border-radius:9px;font-size:13px;margin-bottom:14px}
</style>
</head>
<body>
<div class="box">
  <div class="badge"><i class="fa-solid fa-shield-halved"></i> ADMIN AUTHENTICATION</div>
  <h1>Admin Panel Login</h1>
  <p class="sub">Sign in with your administrator Gmail and password.</p>

  <?php if (!empty($error)): ?><div class="err"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="/admin/auth">
    <div class="fg"><label>Admin Gmail</label><input type="email" name="email" required placeholder="admin@gmail.com"></div>
    <div class="fg"><label>Admin Password</label><input type="password" name="password" required placeholder="•••••"></div>
    <button type="submit"><i class="fa-solid fa-lock"></i> Unlock Admin Panel</button>
  </form>
</div>
</body>
</html>
