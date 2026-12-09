<?php
// src/Views/layout.php
$siteName = $settings['website_name'] ?? 'UPI Merchant APIs';
$logoUrl = $settings['logo_url'] ?? '';
$panelType = $panelType ?? 'user'; // 'user' or 'admin'
$activeNav = $activeNav ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? $siteName) ?> — <?= e($siteName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root {
  --bg: #090d16;
  --surface: #111827;
  --surface-2: #1a2234;
  --border: rgba(255,255,255,0.08);
  --text: #f1f5f9;
  --muted: #94a3b8;
  --accent: #6366f1;
  --accent-2: #3b82f6;
  --success: #10b981;
  --warning: #f59e0b;
  --danger: #ef4444;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
}
a { color: inherit; text-decoration: none; }

/* Sidebar */
.sidebar {
  width: 260px;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; bottom: 0; left: 0;
  z-index: 40;
  transition: transform .25s ease;
}
.brand {
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 12px;
  border-bottom: 1px solid var(--border);
}
.brand-logo {
  width: 38px; height: 38px;
  border-radius: 10px;
  background: linear-gradient(135deg, var(--accent), var(--accent-2));
  display: flex; align-items: center; justify-content: center;
  font-weight: 800; font-size: 16px; color: #fff;
  overflow: hidden; flex-shrink: 0;
}
.brand-logo img { width: 100%; height: 100%; object-fit: cover; }
.brand-title { font-size: 15px; font-weight: 700; line-height: 1.2; }
.brand-sub { font-size: 11px; color: var(--muted); }

.nav { padding: 14px 12px; flex: 1; overflow-y: auto; }
.nav-label {
  font-size: 10px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .08em; color: var(--muted); padding: 8px 12px 6px;
}
.nav-item {
  display: flex; align-items: center; gap: 11px;
  padding: 11px 14px; border-radius: 10px;
  font-size: 13.5px; font-weight: 500; color: var(--muted);
  margin-bottom: 4px; transition: .18s;
}
.nav-item:hover { background: rgba(255,255,255,0.04); color: var(--text); }
.nav-item.active {
  background: linear-gradient(135deg, rgba(99,102,241,0.2), rgba(59,130,246,0.12));
  color: #fff; border: 1px solid rgba(99,102,241,0.35);
}
.nav-item i { width: 18px; text-align: center; font-size: 14px; }

.sidebar-foot {
  padding: 14px 16px;
  border-top: 1px solid var(--border);
  font-size: 12.5px;
}
.user-chip {
  display: flex; align-items: center; justify-content: space-between;
  gap: 10px;
}
.user-meta { min-width: 0; }
.user-name { font-weight: 600; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-email { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Main */
.main {
  margin-left: 260px;
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.topbar {
  height: 64px;
  background: rgba(17,24,39,0.85);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--border);
  padding: 0 24px;
  display: flex; align-items: center; justify-content: space-between;
  position: sticky; top: 0; z-index: 30;
}
.topbar-left { display: flex; align-items: center; gap: 12px; }
.menu-btn {
  display: none; background: var(--surface-2); border: 1px solid var(--border);
  color: var(--text); width: 36px; height: 36px; border-radius: 9px; cursor: pointer;
}
.page-h1 { font-size: 17px; font-weight: 700; }
.content { padding: 24px; max-width: 1280px; width: 100%; }

/* Cards & Grid */
.grid { display: grid; gap: 16px; }
.grid-4 { grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); }
.grid-2 { grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 20px;
}
.card-title { font-size: 15px; font-weight: 700; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.stat-label { font-size: 12px; color: var(--muted); font-weight: 500; }
.stat-val { font-size: 26px; font-weight: 800; margin-top: 6px; letter-spacing: -.5px; }
.stat-ico {
  width: 40px; height: 40px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  background: rgba(99,102,241,0.14); color: #818cf8; font-size: 16px;
}

/* Tables */
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border); }
th { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); font-weight: 600; }
tr:last-child td { border-bottom: none; }

/* Badges */
.badge {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 600;
}
.badge-success { background: rgba(16,185,129,0.15); color: #34d399; }
.badge-warning { background: rgba(245,158,11,0.15); color: #fbbf24; }
.badge-danger { background: rgba(239,68,68,0.15); color: #f87171; }
.badge-info { background: rgba(59,130,246,0.15); color: #60a5fa; }

/* Forms & Buttons */
.form-group { margin-bottom: 14px; }
.form-label { display: block; font-size: 12.5px; font-weight: 600; color: var(--muted); margin-bottom: 6px; }
.input, select, textarea {
  width: 100%; padding: 11px 14px; border-radius: 10px;
  border: 1px solid var(--border); background: var(--surface-2);
  color: var(--text); font-size: 13.5px; font-family: inherit; outline: none;
}
.input:focus, select:focus, textarea:focus { border-color: var(--accent); }
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  padding: 10px 18px; border-radius: 10px; border: none;
  font-size: 13.5px; font-weight: 600; cursor: pointer; font-family: inherit;
  transition: .18s;
}
.btn-primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); color: #fff; }
.btn-primary:hover { filter: brightness(1.08); }
.btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
.btn-outline:hover { background: rgba(255,255,255,0.05); }
.btn-sm { padding: 7px 12px; font-size: 12px; border-radius: 8px; }
.btn-danger { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }

/* Flash */
.alert {
  padding: 12px 16px; border-radius: 10px; margin-bottom: 18px;
  font-size: 13.5px; font-weight: 500; display: flex; align-items: center; gap: 10px;
}
.alert-success { background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #34d399; }
.alert-error { background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3); color: #f87171; }

code.mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px; background: rgba(255,255,255,0.06);
  padding: 3px 7px; border-radius: 6px; word-break: break-all;
}

.overlay-mobile { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 35; }
.overlay-mobile.show { display: block; }

@media (max-width: 860px) {
  .sidebar { transform: translateX(-100%); }
  .sidebar.open { transform: translateX(0); }
  .main { margin-left: 0; }
  .menu-btn { display: inline-flex; align-items: center; justify-content: center; }
  .content { padding: 16px; }
}
</style>
</head>
<body>

<div class="overlay-mobile" id="mobileOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
  <div class="brand">
    <div class="brand-logo">
      <?php if (!empty($logoUrl)): ?>
        <img src="<?= e($logoUrl) ?>" alt="Logo">
      <?php else: ?>
        <i class="fa-solid fa-bolt"></i>
      <?php endif; ?>
    </div>
    <div>
      <div class="brand-title"><?= e($siteName) ?></div>
      <div class="brand-sub"><?= $panelType === 'admin' ? 'Admin Control' : 'Merchant Panel' ?></div>
    </div>
  </div>

  <nav class="nav">
    <?php if ($panelType === 'admin'): ?>
      <div class="nav-label">Admin Panel</div>
      <a href="/admin" class="nav-item <?= $activeNav==='dashboard'?'active':'' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
      <a href="/admin/users" class="nav-item <?= $activeNav==='users'?'active':'' ?>"><i class="fa-solid fa-users"></i> Users</a>
      <a href="/admin/wallet-requests" class="nav-item <?= $activeNav==='wallet_requests'?'active':'' ?>"><i class="fa-solid fa-receipt"></i> Wallet Requests</a>
      <a href="/admin/apis" class="nav-item <?= $activeNav==='apis'?'active':'' ?>"><i class="fa-solid fa-code"></i> APIs</a>
      <a href="/admin/connected-accounts" class="nav-item <?= $activeNav==='connected_accounts'?'active':'' ?>"><i class="fa-solid fa-link"></i> Connected Accounts</a>
      <a href="/admin/otps" class="nav-item <?= $activeNav==='otps'?'active':'' ?>"><i class="fa-solid fa-comment-sms"></i> OTPs</a>
      <a href="/admin/api-prices" class="nav-item <?= $activeNav==='api_prices'?'active':'' ?>"><i class="fa-solid fa-tags"></i> API Price Set</a>
      <a href="/admin/settings" class="nav-item <?= $activeNav==='settings'?'active':'' ?>"><i class="fa-solid fa-gear"></i> Settings</a>
    <?php else: ?>
      <div class="nav-label">User Panel</div>
      <a href="/dashboard" class="nav-item <?= $activeNav==='dashboard'?'active':'' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
      <a href="/otps" class="nav-item <?= $activeNav==='otps'?'active':'' ?>"><i class="fa-solid fa-comment-sms"></i> OTPs</a>
      <a href="/apis" class="nav-item <?= $activeNav==='apis'?'active':'' ?>"><i class="fa-solid fa-key"></i> APIs</a>
      <a href="/wallet" class="nav-item <?= $activeNav==='wallet'?'active':'' ?>"><i class="fa-solid fa-wallet"></i> Wallet</a>
      <a href="/connected-accounts" class="nav-item <?= $activeNav==='connected_accounts'?'active':'' ?>"><i class="fa-solid fa-link"></i> Connected Accounts</a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-foot">
    <?php if ($panelType === 'admin'): ?>
      <div class="user-chip">
        <div class="user-meta">
          <div class="user-name">Administrator</div>
          <div class="user-email"><?= e($adminEmail ?? 'pmirajmolla786@gmail.com') ?></div>
        </div>
        <a href="/admin/logout" class="btn btn-outline btn-sm" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
      </div>
    <?php elseif (!empty($user)): ?>
      <div class="user-chip">
        <div class="user-meta">
          <div class="user-name"><?= e($user['name'] ?? 'Merchant') ?></div>
          <div class="user-email"><?= e($user['email'] ?? '') ?></div>
        </div>
        <a href="/logout" class="btn btn-outline btn-sm" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
      </div>
    <?php endif; ?>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="page-h1"><?= e($pageTitle ?? 'Dashboard') ?></div>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
      <?php if ($panelType === 'user' && !empty($user)): ?>
        <a href="/wallet" class="badge badge-success" style="padding:7px 12px;font-size:12.5px;">
          <i class="fa-solid fa-wallet"></i> <?= formatInr($user['wallet_balance'] ?? 0) ?>
        </a>
      <?php endif; ?>
    </div>
  </header>

  <main class="content">
    <?php if (!empty($flash)): ?>
      <div class="alert <?= $flash['type']==='success' ? 'alert-success' : 'alert-error' ?>">
        <i class="fa-solid <?= $flash['type']==='success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>

    <?= $content ?>
  </main>
</div>

<script>
function toggleSidebar(){
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('mobileOverlay').classList.toggle('show');
}
function copyText(text, btn){
  navigator.clipboard.writeText(text).then(function(){
    if(btn){
      var old = btn.innerHTML;
      btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
      setTimeout(function(){ btn.innerHTML = old; }, 1400);
    }
  });
}
</script>
</body>
</html>
